<?php
// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../../../db_connect.php';

header('Content-Type: application/json');

// Log the incoming request
error_log("Duplicate check request received: " . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$inputRaw = file_get_contents('php://input');
error_log("Raw input received: " . $inputRaw);

$input = json_decode($inputRaw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    error_log("JSON decode error: " . json_last_error_msg());
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
    exit;
}

if (!isset($input['questions']) || !is_array($input['questions'])) {
    error_log("Questions array not found or not array. Input keys: " . implode(', ', array_keys($input)));
    http_response_code(400);
    echo json_encode(['error' => 'Questions array is required']);
    exit;
}

$questions = $input['questions'];
$duplicates = [];
$autoDeletedCount = 0;

error_log("Processing " . count($questions) . " questions for duplicate check");

try {
    foreach ($questions as $index => $question) {
        error_log("Checking question $index: " . json_encode($question));
        
        if (!isset($question['question_text']) || empty(trim($question['question_text']))) {
            error_log("Question $index has no question_text, skipping");
            continue;
        }

        $questionText = trim($question['question_text']);
        
        // Search for similar questions in the database using MySQLi
        $questionText_escaped = $conn->real_escape_string($questionText);
        $query = "
            SELECT questionid, question, a, b, c, d, 
                   correct_ans, examid, topicid
            FROM question_bank 
            WHERE LOWER(TRIM(question)) = LOWER(TRIM('$questionText_escaped'))
        ";
        
        error_log("Executing query: $query");
        
        $result = $conn->query($query);
        
        if (!$result) {
            error_log("Query failed: " . $conn->error);
            throw new Exception("Database query failed: " . $conn->error);
        }
        
        $existingQuestions = [];
        $questionsWithNullExamId = [];
        
        while ($row = $result->fetch_assoc()) {
            $existingQuestions[] = $row;
            
            // Separate questions with null examid for auto-deletion
            if ($row['examid'] === null || $row['examid'] === '') {
                $questionsWithNullExamId[] = $row['questionid'];
            }
        }
        
        error_log("Found " . count($existingQuestions) . " existing questions for question $index");
        error_log("Found " . count($questionsWithNullExamId) . " questions with null examid to auto-delete");
        
        // Auto-delete questions with null examid
        if (!empty($questionsWithNullExamId)) {
            $deleteIds = implode(',', array_map('intval', $questionsWithNullExamId));
            $deleteQuery = "DELETE FROM question_bank WHERE questionid IN ($deleteIds)";
            
            error_log("Auto-deleting questions with null examid: $deleteQuery");
            
            if ($conn->query($deleteQuery)) {
                $autoDeletedCount += count($questionsWithNullExamId);
                error_log("Successfully auto-deleted " . count($questionsWithNullExamId) . " questions with null examid");
                
                // Remove the deleted questions from existingQuestions array
                $existingQuestions = array_filter($existingQuestions, function($q) {
                    return $q['examid'] !== null && $q['examid'] !== '';
                });
            } else {
                error_log("Failed to auto-delete questions: " . $conn->error);
            }
        }
        
        // Only show in modal if there are questions assigned to actual exams
        if (!empty($existingQuestions)) {
            // Convert to match the expected format
            $formattedExisting = [];
            foreach ($existingQuestions as $existing) {
                $formattedExisting[] = [
                    'id' => $existing['questionid'], // Use questionid as id
                    'question_text' => $existing['question'],
                    'option_a' => $existing['a'],
                    'option_b' => $existing['b'],
                    'option_c' => $existing['c'],
                    'option_d' => $existing['d'],
                    'correct_answer' => $existing['correct_ans'],
                    'exam_id' => $existing['examid'], // examid without underscore
                    'created_at' => date('Y-m-d H:i:s') // question_bank might not have created_at
                ];
            }
            
            $duplicates[] = [
                'index' => $index,
                'new_question' => $question,
                'existing_questions' => $formattedExisting
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'has_duplicates' => !empty($duplicates),
        'duplicates' => $duplicates,
        'auto_deleted_count' => $autoDeletedCount,
        'message' => $autoDeletedCount > 0 ? 
            "Auto-deleted $autoDeletedCount duplicate question(s) that were not assigned to any exam." : 
            "No unassigned duplicate questions found."
    ]);
    
} catch (Exception $e) {
    error_log("Duplicate check error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error occurred']);
}
?>