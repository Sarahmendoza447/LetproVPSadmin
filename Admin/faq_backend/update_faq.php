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
$question = isset($payload['question']) ? trim($payload['question']) : '';
$answer = isset($payload['answer']) ? trim($payload['answer']) : '';
$adminid = isset($payload['adminid']) ? (int)$payload['adminid'] : 0;

if (!$faqid || !$question || !$answer || !$adminid) {
    http_response_code(400);
    echo json_encode(['error' => 'faqid, question, answer and adminid are required']);
    exit();
}

// Optional: verify that the admin exists or session admin matches
$stmt = $conn->prepare('UPDATE faq SET question = ?, answer = ? WHERE faqid = ?');
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['error' => 'Prepare failed', 'mysqli_error' => $conn->error]);
    exit();
}
$stmt->bind_param('ssi', $question, $answer, $faqid);
if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Update failed', 'mysqli_error' => $stmt->error]);
}
$stmt->close();
exit();
