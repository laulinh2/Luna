<?php
// Company data service: all DB access lives here
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!defined('LUNA_APP')) {
	define('LUNA_APP', true);
}

require_once __DIR__ . '/../../config/database.php';

function company_set_last_error(string $message): void
{
    $_SESSION['company_last_error'] = $message;
}

function company_get_last_error(): string
{
    return (string)($_SESSION['company_last_error'] ?? '');
}

function company_list(): array
{
	$results = [];
	try {
		$conn = db_connect();
		$sql = 'SELECT ID_Company, Name_Vn, Name_Eng FROM Company ORDER BY ID_Company ASC';
		$stmt = sqlsrv_query($conn, $sql);
		if ($stmt !== false) {
			while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
				$results[] = [
					'id' => (int)($row['ID_Company'] ?? 0),
					'name_vn' => (string)($row['Name_Vn'] ?? ''),
					'name_eng' => (string)($row['Name_Eng'] ?? ''),
				];
			}
			sqlsrv_free_stmt($stmt);
		}
		db_disconnect($conn);
	} catch (Throwable $e) {
		// Let caller decide how to surface errors
	}
	return $results;
}

function company_create(string $nameVn, string $nameEng): bool
{
    // Require both names non-empty after trim
    $nameVn = trim($nameVn);
    $nameEng = trim($nameEng);
    if ($nameVn === '' || $nameEng === '') {
        company_set_last_error('VALIDATION:EMPTY');
        return false;
    }

	$conn = db_connect();
    // Atomic insert guarded by NOT EXISTS to avoid duplicates at DB level
    $sql = "INSERT INTO Company (Name_Vn, Name_Eng)
            SELECT ?, ?
            WHERE NOT EXISTS (
                SELECT 1 FROM Company
                WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ''))) = RTRIM(LTRIM(?))
                   OR RTRIM(LTRIM(ISNULL(Name_Eng, ''))) = RTRIM(LTRIM(?))
            )";
    $stmt = sqlsrv_query($conn, $sql, [$nameVn, $nameEng, $nameVn, $nameEng]);
    if ($stmt === false) {
        $errs = sqlsrv_errors(SQLSRV_ERR_ERRORS);
        $detail = '';
        if (is_array($errs) && count($errs)) {
            $parts = [];
            foreach ($errs as $e) { $parts[] = trim(($e['code'] ?? '') . ' ' . ($e['message'] ?? '')); }
            $detail = implode(' | ', $parts);
        }
        company_set_last_error($detail);
        db_disconnect($conn);
        return false;
    }
    $affected = sqlsrv_rows_affected($stmt);
    sqlsrv_free_stmt($stmt);
    if ($affected === 1) { db_disconnect($conn); return true; }
    // Not inserted -> figure out duplicate side to craft friendly error
    $dupVn = false; $dupEng = false;
    $st = sqlsrv_query($conn, "SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ''))) = RTRIM(LTRIM(?))", [$nameVn]);
    if ($st && sqlsrv_fetch($st) !== false) { $dupVn = true; }
    if ($st) sqlsrv_free_stmt($st);
    $st2 = sqlsrv_query($conn, "SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Eng, ''))) = RTRIM(LTRIM(?))", [$nameEng]);
    if ($st2 && sqlsrv_fetch($st2) !== false) { $dupEng = true; }
    if ($st2) sqlsrv_free_stmt($st2);
    company_set_last_error('VALIDATION:DUPLICATE:' . ($dupVn ? 'VN' : '') . ($dupEng ? (($dupVn ? '+' : '') . 'ENG') : ''));
    db_disconnect($conn);
    return false;
}

function company_update(int $id, string $nameVn, string $nameEng): bool
{
	$conn = db_connect();
    // Guarded update using NOT EXISTS to prevent duplicates
    $sql = "UPDATE Company SET Name_Vn = ?, Name_Eng = ?
            WHERE ID_Company = ?
              AND NOT EXISTS (
                  SELECT 1 FROM Company c2
                  WHERE c2.ID_Company <> ? AND (
                        RTRIM(LTRIM(ISNULL(c2.Name_Vn, ''))) = RTRIM(LTRIM(?))
                     OR RTRIM(LTRIM(ISNULL(c2.Name_Eng, ''))) = RTRIM(LTRIM(?))
                  )
              )";
    $stmt = sqlsrv_query($conn, $sql, [$nameVn, $nameEng, $id, $id, $nameVn, $nameEng]);
    if ($stmt === false) {
        $errs = sqlsrv_errors(SQLSRV_ERR_ERRORS);
        $detail = '';
        if (is_array($errs) && count($errs)) {
            $parts = [];
            foreach ($errs as $e) { $parts[] = trim(($e['code'] ?? '') . ' ' . ($e['message'] ?? '')); }
            $detail = implode(' | ', $parts);
        }
        company_set_last_error($detail);
        db_disconnect($conn);
        return false;
    }
    $affected = sqlsrv_rows_affected($stmt);
    sqlsrv_free_stmt($stmt);
    if ($affected === 1) { db_disconnect($conn); return true; }
    // Not updated -> duplicates present
    $dupVn = false; $dupEng = false;
    $st = sqlsrv_query($conn, "SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Vn, ''))) = RTRIM(LTRIM(?)) AND ID_Company <> ?", [$nameVn, $id]);
    if ($st && sqlsrv_fetch($st) !== false) { $dupVn = true; }
    if ($st) sqlsrv_free_stmt($st);
    $st2 = sqlsrv_query($conn, "SELECT 1 FROM Company WHERE RTRIM(LTRIM(ISNULL(Name_Eng, ''))) = RTRIM(LTRIM(?)) AND ID_Company <> ?", [$nameEng, $id]);
    if ($st2 && sqlsrv_fetch($st2) !== false) { $dupEng = true; }
    if ($st2) sqlsrv_free_stmt($st2);
    company_set_last_error('VALIDATION:DUPLICATE:' . ($dupVn ? 'VN' : '') . ($dupEng ? (($dupVn ? '+' : '') . 'ENG') : ''));
    db_disconnect($conn);
    return false;
}

function company_delete(int $id): bool
{
	$conn = db_connect();
	$sql = 'DELETE FROM Company WHERE ID_Company = ?';
	$params = [$id];
    $stmt = sqlsrv_query($conn, $sql, $params);
    $ok = $stmt !== false;
    if (!$ok) {
        $errs = sqlsrv_errors(SQLSRV_ERR_ERRORS);
        $detail = '';
        if (is_array($errs) && count($errs)) {
            $parts = [];
            foreach ($errs as $e) {
                $parts[] = trim(($e['code'] ?? '') . ' ' . ($e['message'] ?? ''));
            }
            $detail = implode(' | ', $parts);
        }
        company_set_last_error($detail);
    }
	if ($stmt) sqlsrv_free_stmt($stmt);
	db_disconnect($conn);
	return $ok;
}


