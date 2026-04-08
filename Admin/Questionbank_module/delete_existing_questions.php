<?php
/**
 * Delete existing questions for a specific usercourseid
 */
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Import database connection
require_once '../../db_connect.php';

// Get POST data
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

$usercourseid = $input['usercourseid'] ?? null;

error_log("=== DELETE EXISTING QUESTIONS REQUEST ===");
error_log("User Course ID: " . $usercourseid);

// Validate input
if (empty($usercourseid)) {
    echo json_encode(['success' => false, 'message' => 'User course ID is required']);
    exit();
}

try {
    // Admin can delete questions from any course - no faculty check needed
    
    // First, get count of questions to be deleted for logging
    $stmt = $conn->prepare("SELECT COUNT(*) as question_count FROM question_bank WHERE usercourseid = ? AND examid IS NULL");
    $stmt->bind_param("i", $usercourseid);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    $questionCount = $row['question_count'];
    
    error_log("About to delete $questionCount questions for usercourseid: $usercourseid");
    
    // Delete existing questions in the question_bank table for this usercourseid (only non-exam questions)
    $stmt = $conn->prepare("DELETE FROM question_bank WHERE usercourseid = ? AND examid IS NULL");
    $stmt->bind_param("i", $usercourseid);
    $deleteResult = $stmt->execute();
    $deletedCount = $stmt->affected_rows;
    $stmt->close();
    
    if ($deleteResult) {
        error_log("Successfully deleted $deletedCount questions for usercourseid: $usercourseid");
        
        echo json_encode([
            'success' => true,
            'deletedCount' => $deletedCount,
            'usercourseid' => $usercourseid,
            'message' => "Successfully deleted $deletedCount existing questions"
        ]);
    } else {
        throw new Exception("Failed to delete existing questions");
    }
    
} catch (Exception $e) {
    error_log("Delete existing questions error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => 'Failed to delete existing questions'
    ]);
}
?>