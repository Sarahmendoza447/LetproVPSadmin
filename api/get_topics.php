<?php
// Turn off error reporting to prevent JSON corruption
error_reporting(0);
ini_set('display_errors', 0);

session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['faculty_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

require_once '../db_connect.php';

$topics = [];
$topicQuery = "SELECT topicid, topic_name FROM topic";
$topicResult = $conn->query($topicQuery);
if ($topicResult) {
    while ($topicRow = $topicResult->fetch_assoc()) {
        $topics[] = $topicRow;
    }
}
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'topics' => $topics
]);
?>
