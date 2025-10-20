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

function flash_set(string $type, string $msg): void {
	$_SESSION['flash'][$type] = $msg;
}

function wants_json(): bool {
	$accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
	$xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
	return strpos($accept, 'application/json') !== false || $xhr === 'xmlhttprequest' || $xhr === 'fetch';
}

function json_response(bool $ok, string $message): void {
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
	exit;
}

function redirect_back(): void {
	header('Location: ../../index.php?company=1');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (wants_json()) { json_response(false, $messages['session_invalid'] ?? 'Invalid request.'); }
    redirect_back();
}

$action = isset($_POST['action']) ? strtolower(trim((string)$_POST['action'])) : '';
$nameVn = trim((string)($_POST['name_vn'] ?? ''));
$nameEng = trim((string)($_POST['name_eng'] ?? ''));
$id = isset($_POST['id_company']) ? (int)$_POST['id_company'] : 0;

if ($action === 'create') {
	if ($nameVn === '' && $nameEng === '') {
		flash_set('error', $messages['company_require_name']);
		redirect_back();
	}
    $ok = company_create($nameVn, $nameEng);
    $detail = function_exists('company_get_last_error') ? company_get_last_error() : '';
    // Map validation codes to friendly messages
    if (!$ok && strpos($detail, 'VALIDATION:') === 0) {
        if (strpos($detail, 'EMPTY') !== false) {
            $detail = $messages['company_require_both'];
        } elseif (strpos($detail, 'DUPLICATE:VN') !== false && strpos($detail, 'ENG') !== false) {
            $detail = $messages['company_duplicate_name_vn'] . ' & ' . $messages['company_duplicate_name_eng'];
        } elseif (strpos($detail, 'DUPLICATE:VN') !== false) {
            $detail = $messages['company_duplicate_name_vn'];
        } elseif (strpos($detail, 'DUPLICATE:ENG') !== false) {
            $detail = $messages['company_duplicate_name_eng'];
        }
    }
    $msg = $ok ? $messages['company_create_success'] : ($detail ? $detail : $messages['company_create_failed']);
    if (wants_json()) {
        if ($ok) { flash_set('success', $msg); } // prepare toast for reload
        json_response($ok, $msg);
    }
    if ($ok) flash_set('success', $msg); else flash_set('error', $msg);
    redirect_back();
}

if ($action === 'update' && $id > 0) {
	if ($nameVn === '' && $nameEng === '') {
		flash_set('error', $messages['company_require_name']);
		redirect_back();
	}
    $ok = company_update($id, $nameVn, $nameEng);
    $detail = function_exists('company_get_last_error') ? company_get_last_error() : '';
    if (!$ok && strpos($detail, 'VALIDATION:') === 0) {
        if (strpos($detail, 'DUPLICATE:VN') !== false) { $detail = $messages['company_duplicate_name_vn']; }
        elseif (strpos($detail, 'DUPLICATE:ENG') !== false) { $detail = $messages['company_duplicate_name_eng']; }
    }
    $msg = $ok ? $messages['company_update_success'] : ($detail ? $detail : $messages['company_update_failed']);
    if (wants_json()) {
        if ($ok) { flash_set('success', $msg); }
        json_response($ok, $msg);
    }
    if ($ok) flash_set('success', $msg); else flash_set('error', $msg);
    redirect_back();
}

if ($action === 'delete' && $id > 0) {
    $ok = company_delete($id);
    $detail = function_exists('company_get_last_error') ? company_get_last_error() : '';
    $msg = $ok ? $messages['company_delete_success'] : $messages['company_delete_failed'] . ($detail ? ' (' . $detail . ')' : '');
    if (wants_json()) {
        if ($ok) { flash_set('success', $msg); }
        json_response($ok, $msg);
    }
    if ($ok) flash_set('success', $msg); else flash_set('error', $msg);
    redirect_back();
}

flash_set('error', $messages['session_invalid'] ?? 'Invalid request.');
if (wants_json()) { json_response(false, $_SESSION['flash']['error'] ?? 'Invalid'); }
redirect_back();


