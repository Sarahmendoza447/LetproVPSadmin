<?php
// create_backup_v2.php
// Supports file backups (zip) and database backups (SQL dumps).
session_start();

// lightweight health check (no auth) to allow the proxy to verify reachability
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['health'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'service' => 'create_backup_v2', 'time' => date('c')]);
    exit;
}

// flexible admin check
function is_admin_logged_in() {
    return (isset($_SESSION['loggedin']) && $_SESSION['loggedin']) || isset($_SESSION['admin_id']) || isset($_SESSION['admin_accountid']);
}
if (!is_admin_logged_in()) {
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}
header('Content-Type: application/json');
$root = realpath(__DIR__ . '/..\\..');
$backupsDir = $root . DIRECTORY_SEPARATOR . 'backups';
if (!is_dir($backupsDir)) mkdir($backupsDir, 0777, true);

$input = json_decode(file_get_contents('php://input'), true);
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
    $meta['last_full_backup_local'] = $dtLocal->format('Y-m-d H:i:s');
    $meta['last_full_backup_utc'] = $dtUtc->format('Y-m-d H:i:s');
    $meta['type'] = 'full';
    file_put_contents($metaFile, json_encode($meta));
    echo json_encode(['success'=>true,'message'=>'Metadata updated']);
    exit;
}

$target = isset($input['target']) ? $input['target'] : 'files';
// destination: download | project | custom | remote
$destination = isset($input['destination']) ? $input['destination'] : null;
$custom_path = isset($input['custom_path']) ? trim($input['custom_path']) : null;

// Helper to append to file safely
function write_str($path, $str) {
    $fh = fopen($path, 'a');
    if (!$fh) return false;
    fwrite($fh, $str);
    fclose($fh);
    return true;
}

// Quote a value for SQL INSERTs using SQL-standard single-quote doubling.
function sql_quote($conn, $v) {
    if (is_null($v)) return 'NULL';
    if (is_array($v) || is_object($v)) {
        $v = json_encode($v, JSON_UNESCAPED_UNICODE);
    }
    // Use mysqli_real_escape_string and wrap in single quotes. Avoid additional replacements
    // because real_escape_string already escapes quotes with backslashes which is valid in MySQL.
    $escaped = $conn->real_escape_string((string)$v);
    return "'" . $escaped . "'";
}

// Verify admin password helper (ensure caller is authenticated and confirm password from account table)
function verify_admin_password($plain) {
    if (empty($plain)) return false;
    if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) return false;
    global $conn, $db;
    if (!isset($conn) || !$conn) {
        try {
            $dbFile = __DIR__ . '/../../db_connect.php';
            if (!is_file($dbFile) || !is_readable($dbFile)) {
                return false;
            }
            require_once $dbFile;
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
    if (isset($row['password']) && password_verify($plain, $row['password'])) return true;
    if (isset($row['password']) && $plain === $row['password']) return true; // fallback for non-hashed
    return false;
}

if ($target === 'database') {
    try {
        require_once '../../db_connect.php';
    } catch (Exception $ex) {
        echo json_encode(['success'=>false,'message'=>'DB connect include failed','error'=>$ex->getMessage()]); exit;
    }

    // Require admin password for database backups (extra safety).
    $admin_pass = isset($input['admin_password']) ? $input['admin_password'] : null;
    if (!$admin_pass || !verify_admin_password($admin_pass)) {
        echo json_encode(['success'=>false,'message'=>'Invalid or missing admin password']); exit;
    }

    $db_type = isset($input['db_type']) ? $input['db_type'] : 'full';
    // Use explicit UTC timestamps for backup filenames and metadata to ensure real-time accuracy
    // Use DB server time for canonical timestamps (UTC) and PH local time (Asia/Manila).
    $tzLocal = 'Asia/Manila';
    $dtUtc = null;
    $dtLocal = null;
    try {
        // Try to get times from the DB so timestamps reflect DB server time
        $timeSql = "SELECT UTC_TIMESTAMP() AS utc_ts, COALESCE(CONVERT_TZ(UTC_TIMESTAMP(),'UTC','Asia/Manila'), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 8 HOUR)) AS local_ts";
        $tres = $conn->query($timeSql);
        if ($tres) {
            $trow = $tres->fetch_assoc();
            if (!empty($trow['utc_ts'])) {
                $dtUtc = new DateTime($trow['utc_ts'], new DateTimeZone('UTC'));
            }
            if (!empty($trow['local_ts'])) {
                $dtLocal = new DateTime($trow['local_ts'], new DateTimeZone($tzLocal));
            }
        }
    } catch (Exception $ex) {
        // fallback to PHP times if DB query fails
        $dtUtc = new DateTime('now', new DateTimeZone('UTC'));
        $dtLocal = new DateTime('now', new DateTimeZone($tzLocal));
    }
    // final fallback if still null
    if (!$dtUtc) $dtUtc = new DateTime('now', new DateTimeZone('UTC'));
    if (!$dtLocal) $dtLocal = new DateTime('now', new DateTimeZone($tzLocal));
    $timestamp = $dtUtc->format('Ymd-His') . 'Z';
    $fileName = "db-backup-{$timestamp}.sql";
    // By default do NOT save SQL dumps into the project backups folder.
    // Only save in-project when the destination explicitly requests it (project/server).
    if (in_array($destination, ['project', 'server'])) {
        $filePath = $backupsDir . DIRECTORY_SEPARATOR . $fileName;
    } else {
        // transient location (download/custom copy will be handled later)
        $filePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $fileName;
    }
    file_put_contents($filePath, "-- DB backup generated on " . date('c') . "\n\n");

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
                    write_str($filePath, "INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (".implode(',',$vals).");\n");
                }
                write_str($filePath, "\n");
            }
        }
        write_str($filePath, "SET FOREIGN_KEY_CHECKS=1;\n");
    }

    // Incremental
    // Incremental dump using change_log table (preferred): read change_log since last backup
    function dump_incremental_from_changelog($conn, $filePath, $lastBackupTs) {
        $hasAny = false;
    // we'll include table structure once per affected table
    // cache column lists per table to avoid inserting removed/non-existent columns
    $tablesIncluded = []; // map: tableName => array(columnName...)

        $sql = "SELECT LogID, TableName, Operation, PK_JSON, Row_JSON, ChangedAt FROM change_log WHERE ChangedAt > ? ORDER BY LogID ASC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null; // DB prepare failed -> signal error (null)
        $stmt->bind_param('s', $lastBackupTs);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $hasAny = true;
            $table = $row['TableName'];
            // include create table once and cache its columns
            if (!isset($tablesIncluded[$table])) {
                $r2 = $conn->query("SHOW CREATE TABLE `" . $conn->real_escape_string($table) . "`");
                if ($r2) {
                    $r2row = $r2->fetch_assoc();
                    write_str($filePath, "-- Table structure for `{$table}` (incremental - does NOT drop table)\n");
                    // Prefer safe CREATE TABLE IF NOT EXISTS for incremental; avoid DROP to prevent accidental data loss
                    $createSql = $r2row['Create Table'];
                    // Insert IF NOT EXISTS after CREATE TABLE if not already present
                    $createSqlSafe = preg_replace('/^CREATE\s+TABLE/i', 'CREATE TABLE IF NOT EXISTS', $createSql, 1);
                    write_str($filePath, $createSqlSafe . ";\n\n");
                }
                // cache column names
                $colRes = $conn->query("SHOW COLUMNS FROM `" . $conn->real_escape_string($table) . "`");
                $colNames = [];
                if ($colRes) {
                    while ($cr = $colRes->fetch_assoc()) {
                        $colNames[] = $cr['Field'];
                    }
                }
                $tablesIncluded[$table] = $colNames;
            }

            $op = $row['Operation'];
            $pkJson = $row['PK_JSON'];
            $rowJson = $row['Row_JSON'];

            // decode JSON safely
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
                        foreach ($cols as $c) {
                            $vals[] = sql_quote($conn, $rdata[$c] ?? null);
                        }
                        write_str($filePath, "INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (".implode(',',$vals).");\n");
                    }
                }
            } elseif ($op === 'UPDATE') {
                // safe approach: delete by PK then insert new row
                if (is_array($pk) && count($pk) > 0) {
                    $conds = [];
                    $allowed = $tablesIncluded[$table] ?? [];
                    foreach ($pk as $k=>$v) {
                        // skip PK keys that are not present in table columns
                        if (!in_array($k, $allowed, true)) continue;
                        if (is_null($v)) {
                            $conds[] = "`$k` IS NULL";
                        } else {
                            if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
                            $conds[] = "`$k`='" . $conn->real_escape_string((string)$v) . "'";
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
                        foreach ($cols as $c) {
                            $vals[] = sql_quote($conn, $rdata[$c] ?? null);
                        }
                        write_str($filePath, "INSERT INTO `{$table}` (`".implode('`,`',$cols)."`) VALUES (".implode(',',$vals).");\n");
                    }
                }
            } elseif ($op === 'DELETE') {
                if (is_array($pk) && count($pk) > 0) {
                    $conds = [];
                    foreach ($pk as $k=>$v) {
                        if (is_null($v)) {
                            $conds[] = "`$k` IS NULL";
                        } else {
                            if (is_array($v) || is_object($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
                            $conds[] = "`$k`='" . $conn->real_escape_string((string)$v) . "'";
                        }
                    }
                    write_str($filePath, "DELETE FROM `{$table}` WHERE " . implode(' AND ', $conds) . ";\n");
                }
            }
            write_str($filePath, "\n");
        }
        $stmt->close();
        // return true if we produced any SQL rows, false if none
        return $hasAny ? true : false;
    }

    $warn = null;
    if ($db_type === 'full') {
        dump_full_db($conn, $filePath);
        // mark that we performed a full backup so metadata is updated correctly
        $performed = 'full';
    } else {
        $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
        $lastTs = null;
        if (is_file($metaFile)) {
            $m = json_decode(file_get_contents($metaFile), true);
            if ($m && isset($m['last_backup'])) $lastTs = $m['last_backup'];
        }
        if (!$lastTs) {
            $warn = 'No previous DB backup found; performing full backup instead.';
            dump_full_db($conn, $filePath);
            $performed = 'full';
        } else {
            // Read last full backup timestamp from metadata so we only capture changes since the last FULL backup
            // Check destination-specific timestamp if backing up to custom path
            $metaFile = __DIR__ . DIRECTORY_SEPARATOR . 'db_last_backup.json';
            $lastFullTs = null;
            if (is_file($metaFile)) {
                $m = json_decode(file_get_contents($metaFile), true);
                
                // If destination is custom, check for path-specific last full backup
                if ($destination === 'custom' && $custom_path && isset($m['destinations']) && isset($m['destinations'][$custom_path])) {
                    $lastFullTs = $m['destinations'][$custom_path]['last_full_backup'] ?? null;
                }
                
                // Fallback to global last_full_backup (for download destination or if custom path not found)
                if (!$lastFullTs) {
                    if ($m && isset($m['last_full_backup'])) {
                        $lastFullTs = $m['last_full_backup'];
                    } elseif ($m && isset($m['last_backup']) && isset($m['type']) && $m['type'] === 'full') {
                        $lastFullTs = $m['last_backup'];
                    }
                }
            }

            if (!$lastFullTs) {
                // no previous full backup recorded -> must perform full backup
                $warn = 'No previous FULL DB backup found; performing full backup instead.';
                dump_full_db($conn, $filePath);
                // record that we did a full backup below
                $performed = 'full';
            } else {
                    // Determine DB timezone and convert PH-local lastFullTs to UTC only if DB uses UTC
                    $lastFullTsForQuery = $lastFullTs;
                    try {
                        $tres = $conn->query("SELECT TIMESTAMPDIFF(HOUR, UTC_TIMESTAMP(), NOW()) AS tzdiff");
                        $tzdiff = 0;
                        if ($tres) {
                            $trow = $tres->fetch_assoc();
                            $tzdiff = intval($trow['tzdiff'] ?? 0);
                        }
                        if ($tzdiff === 0) {
                            $dtTmp = new DateTime($lastFullTs, new DateTimeZone('Asia/Manila'));
                            $dtTmp->setTimezone(new DateTimeZone('UTC'));
                            $lastFullTsForQuery = $dtTmp->format('Y-m-d H:i:s');
                        } else {
                            $lastFullTsForQuery = $lastFullTs;
                        }
                    } catch (Exception $ex) {
                        $lastFullTsForQuery = $lastFullTs;
                    }
                    // Prefer change_log-based incremental backup using last full backup timestamp
                    $ok = dump_incremental_from_changelog($conn, $filePath, $lastFullTsForQuery);
                if ($ok === null) {
                    // change_log not available or error -> fallback to full dump
                    $warn = 'Incremental via change_log failed or missing; performed full backup instead.';
                    dump_full_db($conn, $filePath);
                    $performed = 'full';
                } elseif ($ok === false) {
                    // No change_log entries since last full backup -> nothing to produce
                    // Remove any transient file we created and return a helpful message
                    if (file_exists($filePath) && strpos($filePath, $backupsDir) !== 0) {
                        @unlink($filePath);
                    }
                    // No incremental SQL produced because there were no changes since last full backup.
                    // Return a clear JSON response the frontend can display (OK button/modal).
                    echo json_encode(['success' => true, 'no_changes' => true, 'message' => 'Nothing modified since last full backup.']);
                    exit;
                } else {
                    // incremental produced SQL
                    $performed = 'incremental';
                }
            }
        }
    }

    // Metadata will be updated AFTER successful download via confirm_download action
    // This ensures incremental backups only happen after the user actually downloads the full backup
    // handle destination for DB backup
    if ($destination === 'custom' && $custom_path) {
        // Return file info so frontend can call separate save endpoint
        echo json_encode(['success'=>true,'file'=>$fileName,'source_path'=>$filePath,'custom_path'=>$custom_path,'download'=>false,'warning'=>$warn,'needs_custom_save'=>true]);
        exit;
    }

    echo json_encode(['success'=>true,'file'=>$fileName,'download'=>false,'warning'=>$warn]);
    exit;
}

// Files backup (zip)
$folders = isset($input['folders']) && is_array($input['folders']) ? $input['folders'] : [];
$extra = isset($input['extra']) ? $input['extra'] : '';
action:
$action = isset($input['action']) ? $input['action'] : 'download';
$ftp = isset($input['ftp']) ? $input['ftp'] : null;

$paths = [];
foreach ($folders as $f) {
    $candidate = $root . DIRECTORY_SEPARATOR . $f;
    if (!file_exists($candidate)) continue;
    if (strpos(realpath($candidate), $root) !== 0) continue;
    if (file_exists($candidate)) $paths[] = $candidate;
}
if (!empty(trim($extra))) {
    $lines = preg_split('/\\r?\\n/', $extra);
    foreach ($lines as $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        $candidate = $root . DIRECTORY_SEPARATOR . $ln;
        if (!file_exists($candidate)) continue;
        if (strpos(realpath($candidate), $root) !== 0) continue;
        if (file_exists($candidate)) $paths[] = $candidate;
    }
}
if (empty($paths)) { echo json_encode(['success'=>false,'message'=>'No valid items selected']); exit; }

$timestamp = date('Ymd-His');
$zipName = "backup-{$timestamp}.zip";
$zipPath = $backupsDir . DIRECTORY_SEPARATOR . $zipName;
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE)!==TRUE) {
    echo json_encode(['success'=>false,'message'=>'Could not create zip']); exit;
}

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

// handle destination for file backup
$destination = isset($destination) ? $destination : (isset($input['destination']) ? $input['destination'] : null);
$custom_path = isset($custom_path) ? $custom_path : (isset($input['custom_path']) ? trim($input['custom_path']) : null);

if ($destination === 'custom' && $custom_path) {
    $dst = rtrim($custom_path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $zipName;
    if (@copy($zipPath, $dst)) {
        echo json_encode(['success'=>true,'file'=>$dst]); exit;
    } else {
        echo json_encode(['success'=>false,'message'=>'Could not copy zip to custom path','error'=>error_get_last()]); exit;
    }
}

// default behaviors
if ($action === 'download') { echo json_encode($result); exit; }
if ($action === 'server') {
    echo json_encode($result); exit;
}

echo json_encode($result);
?>