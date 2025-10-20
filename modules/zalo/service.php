<?php
declare(strict_types=1);

// Prevent direct access from web
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('LUNA_APP')) {
    define('LUNA_APP', true);
}

require_once __DIR__ . '/config.php';

/**
 * Set last error message
 */
function zalo_set_last_error(string $message): void
{
    $_SESSION['zalo_last_error'] = $message;
}

/**
 * Get last error message
 */
function zalo_get_last_error(): string
{
    return (string)($_SESSION['zalo_last_error'] ?? '');
}

/**
 * Send message to Zalo user via Bot Creator API
 * 
 * @param string $userId Zalo User ID (chat_id)
 * @param string $message Message content to send
 * @return bool True on success, false on failure
 */
function sendzalo(string $userId, string $message): bool
{
    // Validate inputs
    $userId = trim($userId);
    $message = trim($message);
    
    if ($userId === '' || $message === '') {
        zalo_set_last_error('User ID and message cannot be empty');
        return false;
    }
    
    $config = zalo_get_config();
    $token = $config['token'];
    
    // Build endpoint URL (Telegram-style)
    $endpoint = $config['bot_api_endpoint'] . $token . '/sendMessage';
    
    // Prepare request data
    $postData = [
        'chat_id' => $userId,
        'text' => $message
    ];
    
    $jsonData = json_encode($postData, JSON_UNESCAPED_UNICODE);
    
    // Send request using cURL
    $ch = curl_init($endpoint);
    
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $config['timeout'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
        ]
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Handle cURL errors
    if ($response === false || !empty($curlError)) {
        zalo_set_last_error('cURL Error: ' . $curlError);
        return false;
    }
    
    // Parse response
    $responseData = json_decode($response, true);
    
    // Check for success (Telegram-style response)
    if ($httpCode === 200 && isset($responseData['ok']) && $responseData['ok'] === true) {
        return true;
    }
    
    // Extract error message
    $errorMsg = "HTTP {$httpCode}";
    if (isset($responseData['description'])) {
        $errorMsg .= ' - ' . $responseData['description'];
    }
    if (isset($responseData['error_code'])) {
        $errorMsg .= ' (Code: ' . $responseData['error_code'] . ')';
    }
    
    zalo_set_last_error($errorMsg);
    return false;
}
