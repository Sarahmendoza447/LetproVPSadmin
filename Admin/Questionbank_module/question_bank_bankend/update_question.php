<?php
session_start();
header('Content-Type: application/json');

require_once '../../../db_connect.php';
if (!isset($conn) || !$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

// Helper to handle image upload and return base64 string
function handleImage($fileKey) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        $imgData = file_get_contents($_FILES[$fileKey]['tmp_name']);
        return base64_encode($imgData);
    }
    return null;
}


$questionId = $_POST['questionId'] ?? '';
$tags = $_POST['tags'] ?? '';
$usercourseid = $_POST['usercourseid'] ?? '';
$topicid = $_POST['topicid'] ?? '';
$question = $_POST['question'] ?? '';
$a = $_POST['a'] ?? '';
$b = $_POST['b'] ?? '';
$c = $_POST['c'] ?? '';
$d = $_POST['d'] ?? '';
$correct_ans = $_POST['correct_ans'] ?? '';

// Handle images
$question2 = handleImage('question2');
$a2 = handleImage('a2');
$b2 = handleImage('b2');
$c2 = handleImage('c2');
$d2 = handleImage('d2');

if (!$questionId || !$question || !$correct_ans) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit();
}


// Build SQL update, types, and params in sync
$sql = "UPDATE question_bank SET tags=?, usercourseid=?, topicid=?, question=?, a=?, b=?, c=?, d=?, correct_ans=?";
$params = [$tags, $usercourseid, $topicid, $question, $a, $b, $c, $d, $correct_ans];
$types = "sssssssss";

if ($question2 !== null) {
    $sql .= ", question2=?";
    $params[] = $question2;
    $types .= "s";
}
if ($a2 !== null) {
    $sql .= ", a2=?";
    $params[] = $a2;
    $types .= "s";
}
if ($b2 !== null) {
    $sql .= ", b2=?";
    $params[] = $b2;
    $types .= "s";
}
if ($c2 !== null) {
    $sql .= ", c2=?";
    $params[] = $c2;
    $types .= "s";
}
if ($d2 !== null) {
    $sql .= ", d2=?";
    $params[] = $d2;
    $types .= "s";
}
$sql .= " WHERE questionid=?";
$params[] = $questionId;
$types .= "i";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit();
}
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Question updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update question.']);
}
$stmt->close();
$conn->close();
