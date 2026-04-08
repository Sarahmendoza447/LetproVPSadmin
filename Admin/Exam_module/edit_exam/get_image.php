<?php
// get_image.php: Serves BLOB images from the database for questions/options
require_once '/xampp/htdocs/letpro/db_connect.php';

// Accept query params: type (question|a|b|c|d), questionid
$type = isset($_GET['type']) ? $_GET['type'] : null;
$questionid = isset($_GET['questionid']) ? intval($_GET['questionid']) : null;

if (!$type || !$questionid) {
    http_response_code(400);
    echo 'Missing type or questionid.';
    exit();
}

// Map type to DB column
$colMap = [
    'question' => 'question2',
    'a' => 'a2',
    'b' => 'b2',
    'c' => 'c2',
    'd' => 'd2'
];
if (!isset($colMap[$type])) {
    http_response_code(400);
    echo 'Invalid type.';
    exit();
}
$col = $colMap[$type];

$stmt = $conn->prepare("SELECT `$col` FROM question_bank WHERE questionid = ? LIMIT 1");
$stmt->bind_param("i", $questionid);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    http_response_code(404);
    echo 'Image not found.';
    exit();
}
$stmt->bind_result($imgData);
$stmt->fetch();
$stmt->close();

if (!$imgData) {
    http_response_code(404);
    echo 'No image data.';
    exit();
}
// Try to detect mime type (default to image/png)
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->buffer($imgData);
if (!$mime) $mime = 'image/png';
header('Content-Type: ' . $mime);
echo $imgData;
exit();
