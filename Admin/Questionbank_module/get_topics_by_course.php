<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get usercourseid from GET parameter
$usercourseid = $_GET['usercourseid'] ?? null;

if (!$usercourseid) {
    error_log("No usercourseid provided");
    echo json_encode(['success' => false, 'message' => 'Course ID is required']);
    exit();
}

error_log("Fetching topics for usercourseid: " . $usercourseid);

try {
    require_once '../../db_connect.php';
    
    // Fetch topics for the specific course
    $query = "SELECT topicid, topic_name FROM topic WHERE usercourseid = ? ORDER BY topic_name";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $usercourseid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $topics = [];
    while ($row = $result->fetch_assoc()) {
        $topics[] = [
            'topicid' => $row['topicid'],
            'topic_name' => $row['topic_name']
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    error_log("Found " . count($topics) . " topics");
    error_log("Topics: " . print_r($topics, true));
    
    echo json_encode([
        'success' => true,
        'topics' => $topics
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch topics: ' . $e->getMessage()
    ]);
}
?>