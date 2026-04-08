<?php
/**
 * Refresh topic dropdown options after new topics are added
 */
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    require_once '../../../db_connect.php';
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Get POST data
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

$usercourseid = $input['usercourseid'] ?? null;

error_log("=== REFRESH TOPICS REQUEST ===");
error_log("Raw input: " . $rawInput);
error_log("Parsed usercourseid: " . ($usercourseid ?? 'NULL'));

// Validate input
if (!$usercourseid) {
    error_log("ERROR: No usercourseid provided");
    echo json_encode(['success' => false, 'message' => 'Course ID is required']);
    exit();
}

try {
    // Fetch all topics for the course
    $query = "SELECT topicid, topic_name FROM topic WHERE usercourseid = ? ORDER BY topic_name";
    error_log("Executing query: " . $query . " with usercourseid: " . $usercourseid);
    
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
        error_log("Found topic: ID=" . $row['topicid'] . ", Name='" . $row['topic_name'] . "'");
    }
    
    $stmt->close();
    
    error_log("Total topics found: " . count($topics));
    
    // Generate HTML options for the dropdown
    $optionsHtml = '<option value="">Select a topic</option>';
    foreach ($topics as $topic) {
        $optionsHtml .= '<option value="' . htmlspecialchars($topic['topicid']) . '">' . 
                       htmlspecialchars($topic['topic_name']) . '</option>';
    }
    
    error_log("Generated options HTML length: " . strlen($optionsHtml));
    error_log("First 200 chars of options: " . substr($optionsHtml, 0, 200));
    
    $response = [
        'success' => true,
        'topics' => $topics,
        'optionsHtml' => $optionsHtml,
        'count' => count($topics)
    ];
    
    error_log("Sending response: " . json_encode($response));
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch topics: ' . $e->getMessage()
    ]);
}

$conn->close();
?>