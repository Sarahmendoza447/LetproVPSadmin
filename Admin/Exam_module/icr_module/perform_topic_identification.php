<?php
// perform_topic_identification.php
// Performs topic identification on demand when user requests it
// Receives questions and usercourseid, returns topic identification results

session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Include the topic identification function from save_pdf_questions.php
require_once __DIR__ . '/save_pdf_questions.php';
require_once __DIR__ . '../../../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['questions']) || !isset($input['usercourseid'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Missing required parameters: questions and usercourseid'
        ]);
        exit;
    }
    
    $questions = $input['questions'];
    $usercourseid = intval($input['usercourseid']);
    
    error_log("=== MANUAL TOPIC IDENTIFICATION REQUEST ===");
    error_log("Questions count: " . count($questions));
    error_log("User Course ID: " . $usercourseid);
    
    // Validate input
    if (!is_array($questions) || count($questions) === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'No valid questions provided'
        ]);
        exit;
    }
    
    if (!$usercourseid) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid user course ID'
        ]);
        exit;
    }
    
    try {
        // Prepare questions for ChatGPT - Filter out empty questions
        $questionsForChatGPT = [];
        $skippedQuestions = 0;
        
        foreach ($questions as $q) {
            // Check if question has actual content (not empty or just whitespace)
            $questionText = trim($q['question'] ?? '');
            
            if (empty($questionText) || 
                $questionText === 'No content provided for analysis.' ||
                strlen($questionText) < 5) { // Minimum meaningful question length
                $skippedQuestions++;
                error_log("Skipping empty/invalid question: '" . $questionText . "'");
                continue;
            }
            
            $questionsForChatGPT[] = [
                'question' => $questionText,
                'a' => isset($q['choices']['A']) ? trim($q['choices']['A']) : (isset($q['A']) ? trim($q['A']) : ''),
                'b' => isset($q['choices']['B']) ? trim($q['choices']['B']) : (isset($q['B']) ? trim($q['B']) : ''),
                'c' => isset($q['choices']['C']) ? trim($q['choices']['C']) : (isset($q['C']) ? trim($q['C']) : ''),
                'd' => isset($q['choices']['D']) ? trim($q['choices']['D']) : (isset($q['D']) ? trim($q['D']) : '')
            ];
        }
        
        error_log("=== QUESTION FILTERING RESULTS ===");
        error_log("Total questions received: " . count($questions));
        error_log("Valid questions with content: " . count($questionsForChatGPT));
        error_log("Skipped empty/invalid questions: " . $skippedQuestions);
        
        // If no valid questions after filtering, return early
        if (empty($questionsForChatGPT)) {
            error_log("=== NO VALID QUESTIONS TO ANALYZE ===");
            echo json_encode([
                'success' => false,
                'message' => 'No valid questions found - all questions were empty or contained no meaningful content',
                'existingTopics' => [],
                'newTopics' => [],
                'mappings' => []
            ]);
            exit;
        }
        
        // Call topic identification function
        $topicIdentification = performTopicIdentification($questionsForChatGPT, $usercourseid, $conn);
        
        if ($topicIdentification && $topicIdentification['success']) {
            error_log("Topic identification SUCCESS");
            error_log("Matched topics: " . count($topicIdentification['existingTopics'] ?? []));
            error_log("New topics suggested: " . count($topicIdentification['newTopics'] ?? []));
            
            echo json_encode($topicIdentification);
        } else {
            error_log("Topic identification FAILED: " . ($topicIdentification['message'] ?? 'Unknown error'));
            echo json_encode([
                'success' => false,
                'message' => $topicIdentification['message'] ?? 'Topic identification failed',
                'fallback' => true
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Topic identification EXCEPTION: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        echo json_encode([
            'success' => false,
            'message' => 'Topic identification failed: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method. Only POST is allowed.'
    ]);
}
?>
