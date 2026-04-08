<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit();
}

require_once '../../db_connect.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['userid'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing userid']);
    exit();
}

$userid = intval($input['userid']);

try {
    $stmt = $conn->prepare("UPDATE account SET status = 'Inactive' WHERE accountid = ?");
    $stmt->bind_param('i', $userid);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database update failed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}

?>