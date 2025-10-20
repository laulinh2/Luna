<?php
/**
 * ZALO BOT CREATOR WEBHOOK
 * File này nhận webhook từ Zalo khi user nhắn tin với bot
 * 
 * Setup trong Zalo Bot Creator:
 * - Webhook URL: https://yourdomain.com/zalo_webhook.php
 * - Verify token: (nếu có)
 */

define('LUNA_APP', true);
require_once __DIR__ . '/modules/zalo/service.php';
require_once __DIR__ . '/config/database.php';

// Log request for debugging (tắt trong production)
$logFile = __DIR__ . '/data/zalo_webhook.log';
$logData = [
    'timestamp' => date('Y-m-d H:i:s'),
    'method' => $_SERVER['REQUEST_METHOD'],
    'input' => file_get_contents('php://input'),
    'headers' => getallheaders()
];
@file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n", FILE_APPEND);

// Parse webhook data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Handle verification request from Zalo (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['challenge'])) {
        echo $_GET['challenge'];
        exit;
    }
}

// Validate JSON data
if (!$data || !is_array($data)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

// Extract event type
$eventName = $data['event_name'] ?? '';

// Handle different event types
try {
    switch ($eventName) {
        case 'user_send_text':
        case 'user_send_message':
            handleUserMessage($data);
            break;
            
        case 'user_send_image':
            handleUserImage($data);
            break;
            
        case 'follow':
        case 'user_follow':
            handleUserFollow($data);
            break;
            
        case 'unfollow':
        case 'user_unfollow':
            handleUserUnfollow($data);
            break;
            
        default:
            // Log unknown event
            error_log("Unknown Zalo event: {$eventName}");
    }
    
    // Return success
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    
} catch (Exception $e) {
    error_log('Zalo Webhook Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}

/**
 * Handle user text message
 */
function handleUserMessage($data) {
    // Extract user info
    $userId = $data['sender']['id'] ?? '';
    $userName = $data['sender']['name'] ?? '';
    $message = $data['message']['text'] ?? '';
    $timestamp = $data['timestamp'] ?? time();
    
    if (empty($userId)) {
        return;
    }
    
    // Save user to database
    saveOrUpdateUser($userId, $userName);
    
    // Log the message
    logUserMessage($userId, $message, $timestamp);
    
    // Process commands
    $message = trim($message);
    $messageLower = mb_strtolower($message, 'UTF-8');
    
    if (in_array($messageLower, ['hi', 'hello', 'xin chào', 'chào'])) {
        // Greeting
        $reply = "Xin chào {$userName}! 👋\n\n";
        $reply .= "Tôi là Bot HR Notice của hệ thống Luna.\n";
        $reply .= "Bạn sẽ nhận được thông báo văn bản tự động từ hệ thống.\n\n";
        $reply .= "Gửi 'help' để xem hướng dẫn.";
        sendzalo($userId, $reply);
        
    } elseif (in_array($messageLower, ['help', 'huong dan', 'hướng dẫn', 'giup do', 'giúp đỡ'])) {
        // Help
        $reply = "📖 HƯỚNG DẪN SỬ DỤNG\n\n";
        $reply .= "✅ Theo dõi bot để nhận thông báo tự động\n";
        $reply .= "✅ Bạn sẽ được thông báo khi có văn bản mới\n";
        $reply .= "✅ Thông báo văn bản đến/đi\n";
        $reply .= "✅ Thông báo văn bản cần duyệt\n\n";
        $reply .= "Các lệnh:\n";
        $reply .= "• 'id' - Xem User ID của bạn\n";
        $reply .= "• 'test' - Kiểm tra kết nối\n";
        $reply .= "• 'status' - Trạng thái nhận thông báo\n";
        sendzalo($userId, $reply);
        
    } elseif ($messageLower === 'id') {
        // Send user their ID
        $reply = "📱 User ID của bạn:\n\n";
        $reply .= "`{$userId}`\n\n";
        $reply .= "Cung cấp ID này cho admin để được thêm vào danh sách nhận thông báo.";
        sendzalo($userId, $reply);
        
    } elseif ($messageLower === 'test') {
        // Test message
        $reply = "✅ Kết nối hoạt động bình thường!\n\n";
        $reply .= "⏰ Thời gian: " . date('H:i:s d/m/Y') . "\n";
        $reply .= "👤 User ID: {$userId}\n";
        $reply .= "📧 Tên: {$userName}";
        sendzalo($userId, $reply);
        
    } elseif ($messageLower === 'status') {
        // Check notification status
        $status = getUserNotificationStatus($userId);
        $reply = "📊 TRẠNG THÁI NHẬN THÔNG BÁO\n\n";
        $reply .= "👤 User ID: {$userId}\n";
        $reply .= "📧 Tên: {$userName}\n";
        $reply .= "✅ Trạng thái: " . ($status ? 'Đang bật' : 'Đang tắt') . "\n";
        $reply .= "⏰ Cập nhật: " . date('d/m/Y H:i:s');
        sendzalo($userId, $reply);
        
    } else {
        // Default reply
        $reply = "Cảm ơn bạn đã nhắn tin! 😊\n\n";
        $reply .= "Gửi 'help' để xem hướng dẫn sử dụng.";
        sendzalo($userId, $reply);
    }
}

/**
 * Handle user image
 */
function handleUserImage($data) {
    $userId = $data['sender']['id'] ?? '';
    $imageUrl = $data['message']['attachment']['payload']['url'] ?? '';
    
    if (!empty($userId)) {
        $reply = "Cảm ơn bạn đã gửi hình ảnh!\n";
        $reply .= "Bot hiện chưa hỗ trợ xử lý hình ảnh.";
        sendzalo($userId, $reply);
    }
}

/**
 * Handle user follow
 */
function handleUserFollow($data) {
    $userId = $data['follower']['id'] ?? '';
    $userName = $data['follower']['name'] ?? '';
    
    if (!empty($userId)) {
        saveOrUpdateUser($userId, $userName);
        
        $reply = "🎉 Chào mừng {$userName}!\n\n";
        $reply .= "Cảm ơn bạn đã theo dõi Bot HR Notice.\n";
        $reply .= "Bạn sẽ nhận được thông báo văn bản tự động từ hệ thống Luna.\n\n";
        $reply .= "📱 User ID của bạn: {$userId}\n\n";
        $reply .= "Gửi 'help' để xem hướng dẫn sử dụng.";
        
        sendzalo($userId, $reply);
    }
}

/**
 * Handle user unfollow
 */
function handleUserUnfollow($data) {
    $userId = $data['follower']['id'] ?? '';
    
    if (!empty($userId)) {
        // Mark user as inactive
        markUserInactive($userId);
    }
}

/**
 * Save or update user in database
 */
function saveOrUpdateUser($userId, $userName = '') {
    try {
        $conn = db_connect();
        
        // Check if table exists, create if not
        $checkTable = "IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'ZaloUsers')
                       CREATE TABLE ZaloUsers (
                           ID INT PRIMARY KEY IDENTITY(1,1),
                           UserID NVARCHAR(255) UNIQUE NOT NULL,
                           UserName NVARCHAR(255),
                           IsActive BIT DEFAULT 1,
                           CreatedAt DATETIME DEFAULT GETDATE(),
                           LastMessageAt DATETIME DEFAULT GETDATE()
                       )";
        sqlsrv_query($conn, $checkTable);
        
        // Insert or update user
        $sql = "MERGE INTO ZaloUsers AS target
                USING (SELECT ? AS UserID, ? AS UserName) AS source
                ON target.UserID = source.UserID
                WHEN MATCHED THEN
                    UPDATE SET UserName = source.UserName, 
                               LastMessageAt = GETDATE(),
                               IsActive = 1
                WHEN NOT MATCHED THEN
                    INSERT (UserID, UserName) VALUES (source.UserID, source.UserName);";
        
        sqlsrv_query($conn, $sql, [$userId, $userName]);
        db_disconnect($conn);
        
        return true;
    } catch (Exception $e) {
        error_log('Save user error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Log user message
 */
function logUserMessage($userId, $message, $timestamp) {
    try {
        $conn = db_connect();
        
        // Check if table exists, create if not
        $checkTable = "IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'ZaloMessages')
                       CREATE TABLE ZaloMessages (
                           ID INT PRIMARY KEY IDENTITY(1,1),
                           UserID NVARCHAR(255) NOT NULL,
                           Message NVARCHAR(MAX),
                           MessageTime DATETIME DEFAULT GETDATE()
                       )";
        sqlsrv_query($conn, $checkTable);
        
        // Insert message
        $sql = "INSERT INTO ZaloMessages (UserID, Message, MessageTime) VALUES (?, ?, ?)";
        $messageTime = date('Y-m-d H:i:s', is_numeric($timestamp) ? $timestamp : strtotime($timestamp));
        sqlsrv_query($conn, $sql, [$userId, $message, $messageTime]);
        
        db_disconnect($conn);
    } catch (Exception $e) {
        error_log('Log message error: ' . $e->getMessage());
    }
}

/**
 * Mark user as inactive
 */
function markUserInactive($userId) {
    try {
        $conn = db_connect();
        $sql = "UPDATE ZaloUsers SET IsActive = 0 WHERE UserID = ?";
        sqlsrv_query($conn, $sql, [$userId]);
        db_disconnect($conn);
    } catch (Exception $e) {
        error_log('Mark inactive error: ' . $e->getMessage());
    }
}

/**
 * Get user notification status
 */
function getUserNotificationStatus($userId) {
    try {
        $conn = db_connect();
        $sql = "SELECT IsActive FROM ZaloUsers WHERE UserID = ?";
        $stmt = sqlsrv_query($conn, $sql, [$userId]);
        
        if ($stmt && $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $status = (bool)$row['IsActive'];
            sqlsrv_free_stmt($stmt);
            db_disconnect($conn);
            return $status;
        }
        
        db_disconnect($conn);
        return false;
    } catch (Exception $e) {
        error_log('Get status error: ' . $e->getMessage());
        return false;
    }
}



