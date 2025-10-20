<?php
// Category data service
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!defined('LUNA_APP')) {
	define('LUNA_APP', true);
}

require_once __DIR__ . '/../../config/database.php';

function category_set_last_error(string $message): void { $_SESSION['category_last_error'] = $message; }
function category_get_last_error(): string { return (string)($_SESSION['category_last_error'] ?? ''); }

function category_list(): array {
    $results = [];
    try {
        $conn = db_connect();
        $sql = 'SELECT ID_Category, Name_Vn, Name_Eng FROM Category ORDER BY ID_Category ASC';
        $stmt = sqlsrv_query($conn, $sql);
        if ($stmt !== false) {
            while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                $results[] = [
                    'id' => (int)($row['ID_Category'] ?? 0),
                    'name_vn' => (string)($row['Name_Vn'] ?? ''),
                    'name_eng' => (string)($row['Name_Eng'] ?? ''),
                ];
            }
            sqlsrv_free_stmt($stmt);
        }
        db_disconnect($conn);
    } catch (Throwable $e) {}
    return $results;
}

function category_create(string $nameVn, string $nameEng): bool {
    $nameVn = trim($nameVn);
    $nameEng = trim($nameEng);
    if ($nameVn === '' || $nameEng === '') {
        category_set_last_error('VALIDATION:EMPTY');
        return false;
    }
    $conn = db_connect();
    $sql = "INSERT INTO Category (Name_Vn, Name_Eng)
            SELECT ?, ?
            WHERE NOT EXISTS (
                SELECT 1 FROM Category
                WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ''))) = RTRIM(LTRIM(?))
                   OR RTRIM(LTRIM(ISNULL(Name_Eng, ''))) = RTRIM(LTRIM(?))
            )";
    $stmt = sqlsrv_query($conn, $sql, [$nameVn, $nameEng, $nameVn, $nameEng]);
    if ($stmt === false) { db_disconnect($conn); return false; }
    $affected = sqlsrv_rows_affected($stmt);
    sqlsrv_free_stmt($stmt);
    if ($affected === 1) { db_disconnect($conn); return true; }
    db_disconnect($conn);
    return false;
}

function category_update(int $id, string $nameVn, string $nameEng): bool {
    $nameVn = trim($nameVn);
    $nameEng = trim($nameEng);
    if ($nameVn === '' || $nameEng === '') {
        category_set_last_error('VALIDATION:EMPTY');
        return false;
    }
    $conn = db_connect();
    $sql = "UPDATE Category SET Name_Vn = ?, Name_Eng = ?
            WHERE ID_Category = ?
              AND NOT EXISTS (
                  SELECT 1 FROM Category c2
                  WHERE c2.ID_Category <> ? AND (
                        RTRIM(LTRIM(ISNULL(c2.Name_Vn, ''))) = RTRIM(LTRIM(?))
                     OR RTRIM(LTRIM(ISNULL(c2.Name_Eng, ''))) = RTRIM(LTRIM(?))
                  )
              )";
    $stmt = sqlsrv_query($conn, $sql, [$nameVn, $nameEng, $id, $id, $nameVn, $nameEng]);
    if ($stmt === false) { db_disconnect($conn); return false; }
    $affected = sqlsrv_rows_affected($stmt);
    sqlsrv_free_stmt($stmt);
    db_disconnect($conn);
    return $affected === 1;
}

function category_delete(int $id): bool {
    $conn = db_connect();
    $stmt = sqlsrv_query($conn, 'DELETE FROM Category WHERE ID_Category = ?', [$id]);
    $ok = $stmt !== false;
    if ($stmt) sqlsrv_free_stmt($stmt);
    db_disconnect($conn);
    return $ok;
}


