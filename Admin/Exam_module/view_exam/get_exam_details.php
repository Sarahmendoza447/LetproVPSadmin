<?php
session_start();

// Set proper headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../../db_connect.php';

if (!isset($_GET['examid'])) {
    echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
    exit();
}

$examId = intval($_GET['examid']);
$adminId = $_SESSION['admin_id'];

try {
    // Fetch exam details with faculty name (admin can see all)
    $stmt = $conn->prepare("
        SELECT e.*, 
               COALESCE(CONCAT(f.fname, ' ', IFNULL(CONCAT(f.mi, '. '), ''), f.lname), 'Admin') as uploaded_by
        FROM exam e
        LEFT JOIN faculty f ON e.facultyid = f.facultyid
        WHERE e.examid = ?
    ");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $examId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Add default values for missing fields
        if (!isset($row['exam_visibility'])) {
            $row['exam_visibility'] = 'hidden';
        }
        if (!isset($row['exam_id'])) {
            $row['exam_id'] = 'Exam #' . $row['examid'];
        }
        
        // Get class names from visibleto field
        $classNames = [];
        if (!empty($row['visibleto'])) {
            $classIds = explode(',', $row['visibleto']);
            if (!empty($classIds)) {
                $placeholders = implode(',', array_fill(0, count($classIds), '?'));
                $classStmt = $conn->prepare("SELECT classname FROM class_list WHERE classlistid IN ($placeholders)");
                if ($classStmt) {
                    $types = str_repeat('i', count($classIds));
                    $classStmt->bind_param($types, ...$classIds);
                    $classStmt->execute();
                    $classResult = $classStmt->get_result();
                    while ($classRow = $classResult->fetch_assoc()) {
                        $classNames[] = $classRow['classname'];
                    }
                    $classStmt->close();
                }
            }
        }
        $row['visible_classes'] = !empty($classNames) ? implode(', ', $classNames) : 'None';
        
        // Fetch questions with topic details
        $questionsStmt = $conn->prepare("
            SELECT 
                qb.questionid,
                qb.question,
                qb.question2,
                qb.a, qb.a2,
                qb.b, qb.b2,
                qb.c, qb.c2,
                qb.d, qb.d2,
                qb.correct_ans,
                qb.points,
                qb.explanation,
                qb.topicid,
                t.topic_name
            FROM question_bank qb
            LEFT JOIN topic t ON qb.topicid = t.topicid
            WHERE qb.examid = ?
            ORDER BY qb.questionid ASC
        ");
        if (!$questionsStmt) {
            throw new Exception("Prepare questions failed: " . $conn->error);
        }
        $questionsStmt->bind_param("i", $examId);
        $questionsStmt->execute();
        $questionsResult = $questionsStmt->get_result();
        
        $questions = [];
        while ($questionRow = $questionsResult->fetch_assoc()) {
            // Convert BLOB images to base64 data URIs
            if (!empty($questionRow['question2'])) {
                $questionRow['question2'] = 'data:image/jpeg;base64,' . base64_encode($questionRow['question2']);
            }
            if (!empty($questionRow['a2'])) {
                $questionRow['a2'] = 'data:image/jpeg;base64,' . base64_encode($questionRow['a2']);
            }
            if (!empty($questionRow['b2'])) {
                $questionRow['b2'] = 'data:image/jpeg;base64,' . base64_encode($questionRow['b2']);
            }
            if (!empty($questionRow['c2'])) {
                $questionRow['c2'] = 'data:image/jpeg;base64,' . base64_encode($questionRow['c2']);
            }
            if (!empty($questionRow['d2'])) {
                $questionRow['d2'] = 'data:image/jpeg;base64,' . base64_encode($questionRow['d2']);
            }
            $questions[] = $questionRow;
        }
        
        echo json_encode([
            'success' => true,
            'exam' => $row,
            'questions' => $questions
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Exam not found']);
    }
    
    $stmt->close();
} catch (Exception $e) {
    error_log("Get exam details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

if (isset($conn)) {
    $conn->close();
}
?>
