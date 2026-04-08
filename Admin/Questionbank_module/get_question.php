<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

require_once '../../db_connect.php';
header('Content-Type: application/json');

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$questionId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$questionId) {
    echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
    exit();
}

$query = "SELECT questionid, topicid, usercourseid, question, question2, a, a2, b, b2, c, c2, d, d2, points, explanation, correct_ans FROM question_bank WHERE questionid = ? LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $questionId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    // Base64 encode the binary image data for display in the modal
    if ($row['question2']) {
        $row['question2'] = base64_encode($row['question2']);
    }
    if ($row['a2']) {
        $row['a2'] = base64_encode($row['a2']);
    }
    if ($row['b2']) {
        $row['b2'] = base64_encode($row['b2']);
    }
    if ($row['c2']) {
        $row['c2'] = base64_encode($row['c2']);
    }
    if ($row['d2']) {
        $row['d2'] = base64_encode($row['d2']);
    }
    
    echo json_encode(['success' => true, 'question' => $row]);
} else {
    echo json_encode(['success' => false, 'message' => 'Question not found']);
}
$stmt->close();
$conn->close();
?>
