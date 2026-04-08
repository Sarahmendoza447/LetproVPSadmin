<?php
/**
 * On-Demand Topic Identification
 * Runs topic identification when user explicitly requests it
 */

require_once '../../../db_connect.php';
session_start();

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['questions']) || !isset($input['usercourseid'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit;
}

$questions = $input['questions'];
$usercourseid = $input['usercourseid'];

// Load the topic identification function
require_once 'save_pdf_questions.php';

try {
    error_log("=== MANUAL TOPIC IDENTIFICATION TRIGGERED ===");
    error_log("Questions count: " . count($questions));
    error_log("User course ID: " . $usercourseid);
    
    // Run topic identification
    $result = performTopicIdentification($questions, $usercourseid, $conn);
    
    if ($result && $result['success']) {
        error_log("Topic identification completed successfully");
        echo json_encode($result);
    } else {
        error_log("Topic identification failed: " . ($result['message'] ?? 'Unknown error'));
        echo json_encode([
            'success' => false,
            'message' => $result['message'] ?? 'Topic identification failed'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Exception in run_topic_identification: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
