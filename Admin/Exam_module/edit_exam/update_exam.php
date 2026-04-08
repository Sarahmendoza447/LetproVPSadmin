<?php
session_start();

// Enable error logging for debugging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/update_exam_errors.log');

// Set proper headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Turn off error display to prevent HTML from mixing with JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Log all received data for debugging
error_log('=== UPDATE EXAM REQUEST START ===');
error_log('REQUEST_METHOD: ' . $_SERVER['REQUEST_METHOD']);
error_log('REQUEST_URI: ' . $_SERVER['REQUEST_URI']);
error_log('Received POST data: ' . print_r($_POST, true));
error_log('Received FILES data: ' . print_r($_FILES, true));
error_log('Session data: ' . print_r($_SESSION, true));

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../../db_connect.php';

if (!isset($_POST['examId']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$examId = intval($_POST['examId']);
$action = $_POST['action'];
$adminId = $_SESSION['admin_id'];

// Log received data for debugging
error_log("Received POST data: " . print_r($_POST, true));
error_log("Exam ID: $examId, Action: $action, Admin ID: $adminId");

try {
    // Admin can edit all exams - just verify exam exists
    $stmtVerify = $conn->prepare("SELECT examid FROM thesis.exam WHERE examid = ?");
    $stmtVerify->bind_param("i", $examId);
    $stmtVerify->execute();
    $verifyResult = $stmtVerify->get_result();
    
    if ($verifyResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Exam not found']);
        exit();
    }
    $stmtVerify->close();
    
    if ($action === 'delete') {
        // Delete all questions associated with this exam first
        $deleteQuestionsStmt = $conn->prepare("DELETE FROM thesis.question_bank WHERE examid = ?");
        $deleteQuestionsStmt->bind_param("i", $examId);
        $questionsDeleted = $deleteQuestionsStmt->execute();
        $deleteQuestionsStmt->close();
        
        if (!$questionsDeleted) {
            error_log("Failed to delete questions for exam ID: $examId");
            echo json_encode(['success' => false, 'message' => 'Failed to delete exam questions']);
            exit();
        }
        
        // Then delete the exam (admin can delete any exam)
        $stmt = $conn->prepare("DELETE FROM thesis.exam WHERE examid = ?");
        $stmt->bind_param("i", $examId);
        
        if ($stmt->execute()) {
            error_log("Exam deleted successfully - ID: $examId, Questions also deleted");
            echo json_encode(['success' => true, 'message' => 'Exam and all questions deleted successfully']);
        } else {
            error_log("Failed to delete exam - ID: $examId, Error: " . $stmt->error);
            echo json_encode(['success' => false, 'message' => 'Failed to delete exam']);
        }
        $stmt->close();
        
    } else if ($action === 'update') {
        // Update the exam
        $examName = $_POST['exam_id'] ?? '';
        $status = $_POST['status'] ?? 'draft';
        $duration_hours = isset($_POST['duration_hours']) ? intval($_POST['duration_hours']) : 0;
        $duration_minutes = isset($_POST['duration_minutes']) ? intval($_POST['duration_minutes']) : 0;
        $duration = sprintf('%02d:%02d:00', $duration_hours, $duration_minutes);
        $visibleto = isset($_POST['visibleto']) ? $_POST['visibleto'] : '';
        
        // Handle array visibleto (multiple classes)
        if (is_array($visibleto)) {
            $visibleto = implode(',', $visibleto);
        }

        // Get schedule date and time if status is scheduled
        $startDate = null;
        $endDate = null;
        if ($status === 'scheduled') {
            $scheduleStartDate = $_POST['schedule_start_date'] ?? '';
            $scheduleStartTime = $_POST['schedule_start_time'] ?? '';
            $scheduleEndDate = $_POST['schedule_end_date'] ?? '';
            $scheduleEndTime = $_POST['schedule_end_time'] ?? '';
            
            if (!empty($scheduleStartDate) && !empty($scheduleStartTime)) {
                $startDate = $scheduleStartDate . ' ' . $scheduleStartTime . ':00';
            }
            if (!empty($scheduleEndDate) && !empty($scheduleEndTime)) {
                $endDate = $scheduleEndDate . ' ' . $scheduleEndTime . ':00';
            }
        }

        error_log("Update exam - Name: $examName, Status: $status, Duration: $duration, Visible to: $visibleto, Start: $startDate, End: $endDate");

        $stmt = $conn->prepare("UPDATE thesis.exam SET exam_name = ?, status = ?, duration = ?, visibleto = ?, start_date = ?, end_date = ?, date_modified = NOW() WHERE examid = ?");
        if (!$stmt) {
            error_log("Failed to prepare update statement: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Database preparation error']);
            exit();
        }
        
        $stmt->bind_param("ssssssi", $examName, $status, $duration, $visibleto, $startDate, $endDate, $examId);
        $success = $stmt->execute();
        
        if (!$success) {
            error_log("Failed to execute update: " . $stmt->error);
        } else {
            error_log("Exam update executed - Affected rows: " . $stmt->affected_rows);
        }
        
        $stmt->close();

        // Delete questions if requested
        if ($success && isset($_POST['delete_questions']) && is_array($_POST['delete_questions'])) {
            $deleteStmt = $conn->prepare("DELETE FROM thesis.question_bank WHERE questionid = ? AND examid = ?");
            foreach ($_POST['delete_questions'] as $delQid) {
                $delQidInt = intval($delQid);
                $deleteStmt->bind_param("ii", $delQidInt, $examId);
                $deleteStmt->execute();
            }
            $deleteStmt->close();
        }

        // Update questions if provided
        if ($success && isset($_POST['questions']) && is_array($_POST['questions'])) {
            foreach ($_POST['questions'] as $qIdx => $qData) {
                $questionid = isset($qData['questionid']) ? intval($qData['questionid']) : null;
                $question_text = $qData['question'] ?? '';
                $explanation = $qData['explanation'] ?? '';
                $points = isset($qData['points']) ? floatval($qData['points']) : 1.0;
                $topicid = isset($qData['topic']) ? intval($qData['topic']) : null;
                $correct_ans = $qData['correct_ans'] ?? '';
                $option_a = $qData['a'] ?? '';
                $option_b = $qData['b'] ?? '';
                $option_c = $qData['c'] ?? '';
                $option_d = $qData['d'] ?? '';

                $imgFields = ['question2' => 'question_img', 'a2' => 'a_img', 'b2' => 'b_img', 'c2' => 'c_img', 'd2' => 'd_img'];
                $imgBlobs = [];
                $imgUpdate = []; // Track which images should be updated
                
                error_log("Processing question index $qIdx - Question ID: $questionid");
                
                // Check if this image should be deleted (from images_to_delete array)
                $imagesToDeleteList = [];
                if (isset($_POST['images_to_delete'])) {
                    $imagesToDeleteList = json_decode($_POST['images_to_delete'], true);
                    error_log("Images to delete: " . print_r($imagesToDeleteList, true));
                }
                
                foreach ($imgFields as $col => $inputName) {
                    $imgBlobs[$col] = null;
                    $imgUpdate[$col] = false;
                    
                    // Check if this specific image should be deleted
                    $shouldDelete = false;
                    foreach ($imagesToDeleteList as $deleteItem) {
                        if ($deleteItem['questionIdx'] == $qIdx && $deleteItem['imageType'] == $col) {
                            $shouldDelete = true;
                            break;
                        }
                    }
                    
                    if ($shouldDelete) {
                        // Mark for deletion (set to NULL)
                        $imgBlobs[$col] = null;
                        $imgUpdate[$col] = true;
                        error_log("✓ Deleting image: $col for question index $qIdx (questionid: $questionid)");
                        continue;
                    }
                    
                    // Check if new image was uploaded
                    if (
                        isset($_FILES['questions']['name']) &&
                        isset($_FILES['questions']['name'][$qIdx]) &&
                        isset($_FILES['questions']['name'][$qIdx][$inputName]) &&
                        $_FILES['questions']['name'][$qIdx][$inputName] &&
                        isset($_FILES['questions']['tmp_name'][$qIdx][$inputName]) &&
                        is_uploaded_file($_FILES['questions']['tmp_name'][$qIdx][$inputName])
                    ) {
                        $tmpName = $_FILES['questions']['tmp_name'][$qIdx][$inputName];
                        $imgBlobs[$col] = file_get_contents($tmpName);
                        $imgUpdate[$col] = true;
                        error_log("✓ New image uploaded for: $col for question index $qIdx (size: " . strlen($imgBlobs[$col]) . " bytes)");
                    }
                }
                
                error_log("Image update flags for question $qIdx: " . json_encode($imgUpdate));

                if (!$questionid) {
                    // Check for duplicate questions before inserting
                    $checkStmt = $conn->prepare("SELECT questionid FROM thesis.question_bank WHERE question = ? AND a = ? AND b = ? AND c = ? AND d = ? AND examid = ?");
                    $checkStmt->bind_param("sssssi", $question_text, $option_a, $option_b, $option_c, $option_d, $examId);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    
                    if ($checkResult->num_rows > 0) {
                        // Duplicate found, skip this question
                        $checkStmt->close();
                        continue;
                    }
                    $checkStmt->close();
                    
                    // INSERT new question - use simple approach
                    $sql = "INSERT INTO thesis.question_bank (question, explanation, points, topicid, correct_ans, a, b, c, d, examid, usercourseid, question2, a2, b2, c2, d2) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $stmtQ = $conn->prepare($sql);
                    if (!$stmtQ) {
                        error_log("Prepare failed for INSERT: " . $conn->error);
                        continue;
                    }
                    $stmtQ->bind_param("ssdisssssiisssss", 
                        $question_text,
                        $explanation,
                        $points,
                        $topicid,
                        $correct_ans,
                        $option_a,
                        $option_b,
                        $option_c,
                        $option_d,
                        $examId,
                        $adminId,
                        $imgBlobs['question2'],
                        $imgBlobs['a2'],
                        $imgBlobs['b2'],
                        $imgBlobs['c2'],
                        $imgBlobs['d2']
                    );
                    if (!$stmtQ->execute()) {
                        error_log("Execute failed for INSERT: " . $stmtQ->error);
                    }
                    $stmtQ->close();
                    continue;
                }

                // UPDATE existing question
                // Check for duplicate questions before updating (excluding current question)
                $checkStmt = $conn->prepare("SELECT questionid FROM thesis.question_bank WHERE question = ? AND a = ? AND b = ? AND c = ? AND d = ? AND examid = ? AND questionid != ?");
                $checkStmt->bind_param("sssssii", $question_text, $option_a, $option_b, $option_c, $option_d, $examId, $questionid);
                $checkStmt->execute();
                $checkResult = $checkStmt->get_result();
                
                if ($checkResult->num_rows > 0) {
                    // Duplicate found, skip this question
                    $checkStmt->close();
                    continue;
                }
                $checkStmt->close();
                
                // UPDATE existing question - only update images if new ones uploaded or deleted
                $updateFields = "question = ?, explanation = ?, points = ?, topicid = ?, correct_ans = ?, a = ?, b = ?, c = ?, d = ?";
                $bindTypes = "ssdisssss";
                $bindValues = [$question_text, $explanation, $points, $topicid, $correct_ans, $option_a, $option_b, $option_c, $option_d];
                
                // Only add image fields that should be updated
                foreach ($imgFields as $col => $inputName) {
                    if ($imgUpdate[$col]) {
                        $updateFields .= ", $col = ?";
                        $bindTypes .= "s"; // Use 's' for string - it handles NULL and BLOB data
                        $bindValues[] = $imgBlobs[$col];
                        error_log("Adding $col to UPDATE query (value is " . ($imgBlobs[$col] === null ? "NULL" : strlen($imgBlobs[$col]) . " bytes") . ")");
                    }
                }
                
                $sql = "UPDATE thesis.question_bank SET $updateFields WHERE questionid = ?";
                $bindTypes .= "i";
                $bindValues[] = $questionid;
                
                error_log("Final UPDATE query: $sql");
                error_log("Bind types: $bindTypes");
                error_log("Number of values: " . count($bindValues));
                
                $stmtQ = $conn->prepare($sql);
                if (!$stmtQ) {
                    error_log("❌ Prepare failed for UPDATE: " . $conn->error);
                    continue;
                }
                
                $stmtQ->bind_param($bindTypes, ...$bindValues);
                if (!$stmtQ->execute()) {
                    error_log("❌ Execute failed for UPDATE: " . $stmtQ->error);
                } else {
                    error_log("✓ UPDATE successful for questionid $questionid - Affected rows: " . $stmtQ->affected_rows);
                }
                $stmtQ->close();
            }
        }

        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Exam updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update exam']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    error_log("Update Exam Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['success' => false, 'message' => 'Database error occurred. Please check server logs.']);
}

if (isset($conn)) {
    $conn->close();
}
?>
