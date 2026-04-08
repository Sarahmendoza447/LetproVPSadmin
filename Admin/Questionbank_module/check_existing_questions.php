<?php
/**
 * Check if there are existing questions for a specific usercourseid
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

error_log("=== CHECK EXISTING QUESTIONS REQUEST ===");
error_log("User Course ID: " . $usercourseid);

// Validate input
if (empty($usercourseid)) {
    echo json_encode(['success' => false, 'message' => 'User course ID is required']);
    exit();
}

try {
    // Check for existing questions in the question_bank table for this usercourseid
    $stmt = $conn->prepare("SELECT COUNT(*) as question_count FROM question_bank WHERE usercourseid = ? AND examid IS NULL");
    $stmt->bind_param("i", $usercourseid);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    $questionCount = $row['question_count'];
    
    error_log("Found $questionCount existing questions for usercourseid: $usercourseid");
    
    echo json_encode([
        'success' => true,
        'hasExisting' => $questionCount > 0,
        'count' => $questionCount,
        'usercourseid' => $usercourseid
    ]);
    
} catch (Exception $e) {
    error_log("Check existing questions error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'error' => 'Failed to check existing questions'
    ]);
}
?>