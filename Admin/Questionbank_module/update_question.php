<?php
session_start();
header('Content-Type: application/json');

require_once '../../db_connect.php';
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

// Helper to handle image upload and return binary data for BLOB storage
function handleImage($fileKey) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        // Return raw binary data, not base64 encoded
        return file_get_contents($_FILES[$fileKey]['tmp_name']);
    }
    return null;
}


$questionId = $_POST['questionId'] ?? '';
$points = $_POST['points'] ?? 1;
$explanation = $_POST['explanation'] ?? '';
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

// Handle image deletions
$deleteQuestion2 = isset($_POST['delete_question2']) && $_POST['delete_question2'] == '1';
$deleteA2 = isset($_POST['delete_a2']) && $_POST['delete_a2'] == '1';
$deleteB2 = isset($_POST['delete_b2']) && $_POST['delete_b2'] == '1';
$deleteC2 = isset($_POST['delete_c2']) && $_POST['delete_c2'] == '1';
$deleteD2 = isset($_POST['delete_d2']) && $_POST['delete_d2'] == '1';

if (!$questionId || !$question || !$correct_ans) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit();
}

// Build SQL update, types, and params in sync
$sql = "UPDATE question_bank SET points=?, explanation=?, usercourseid=?, topicid=?, question=?, a=?, b=?, c=?, d=?, correct_ans=?";
$params = [$points, $explanation, $usercourseid, $topicid, $question, $a, $b, $c, $d, $correct_ans];
$types = "dsssssssss";

// Only update image fields if new images are uploaded OR if images are marked for deletion
if ($question2 !== null || $deleteQuestion2) {
    $sql .= ", question2=?";
    $params[] = $deleteQuestion2 ? null : $question2;
    $types .= "s";
}
if ($a2 !== null || $deleteA2) {
    $sql .= ", a2=?";
    $params[] = $deleteA2 ? null : $a2;
    $types .= "s";
}
if ($b2 !== null || $deleteB2) {
    $sql .= ", b2=?";
    $params[] = $deleteB2 ? null : $b2;
    $types .= "s";
}
if ($c2 !== null || $deleteC2) {
    $sql .= ", c2=?";
    $params[] = $deleteC2 ? null : $c2;
    $types .= "s";
}
if ($d2 !== null || $deleteD2) {
    $sql .= ", d2=?";
    $params[] = $deleteD2 ? null : $d2;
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
