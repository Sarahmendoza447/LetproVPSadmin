<?php

// Important: extend execution time FIRST before any long-running operations
@set_time_limit(0);
@ini_set('memory_limit', '512M');
@ignore_user_abort(true);

$rawInput = file_get_contents('php://input');

$parsedInput = json_decode($rawInput, true);

function _log_request($raw, $note = '') {

    return;
}
$isPreviewRequest = false;
if (is_array($parsedInput)) {
    if (isset($parsedInput['preview']) && $parsedInput['preview']) $isPreviewRequest = true;
    if (isset($parsedInput['action']) && $parsedInput['action'] === 'preview') $isPreviewRequest = true;
}


$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ($_SERVER['SERVER_NAME'] ?? 'localhost');
$scriptDir = '/';
if (isset($_SERVER['SCRIPT_NAME'])) {
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
} elseif (isset($_SERVER['PHP_SELF'])) {
    $scriptDir = dirname($_SERVER['PHP_SELF']);
}
$proxyUrl = rtrim($scheme . '://' . $host . $scriptDir, '/') . '/create_backup_v2.php';

// DISABLED: Skip CURL proxy entirely since we have unlimited execution time at the start
// Direct execution is faster and avoids hanging on CURL connections
if (false) { // CURL DISABLED - removing proxy entirely
    debug_log("CURL proxy attempt starting to: $proxyUrl");
    $curlStartTime = microtime(true);
    $ch = curl_init($proxyUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $rawInput);
    $headers = [];
    if (!empty($_SERVER['CONTENT_TYPE'])) $headers[] = 'Content-Type: ' . $_SERVER['CONTENT_TYPE'];
    else $headers[] = 'Content-Type: application/json';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    // forward cookies when available so session is preserved
    if (!empty($_SERVER['HTTP_COOKIE'])) curl_setopt($ch, CURLOPT_COOKIE, $_SERVER['HTTP_COOKIE']);
    // follow redirects and short timeout
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 300);
    debug_log("CURL options set, executing request...");
    $resp = curl_exec($ch);
    $curlElapsed = round((microtime(true) - $curlStartTime) * 1000, 2);
    debug_log("CURL request completed in ${curlElapsed}ms");
    $errno = curl_errno($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    debug_log("CURL errno=$errno, httpCode=$httpCode, response_length=" . strlen($resp ?? ''));
    if ($errno !== 0 || ($httpCode && $httpCode >= 400)) {
        debug_log("CURL ERROR: errno=$errno, error=$err, httpCode=$httpCode");
        $log = [
            'time' => date('c'),
            'proxyUrl' => $proxyUrl,
            'errno' => $errno,
            'curl_error' => $err,
            'http_code' => $httpCode,
            'response' => $resp,
            'client_headers' => isset($_SERVER['HTTP_COOKIE']) ? $_SERVER['HTTP_COOKIE'] : null,
        ];
        @file_put_contents($backupsDir . DIRECTORY_SEPARATOR . 'proxy_error.log', json_encode($log, JSON_PRETTY_PRINT) . "\n", FILE_APPEND);
    }
    curl_close($ch);
    if ($errno === 0 && $resp !== false && (! $httpCode || $httpCode < 400)) {
        debug_log("CURL response successful, returning to client");
        if (!headers_sent()) header('Content-Type: application/json');
        if ($httpCode) http_response_code($httpCode);
        echo $resp;
        exit;
    }
    debug_log("CURL failed or returned error, falling back to legacy implementation");
}

session_start();
// Enable error reporting for debugging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Catch fatal errors and return JSON
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode(['success'=>false,'message'=>'PHP Fatal Error: ' . $error['message'],'file'=>$error['file'],'line'=>$error['line']]);
    }
});

header('Content-Type: application/json');

$root = realpath(__DIR__ . '/..\\..');
$backupsDir = $root . DIRECTORY_SEPARATOR . 'backups';
if (!is_dir($backupsDir)) mkdir($backupsDir, 0777, true);

$input = is_array($parsedInput) ? $parsedInput : json_decode(file_get_contents('php://input'), true);
if (!$input) { echo json_encode(['success'=>false,'message'=>'Invalid JSON']); exit; }

// Handle confirm_download action to update metadata after successful download
if (isset($input['action']) && $input['action'] === 'confirm_download' && isset($input['db_type']) && $input['db_type'] === 'full') {
    $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
    $meta = [];
    if (is_file($metaFile)) {
        $meta = json_decode(file_get_contents($metaFile), true) ?: [];
    }
    $tzLocal = 'Asia/Manila';
    $dtLocal = new DateTime('now', new DateTimeZone($tzLocal));
    $dtUtc = new DateTime('now', new DateTimeZone('UTC'));
    $meta['last_backup'] = $dtUtc->format('Y-m-d H:i:s');
    $meta['recorded_at_local'] = $dtLocal->format('Y-m-d H:i:s');
    $meta['tz'] = $tzLocal;
    if (isset($input['file'])) $meta['file'] = $input['file'];
    $meta['last_full_backup'] = $dtLocal->format('Y-m-d H:i:s');
    $meta['type'] = 'full';
    file_put_contents($metaFile, json_encode($meta));
    echo json_encode(['success'=>true,'message'=>'Metadata updated']);
    exit;
}

$target = isset($input['target']) ? $input['target'] : 'files';
$action = isset($input['action']) ? $input['action'] : 'download';
$preview = isset($input['preview']) ? boolval($input['preview']) : false;

// Helper: human readable
function human_filesize($bytes, $decimals = 2) {
    $sz = ['B','KB','MB','GB','TB'];
    $factor = floor((strlen($bytes) - 1) / 3);
    if ($factor == 0) return $bytes . ' B';
    return sprintf("%.{$decimals}f %s", $bytes / pow(1024, $factor), $sz[$factor]);
}

// Verify admin password helper
function verify_admin_password($plain) {
    if (empty($plain)) return false;
    if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) return false;
    // ensure DB connection is available in global scope
    global $conn, $db;
    if (!isset($conn) || !$conn) {
        try {
            // build path to db_connect.php explicitly (avoid requiring a directory)
            $dbFile = __DIR__ . '/../../db_connect.php';
            if (!is_file($dbFile) || !is_readable($dbFile)) {
                return false;
            }
            require_once $dbFile;
            // if include created a local $conn, ensure global points to it
            if (isset($conn) && $conn) $GLOBALS['conn'] = $conn;
        } catch (Exception $ex) {
            return false;
        }
    }
    if (!isset($conn) || !$conn) return false;
    if (isset($_SESSION['admin_accountid'])) {
        $stmt = $conn->prepare('SELECT * FROM account WHERE accountid = ? LIMIT 1');
        $stmt->bind_param('i', $_SESSION['admin_accountid']);
    } else {
        $stmt = $conn->prepare('SELECT * FROM account WHERE email = ? AND role = "Admin" LIMIT 1');
        $stmt->bind_param('s', $_SESSION['admin_email']);
    }
    if (!$stmt) return false;
    $ok = $stmt->execute();
    if (!$ok) return false;
    $res = $stmt->get_result();
    if (!$res || $res->num_rows !== 1) return false;
    $row = $res->fetch_assoc();
    $stmt->close();
    if (isset($row['hash']) && password_verify($plain, $row['hash'])) return true;
    if (isset($row['hash']) && $plain === $row['hash']) return true; // fallback
    return false;
}

// Collect paths helper (sanitizes)
function collect_paths_from_input($root, $folders, $extra) {
    $paths = [];
    foreach ($folders as $f) {
        $candidate = $root . DIRECTORY_SEPARATOR . $f;
        $r = realpath($candidate);
        if (!$r) continue;
        if (strpos($r, $root) !== 0) continue;
        $paths[] = $r;
    }
    if (!empty(trim($extra))) {
        $lines = preg_split('/\\r?\\n/', $extra);
        foreach ($lines as $ln) {
            $ln = trim($ln);
            if ($ln === '') continue;
            $candidate = $root . DIRECTORY_SEPARATOR . $ln;
            $r = realpath($candidate);
            if (!$r) continue;
            if (strpos($r, $root) !== 0) continue;
            $paths[] = $r;
        }
    }
    // unique
    $paths = array_values(array_unique($paths));
    return $paths;
}

// Recursively sum filesize for a path
function path_size($path) {
    if (is_file($path)) return filesize($path);
    $size = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $size += $f->getSize();
    }
    return $size;
}

// ---------- Preview flow ----------
if ($preview) {
    if ($target === 'database') {
        // estimate database size using information_schema (data + index lengths)
        $dbFilePath = __DIR__ . '/../../db_connect.php';
        if (!is_file($dbFilePath) || !is_readable($dbFilePath)) {
            echo json_encode(['success'=>false,'message'=>'DB connect file not found or not readable','path'=>$dbFilePath,'cwd'=>getcwd(),'__DIR__'=>__DIR__]); exit;
        }
        require_once $dbFilePath;
        if (!isset($conn) || !$conn) {
            echo json_encode(['success'=>false,'message'=>'DB connection failed after include']); exit;
        }
        $stmt = $conn->prepare('SELECT COALESCE(SUM(data_length + index_length),0) AS bytes FROM information_schema.TABLES WHERE table_schema = ?');
        $stmt->bind_param('s', $db);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res->fetch_assoc();
        $bytes = intval($row['bytes']);
        $db_type = isset($input['db_type']) ? $input['db_type'] : 'full';
        if ($db_type === 'full') {
            echo json_encode(['success'=>true,'size'=>$bytes,'human'=>human_filesize($bytes),'note'=>'Estimated DB size (data+indexes)']);
            exit;
        }

        // Incremental preview: prefer change_log if available and there is a recorded last full backup
        $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
        $lastFullTs = null;
        if (is_file($metaFile)) {
            $m = json_decode(file_get_contents($metaFile), true);
            if ($m && isset($m['last_full_backup'])) $lastFullTs = $m['last_full_backup'];
            elseif ($m && isset($m['last_backup']) && isset($m['type']) && $m['type'] === 'full') $lastFullTs = $m['last_backup'];
        }
        if (!$lastFullTs) {
            echo json_encode(['success'=>true,'size'=>$bytes,'human'=>human_filesize($bytes),'note'=>'No previous FULL DB backup recorded; incremental will perform a full backup instead.']);
            exit;
        }

        // Decide what timezone the DB is using. If DB server uses UTC, convert our PH-local
        // last_full_backup to UTC before comparing. If DB server is already in local time,
        // compare using the stored local timestamp directly.
        $lastFullTsForQuery = $lastFullTs;
        try {
            $tres = $conn->query("SELECT TIMESTAMPDIFF(HOUR, UTC_TIMESTAMP(), NOW()) AS tzdiff");
            $tzdiff = 0;
            if ($tres) {
                $trow = $tres->fetch_assoc();
                $tzdiff = intval($trow['tzdiff'] ?? 0);
            }
            if ($tzdiff === 0) {
                // DB uses UTC, convert PH local -> UTC
                $dtTmp = new DateTime($lastFullTs, new DateTimeZone('Asia/Manila'));
                $dtTmp->setTimezone(new DateTimeZone('UTC'));
                $lastFullTsForQuery = $dtTmp->format('Y-m-d H:i:s');
            } else {
                // DB uses local (or other) timezone; use stored value as-is
                $lastFullTsForQuery = $lastFullTs;
            }
        } catch (Exception $ex) {
            // fallback: use stored value
            $lastFullTsForQuery = $lastFullTs;
        }

        // Ensure $conn is available and prepare a robust size estimation using COALESCE
        if (!isset($conn) || !$conn) {
            echo json_encode(['success'=>false,'message'=>'DB connection not available for incremental preview']); exit;
        }
        
        // Check if change_log table exists
        try {
            $tableCheck = $conn->query("SHOW TABLES LIKE 'change_log'");
            if (!$tableCheck || $tableCheck->num_rows === 0) {
                echo json_encode(['success'=>true,'size'=>$bytes,'human'=>human_filesize($bytes),'note'=>'change_log table not found; incremental will perform a full backup instead.']); exit;
            }
        } catch (Exception $e) {
            echo json_encode(['success'=>true,'size'=>$bytes,'human'=>human_filesize($bytes),'note'=>'Could not check for change_log table; incremental will perform a full backup instead.']); exit;
        }
        
        $sqlEstimate = "SELECT COALESCE(SUM(COALESCE(CHAR_LENGTH(Row_JSON),0) + COALESCE(CHAR_LENGTH(PK_JSON),0)),0) AS bytes, COUNT(*) AS cnt FROM change_log WHERE ChangedAt > ?";
        $q = $conn->prepare($sqlEstimate);
        if (!$q) {
            echo json_encode(['success'=>false,'message'=>'Failed to prepare preview query','error'=>$conn->error,'query'=>$sqlEstimate]); exit;
        }
        $q->bind_param('s', $lastFullTsForQuery);
        if (!$q->execute()) {
            echo json_encode(['success'=>false,'message'=>'Failed to execute preview query','error'=>$q->error]); exit;
        }
        $r = $q->get_result();
        if (!$r) {
            echo json_encode(['success'=>false,'message'=>'Failed to get preview result','error'=>$conn->error]); exit;
        }
        $rrow = $r->fetch_assoc();
        $bytes_incr = intval($rrow['bytes'] ?? 0);
        $cnt = intval($rrow['cnt'] ?? 0);
        $note = $cnt > 0 ? "Estimated incremental SQL size based on $cnt modification(s)" : 'No change_log entries since last full backup';

        // Add a small sample of change_log rows to aid debugging (up to 5 rows)
        $sample = [];
        if ($cnt > 0) {
            $s = $conn->prepare("SELECT LogID, TableName, Operation, PK_JSON, Row_JSON, ChangedAt FROM change_log WHERE ChangedAt > ? ORDER BY LogID ASC LIMIT 5");
            if ($s) {
                $s->bind_param('s', $lastFullTsForQuery);
                if ($s->execute()) {
                    $res2 = $s->get_result();
                    while ($r2 = $res2->fetch_assoc()) {
                        // keep payload small by truncating JSON fields to 1000 chars
                        $r2['PK_JSON'] = isset($r2['PK_JSON']) ? (strlen($r2['PK_JSON']) > 1000 ? substr($r2['PK_JSON'],0,1000) . '...': $r2['PK_JSON']) : null;
                        $r2['Row_JSON'] = isset($r2['Row_JSON']) ? (strlen($r2['Row_JSON']) > 1000 ? substr($r2['Row_JSON'],0,1000) . '...': $r2['Row_JSON']) : null;
                        $sample[] = $r2;
                    }
                }
                $s->close();
            }
        }

    echo json_encode(['success'=>true,'size'=>$bytes_incr,'human'=>human_filesize($bytes_incr),'note'=>$note,'count'=>$cnt,'sample'=>$sample,'metaFile'=>$metaFile,'last_full_backup'=>$lastFullTs,'no_changes'=>($cnt===0)]);
        exit;
    } else {
        $folders = isset($input['folders']) && is_array($input['folders']) ? $input['folders'] : [];
        $extra = isset($input['extra']) ? $input['extra'] : '';
        $paths = collect_paths_from_input($root, $folders, $extra);
        if (empty($paths)) { echo json_encode(['success'=>false,'message'=>'No valid items selected']); exit; }
        $total = 0;
        $count = 0;
        foreach ($paths as $p) {
            if (is_file($p)) { $total += filesize($p); $count++; }
            else { $total += path_size($p); $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, RecursiveDirectoryIterator::SKIP_DOTS)); foreach ($it as $f) $count++; }
        }
        echo json_encode(['success'=>true,'size'=>$total,'human'=>human_filesize($total),'count'=>$count]);
        exit;
    }
}

// ---------- Creation flow (requires admin password) ----------
$admin_pass = isset($input['admin_password']) ? $input['admin_password'] : null;
if (!$admin_pass || !verify_admin_password($admin_pass)) {
    echo json_encode(['success'=>false,'message'=>'Admin password required or invalid']); 
    exit;
}

// Proceed with actual backup (mostly-preserved original logic)
if ($target === 'database') {
    try {
        require_once '../../db_connect.php';
    } catch (Exception $ex) {
        echo json_encode(['success'=>false,'message'=>'DB connect include failed','error'=>$ex->getMessage()]); exit;
    }
    $db_type = isset($input['db_type']) ? $input['db_type'] : 'full';
    // Use DB server time for canonical timestamps (UTC) and PH local time (Asia/Manila)
    $tzLocal = 'Asia/Manila';
    $dtUtc = null;
    $dtLocal = null;
    try {
        // Try to query DB for authoritative times
        $timeSql = "SELECT UTC_TIMESTAMP() AS utc_ts, COALESCE(CONVERT_TZ(UTC_TIMESTAMP(),'UTC','Asia/Manila'), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 8 HOUR)) AS local_ts";
        $tres = $conn->query($timeSql);
        if ($tres) {
            $trow = $tres->fetch_assoc();
            if (!empty($trow['utc_ts'])) $dtUtc = new DateTime($trow['utc_ts'], new DateTimeZone('UTC'));
            if (!empty($trow['local_ts'])) $dtLocal = new DateTime($trow['local_ts'], new DateTimeZone($tzLocal));
        }
    } catch (Exception $ex) {
        // ignore and fallback to PHP time below
    }
    if (!$dtUtc) $dtUtc = new DateTime('now', new DateTimeZone('UTC'));
    if (!$dtLocal) $dtLocal = new DateTime('now', new DateTimeZone($tzLocal));
    $timestamp = $dtUtc->format('Ymd-His') . 'Z';
    $fileName = "db-backup-{$timestamp}.sql";
    // By default do NOT save SQL dumps into the project backups folder.
    // Only save in-project when the destination explicitly requests it (project/server).
    $destination = isset($input['destination']) ? $input['destination'] : null;
    if (in_array($destination, ['project', 'server'])) {
        $filePath = $backupsDir . DIRECTORY_SEPARATOR . $fileName;
    } else {
        // transient location (download/custom copy will be handled later)
        $filePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $fileName;
    }
    file_put_contents($filePath, "-- DB backup generated on " . date('c') . "\n\n");

    // helper write
    function write_str($path, $str) { $fh = fopen($path, 'a'); if (!$fh) return false; fwrite($fh, $str); fclose($fh); return true; }

    // Quote a value for SQL INSERTs using SQL-standard single-quote doubling.
    function sql_quote($conn, $v) {
        if (is_null($v)) return 'NULL';
        // If array/object, JSON-encode it so we can store it as a string
        if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
        // Use mysqli_real_escape_string and wrap in single quotes. Do not alter the escape sequences
        // produced by real_escape_string; MySQL accepts backslash-escaped quotes.
        $escaped = $conn->real_escape_string((string)$v);
        return "'" . $escaped . "'";
    }

    // Full dump
    function dump_full_db($conn, $filePath) {
        write_str($filePath, "SET FOREIGN_KEY_CHECKS=0;\n\n");
        $res = $conn->query("SHOW TABLES");
        while ($row = $res->fetch_array()) {
            $table = $row[0];
            $r2 = $conn->query("SHOW CREATE TABLE `{$table}`");
            $r2row = $r2->fetch_assoc();
            write_str($filePath, "-- Table structure for `{$table}`\n");
            write_str($filePath, "DROP TABLE IF EXISTS `{$table}`;\n");
            write_str($filePath, $r2row['Create Table'] . ";\n\n");
            write_str($filePath, "-- Dumping data for `{$table}`\n");

            $res2 = $conn->query("SELECT * FROM `{$table}`");
            if ($res2 && $res2->num_rows > 0) {
                $cols = array_keys($res2->fetch_assoc());
                $res2->data_seek(0);
                while ($r = $res2->fetch_assoc()) {
                    $vals = array_map(function($v) use ($conn){ return sql_quote($conn, $v); }, array_values($r));
                    $line = "INSERT INTO `{$table}` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n";
                    write_str($filePath, $line);
                }
                write_str($filePath, "\n");
            }
            write_str($filePath, "\n");
        }
        write_str($filePath, "SET FOREIGN_KEY_CHECKS=1;\n");
    }

    // Incremental (change_log-driven)
    // Returns true if incremental SQL rows were produced, false if none, or null on error
    function dump_incremental_from_changelog($conn, $filePath, $lastFullTs) {
        $hasAny = false;
        // cache table columns per table to avoid inserting non-existent columns
        $tablesIncluded = []; // map table => [col1, col2, ...]

    $sql = "SELECT LogID, TableName, Operation, PK_JSON, Row_JSON, ChangedAt FROM change_log WHERE ChangedAt > ? ORDER BY LogID ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null; // signal prepare error to caller
    $stmt->bind_param('s', $lastFullTs);
    $stmt->execute();
    $res = $stmt->get_result();
    $rowCount = 0;
        while ($row = $res->fetch_assoc()) {
            $hasAny = true;
            $rowCount++;
            $table = $row['TableName'];
            if (!isset($tablesIncluded[$table])) {
                $r2 = $conn->query("SHOW CREATE TABLE `" . $conn->real_escape_string($table) . "`");
                if ($r2) {
                    $r2row = $r2->fetch_assoc();
                    write_str($filePath, "-- Table structure for `{$table}` (incremental - does NOT drop table)\n");
                    // Use CREATE TABLE IF NOT EXISTS for incremental dumps to avoid accidental DROP
                    $createSql = $r2row['Create Table'];
                    $createSqlSafe = preg_replace('/^CREATE\s+TABLE/i', 'CREATE TABLE IF NOT EXISTS', $createSql, 1);
                    write_str($filePath, $createSqlSafe . ";\n\n");
                }
                // cache column names
                $colRes = $conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($table) . "`");
                $colNames = [];
                if ($colRes) {
                    while ($cr = $colRes->fetch_assoc()) { $colNames[] = $cr['Field']; }
                }
                $tablesIncluded[$table] = $colNames;
            }

            $op = $row['Operation'];
            $pkJson = $row['PK_JSON'];
            $rowJson = $row['Row_JSON'];

            $pk = json_decode($pkJson, true);
            $rdata = json_decode($rowJson, true);

            // Normalize possible payload shapes: some change_log writers store {Old: {...}, New: {...}}
            // Prefer the 'New' payload when present (represents post-update row)
            if (is_array($rdata)) {
                if (array_key_exists('New', $rdata)) $rdata = $rdata['New'];
                elseif (array_key_exists('new', $rdata)) $rdata = $rdata['new'];
                elseif (array_key_exists('Row', $rdata)) $rdata = $rdata['Row'];
                elseif (array_key_exists('row', $rdata)) $rdata = $rdata['row'];
            }

            if ($op === 'INSERT') {
                if (is_array($rdata)) {
                    $inputCols = array_keys($rdata);
                    $allowed = $tablesIncluded[$table] ?? [];
                    $cols = array_values(array_intersect($allowed, $inputCols));
                    if (!empty($cols)) {
                        $vals = [];
                        foreach ($cols as $c) { $vals[] = sql_quote($conn, $rdata[$c] ?? null); }
                        write_str($filePath, "INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (".implode(',',$vals).");\n");
                    }
                }
            } elseif ($op === 'UPDATE') {
                if (is_array($pk) && count($pk) > 0) {
                    $conds = [];
                    $allowed = $tablesIncluded[$table] ?? [];
                    foreach ($pk as $k=>$v) {
                        if (!in_array($k, $allowed, true)) continue;
                        if (is_null($v)) $conds[] = "`$k` IS NULL"; else {
                            if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
                            $conds[] = "`$k`='".$conn->real_escape_string((string)$v)."'";
                        }
                    }
                    if (!empty($conds)) write_str($filePath, "DELETE FROM `{$table}` WHERE " . implode(' AND ', $conds) . ";\n");
                }
                if (is_array($rdata)) {
                    $inputCols = array_keys($rdata);
                    $allowed = $tablesIncluded[$table] ?? [];
                    $cols = array_values(array_intersect($allowed, $inputCols));
                    if (!empty($cols)) {
                        $vals = [];
                        foreach ($cols as $c) { $vals[] = sql_quote($conn, $rdata[$c] ?? null); }
                        write_str($filePath, "INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (".implode(',',$vals).");\n");
                    }
                }
            } elseif ($op === 'DELETE') {
                if (is_array($pk) && count($pk) > 0) {
                    $conds = [];
                    foreach ($pk as $k=>$v) {
                        if (is_null($v)) $conds[] = "`$k` IS NULL"; else $conds[] = "`$k`='".$conn->real_escape_string($v)."'";
                    }
                    write_str($filePath, "DELETE FROM `{$table}` WHERE " . implode(' AND ', $conds) . ";\n");
                }
            }
            write_str($filePath, "\n");
        }
        $stmt->close();
        // return true if any rows were processed, false if none
        return $hasAny ? true : false;
    }

    $warn = null;
    if ($db_type === 'full') {
        dump_full_db($conn, $filePath);
        $performed = 'full';
    } else {
        $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
        // Determine last full backup timestamp
        $lastFullTs = null;
        if (is_file($metaFile)) {
            $m = json_decode(file_get_contents($metaFile), true);
            if ($m && isset($m['last_full_backup'])) $lastFullTs = $m['last_full_backup'];
            elseif ($m && isset($m['last_backup']) && isset($m['type']) && $m['type'] === 'full') $lastFullTs = $m['last_backup'];
        }
        if (!$lastFullTs) {
            $warn = 'No previous FULL DB backup found; performing full backup instead.';
            dump_full_db($conn, $filePath);
            $performed = 'full';
        } else {
            // Determine DB timezone to pick the correct cutoff for change_log comparisons.
            $lastFullTsForQuery = $lastFullTs;
            try {
                $tres2 = $conn->query("SELECT TIMESTAMPDIFF(HOUR, UTC_TIMESTAMP(), NOW()) AS tzdiff");
                $tzdiff2 = 0;
                if ($tres2) {
                    $trow2 = $tres2->fetch_assoc();
                    $tzdiff2 = intval($trow2['tzdiff'] ?? 0);
                }
                if ($tzdiff2 === 0) {
                    $dtTmp2 = new DateTime($lastFullTs, new DateTimeZone('Asia/Manila'));
                    $dtTmp2->setTimezone(new DateTimeZone('UTC'));
                    $lastFullTsForQuery = $dtTmp2->format('Y-m-d H:i:s');
                } else {
                    $lastFullTsForQuery = $lastFullTs;
                }
            } catch (Exception $ex) {
                $lastFullTsForQuery = $lastFullTs;
            }
            $ok = dump_incremental_from_changelog($conn, $filePath, $lastFullTsForQuery);
            if ($ok === null) {
                // change_log not available or error -> fallback to full dump
                $warn = 'Incremental via change_log failed or missing; performed full backup instead.';
                dump_full_db($conn, $filePath);
                $performed = 'full';
            } elseif (!$ok) {
                // No change_log entries since last full backup -> nothing to produce
                if (file_exists($filePath) && strpos($filePath, $backupsDir) !== 0) {
                    @unlink($filePath);
                }
                // No incremental SQL produced because there were no changes since last full backup.
                // Return a clear JSON response the frontend can display (OK button/modal).
                echo json_encode(['success'=>true,'no_changes'=>true,'message'=>'Nothing modified since last full backup.']);
                exit;
            } else {
                // incremental produced SQL
                $performed = 'incremental';
            }
        }
    }

    // Metadata will be updated AFTER successful download via confirm_download action
    // This ensures incremental backups only happen after the user actually downloads the full backup
    echo json_encode(['success'=>true,'file'=>$fileName,'download'=>false,'warning'=>$warn]);
    exit;
}

// Files backup
$folders = isset($input['folders']) && is_array($input['folders']) ? $input['folders'] : [];
$extra = isset($input['extra']) ? $input['extra'] : '';
$paths = collect_paths_from_input($root, $folders, $extra);
if (empty($paths)) { echo json_encode(['success'=>false,'message'=>'No valid items selected']); exit; }

$timestamp = date('Ymd-His');
$zipName = "backup-{$timestamp}.zip";
$zipPath = $backupsDir . DIRECTORY_SEPARATOR . $zipName;
// Ensure ZipArchive is available
if (!class_exists('ZipArchive')) {
    echo json_encode(['success'=>false,'message'=>'Zip extension not available on this PHP build. Please enable the PHP zip extension (php_zip) in php.ini (for XAMPP on Windows: uncomment or add extension=zip or extension=php_zip.dll in C:\\xampp\\php\\php.ini) and restart Apache.']);
    exit;
}
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE)!==TRUE) { echo json_encode(['success'=>false,'message'=>'Could not create zip']); exit; }

foreach ($paths as $p) {
    if (is_dir($p)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $filePath = $file->getRealPath();
            $localPath = substr($filePath, strlen($root)+1);
            $zip->addFile($filePath, $localPath);
        }
    } else {
        $localPath = substr($p, strlen($root)+1);
        $zip->addFile($p, $localPath);
    }
}
$zip->close();

$result = ['success'=>true, 'file'=>$zipName];
if ($action === 'download') { echo json_encode($result); exit; }

if ($action === 'server') {
    echo json_encode($result); exit;
}

echo json_encode($result);
?>
