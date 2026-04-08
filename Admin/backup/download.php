<?php
// download.php?file=backup-xxxx.zip
$session_added = true;
session_start();
function is_admin_logged_in() {
	return (isset($_SESSION['loggedin']) && $_SESSION['loggedin']) || isset($_SESSION['admin_id']) || isset($_SESSION['admin_accountid']);
}
if (!is_admin_logged_in()) { header('HTTP/1.1 403 Forbidden'); echo 'Forbidden'; exit; }
$file = isset($_GET['file']) ? basename($_GET['file']) : '';
$safeFile = strtolower(trim($file));
// Defensive: if caller passed a literal 'null' or 'undefined' or empty, return a friendly JSON error
if ($safeFile === '' || $safeFile === 'null' || $safeFile === 'undefined') {
	header('Content-Type: application/json');
	http_response_code(400);
	echo json_encode(['success'=>false,'message'=>'No file specified for download']);
	exit;
}
$root = realpath(__DIR__ . '/..\..');
$backupsDir = $root . DIRECTORY_SEPARATOR . 'backups';
$full = $backupsDir . DIRECTORY_SEPARATOR . $file;
// if not found in project backups folder, try system temp dir (transient downloads)
if (!($file && is_file($full))) {
	$tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $file;
	if (is_file($tempPath)) {
		$full = $tempPath;
	} else {
		header('HTTP/1.1 404 Not Found'); echo 'Not found'; exit;
	}
}
// serve with appropriate content type by extension
$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
switch ($ext) {
	case 'zip': $ctype = 'application/zip'; break;
	case 'sql': $ctype = 'application/sql'; break;
	case 'json': $ctype = 'application/json'; break;
	default: $ctype = 'application/octet-stream'; break;
}
header('Content-Type: ' . $ctype);
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($full));
readfile($full);
