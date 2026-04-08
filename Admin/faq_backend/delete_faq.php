<?php
session_start();
require_once '../../db_connect.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$payload = json_decode(file_get_contents('php://input'), true);
$faqid = isset($payload['faqid']) ? (int)$payload['faqid'] : 0;
$adminid = isset($payload['adminid']) ? (int)$payload['adminid'] : 0;

if (!$faqid || !$adminid) {
    http_response_code(400);
    echo json_encode(['error' => 'faqid and adminid required']);
    exit();
}

// Optional: check permissions (e.g., only the uploader or any admin can delete). For now allow any admin.
$stmt = $conn->prepare('DELETE FROM faq WHERE faqid = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed', 'mysqli_error' => $conn->error]);
    exit();
}
$stmt->bind_param('i', $faqid);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Delete failed', 'mysqli_error' => $stmt->error]);
}
$stmt->close();
exit();
