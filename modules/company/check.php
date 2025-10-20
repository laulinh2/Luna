<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!defined('LUNA_APP')) { define('LUNA_APP', true); }

require_once __DIR__ . '/service.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$nameVn = trim((string)($_POST['name_vn'] ?? ''));
$nameEng = trim((string)($_POST['name_eng'] ?? ''));
$excludeId = isset($_POST['exclude_id']) ? (int)$_POST['exclude_id'] : 0;

$dupVn = false; $dupEng = false;

try {
    $conn = db_connect();
    if ($nameVn !== '') {
        if ($excludeId > 0) {
            $st = sqlsrv_query($conn, 'SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ""))) = RTRIM(LTRIM(?)) AND ID_Company <> ?', [$nameVn, $excludeId]);
        } else {
            $st = sqlsrv_query($conn, 'SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ""))) = RTRIM(LTRIM(?))', [$nameVn]);
        }
        if ($st && sqlsrv_fetch($st) !== false) { $dupVn = true; }
        if ($st) sqlsrv_free_stmt($st);
    }
    if ($nameEng !== '') {
        if ($excludeId > 0) {
            $st2 = sqlsrv_query($conn, 'SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Eng, ""))) = RTRIM(LTRIM(?)) AND ID_Company <> ?', [$nameEng, $excludeId]);
        } else {
            $st2 = sqlsrv_query($conn, 'SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Eng, ""))) = RTRIM(LTRIM(?))', [$nameEng]);
        }
        if ($st2 && sqlsrv_fetch($st2) !== false) { $dupEng = true; }
        if ($st2) sqlsrv_free_stmt($st2);
    }
    db_disconnect($conn);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => 'DB']);
    exit;
}

echo json_encode([
    'ok' => true,
    'empty_vn' => ($nameVn === ''),
    'empty_eng' => ($nameEng === ''),
    'dup_vn' => $dupVn,
    'dup_eng' => $dupEng,
]);
exit;





