<?php
require_once '../../../db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Action is required']);
    exit;
}

try {
    $action = $input['action'];
    
    switch ($action) {
        case 'update_existing':
            if (!isset($input['question_id']) || !isset($input['exam_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Question ID and Exam ID are required']);
                exit;
            }
            
            $questionId = $input['question_id'];
            $examId = $input['exam_id'];
            
            // Update the existing question's examid using MySQLi
            $questionId = (int)$questionId;
            $examId_escaped = $conn->real_escape_string($examId);
            
            $query = "UPDATE question_bank SET examid = '$examId_escaped' WHERE questionid = $questionId";
            $result = $conn->query($query);
            
            if (!$result) {
                throw new Exception("Update query failed: " . $conn->error);
            }
            
            if ($conn->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Question updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'No question was updated']);
            }
            break;
            
        case 'check_null_exam_id':
            if (!isset($input['question_ids']) || !is_array($input['question_ids'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Question IDs array is required']);
                exit;
            }
            
            $questionIds = array_map('intval', $input['question_ids']);
            $ids_string = implode(',', $questionIds);
            
            $query = "SELECT questionid, question, examid FROM question_bank WHERE questionid IN ($ids_string)";
            $result = $conn->query($query);
            
            if (!$result) {
                throw new Exception("Select query failed: " . $conn->error);
            }
            
            $questions = [];
            while ($row = $result->fetch_assoc()) {
                $questions[] = $row;
            }
            
            $nullExamIdQuestions = array_filter($questions, function($q) {
                return $q['examid'] === null;
            });
            
            $assignedQuestions = array_filter($questions, function($q) {
                return $q['examid'] !== null;
            });
            
            echo json_encode([
                'success' => true,
                'null_exam_id' => array_values($nullExamIdQuestions),
                'assigned' => array_values($assignedQuestions)
            ]);
            break;
            
        case 'bulk_update_null_exam_id':
            if (!isset($input['question_ids']) || !isset($input['exam_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Question IDs and Exam ID are required']);
                exit;
            }
            
            $questionIds = array_map('intval', $input['question_ids']);
            $examId_escaped = $conn->real_escape_string($input['exam_id']);
            $ids_string = implode(',', $questionIds);
            
            // Only update questions with null examid
            $query = "UPDATE question_bank SET examid = '$examId_escaped' WHERE questionid IN ($ids_string) AND examid IS NULL";
            $result = $conn->query($query);
            
            if (!$result) {
                throw new Exception("Bulk update query failed: " . $conn->error);
            }
            
            $updatedCount = $conn->affected_rows;
            
            echo json_encode([
                'success' => true,
                'updated_count' => $updatedCount,
                'message' => "$updatedCount questions updated successfully"
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
    
} catch (Exception $e) {
    error_log("Duplicate handler error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error occurred']);
}
?>