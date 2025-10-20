<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!defined('LUNA_APP')) {
    define('LUNA_APP', true);
}
require_once __DIR__ . '/service.php';
require_once __DIR__ . '/../../config/messages.php';
$messages = load_messages();

$isJson = false;
function wants_json_cat(): bool {
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return strpos($accept, 'application/json') !== false || $xhr === 'xmlhttprequest' || $xhr === 'fetch';
}
function json_response_cat(bool $ok, string $message): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id_category'] ?? 0);
$nameVn = (string)($_POST['name_vn'] ?? '');
$nameEng = (string)($_POST['name_eng'] ?? '');

$ok = false;
switch ($action) {
    case 'create':
        $nameVn = trim($nameVn); $nameEng = trim($nameEng);
        if ($nameVn === '' || $nameEng === '') {
            $msg = $messages['category_require_name'] ?? 'Please fill required fields.';
            if (wants_json_cat()) { json_response_cat(false, $msg); }
            $_SESSION['flash']['error'] = $msg; break;
        }
        $ok = category_create($nameVn, $nameEng);
        $detail = function_exists('category_get_last_error') ? category_get_last_error() : '';
        if (!$ok && strpos($detail, 'VALIDATION:EMPTY') === 0) { $detail = $messages['category_require_name'] ?? ''; }
        $msg = $ok ? $messages['category_create_success'] : ($detail ?: ($messages['category_create_failed'] ?? ''));
        if (wants_json_cat()) { if ($ok) $_SESSION['flash']['success'] = $msg; json_response_cat($ok, $msg); }
        $_SESSION['flash'][ $ok ? 'success' : 'error' ] = $msg;
        break;
    case 'update':
        $nameVn = trim($nameVn); $nameEng = trim($nameEng);
        if ($nameVn === '' || $nameEng === '') {
            $msg = $messages['category_require_name'] ?? 'Please fill required fields.';
            if (wants_json_cat()) { json_response_cat(false, $msg); }
            $_SESSION['flash']['error'] = $msg; break;
        }
        $ok = category_update($id, $nameVn, $nameEng);
        $detail = function_exists('category_get_last_error') ? category_get_last_error() : '';
        if (!$ok && strpos($detail, 'VALIDATION:EMPTY') === 0) { $detail = $messages['category_require_name'] ?? ''; }
        $msg = $ok ? $messages['category_update_success'] : ($detail ?: ($messages['category_update_failed'] ?? ''));
        if (wants_json_cat()) { if ($ok) $_SESSION['flash']['success'] = $msg; json_response_cat($ok, $msg); }
        $_SESSION['flash'][ $ok ? 'success' : 'error' ] = $msg;
        break;
    case 'delete':
        $ok = category_delete($id);
        $msg = $ok ? $messages['category_delete_success'] : ($messages['category_delete_failed'] ?? '');
        if (wants_json_cat()) { if ($ok) $_SESSION['flash']['success'] = $msg; json_response_cat($ok, $msg); }
        $_SESSION['flash'][ $ok ? 'success' : 'error' ] = $msg;
        break;
    default:
        $msg = 'Invalid action';
        if (wants_json_cat()) { json_response_cat(false, $msg); }
        $_SESSION['flash']['error'] = $msg;
}

if (!wants_json_cat()) {
    header('Location: ../../index.php?category');
}
exit;


