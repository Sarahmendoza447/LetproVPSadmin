<?php
/**
 * Handle approval and insertion of new topics into database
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

error_log("=== APPROVE NEW TOPICS REQUEST ===");
error_log("Raw input: " . $rawInput);

$approvedTopics = $input['approvedTopics'] ?? [];
$usercourseid = $input['usercourseid'] ?? null;

// Validate input
if (empty($approvedTopics)) {
    echo json_encode(['success' => false, 'message' => 'No topics to approve']);
    exit();
}

if (!$usercourseid) {
    echo json_encode(['success' => false, 'message' => 'Course ID is required']);
    exit();
}

error_log("Approving " . count($approvedTopics) . " topics for usercourseid: " . $usercourseid);

$insertedTopics = [];
$errors = [];

// Start transaction
$conn->begin_transaction();

try {
    // Prepare insert statement (removed created_at since it's not in the table)
    $insertQuery = "INSERT INTO topic (topic_name, usercourseid, description) VALUES (?, ?, ?)";
    $insertStmt = $conn->prepare($insertQuery);
    
    foreach ($approvedTopics as $topicData) {
        // Handle both old format (string) and new format (object with name and description)
        if (is_string($topicData)) {
            $topicName = trim($topicData);
            $description = "AI-generated LET topic automatically identified by ChatGPT-4o";
        } else {
            $topicName = trim($topicData['name'] ?? '');
            $description = trim($topicData['description'] ?? 'AI-generated LET topic automatically identified by ChatGPT-4o');
        }
        
        if (empty($topicName)) {
            continue;
        }
        
        // Check if topic already exists to avoid duplicates
        $checkQuery = "SELECT topicid FROM topic WHERE topic_name = ? AND usercourseid = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("si", $topicName, $usercourseid);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            // Topic already exists
            $row = $checkResult->fetch_assoc();
            $insertedTopics[] = [
                'topicid' => $row['topicid'],
                'topic_name' => $topicName,
                'status' => 'already_exists'
            ];
            error_log("Topic '$topicName' already exists with ID: " . $row['topicid']);
        } else {
            // Insert new topic with description
            error_log("Inserting new topic: '$topicName' with description: '$description'");
            $insertStmt->bind_param("sis", $topicName, $usercourseid, $description);
            
            if ($insertStmt->execute()) {
                $newTopicId = $conn->insert_id;
                $insertedTopics[] = [
                    'topicid' => $newTopicId,
                    'topic_name' => $topicName,
                    'description' => $description,
                    'status' => 'newly_inserted'
                ];
                error_log("Topic '$topicName' successfully inserted with ID: " . $newTopicId);
            } else {
                $errors[] = "Failed to insert topic: " . $topicName;
                error_log("Failed to insert topic '$topicName': " . $insertStmt->error);
            }
        }
        
        $checkStmt->close();
    }
    
    $insertStmt->close();
    
    // Commit transaction
    $conn->commit();
    
    error_log("Topic approval completed. Inserted: " . count($insertedTopics) . ", Errors: " . count($errors));
    
    echo json_encode([
        'success' => true,
        'message' => 'Topics processed successfully',
        'insertedTopics' => $insertedTopics,
        'totalProcessed' => count($insertedTopics),
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    error_log("Topic approval failed: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to process topics: ' . $e->getMessage(),
        'errors' => $errors
    ]);
}

$conn->close();
?>