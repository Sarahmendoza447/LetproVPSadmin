<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Check request method
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    // Include database connection
    require_once '../../../db_connect.php';
    
    // Get form data
    $userId = $_SESSION['admin_id'];
    $examName = $_POST['exam_id'] ?? '';
    $status = $_POST['status'] ?? 'draft';
    $questions = $_POST['questions'] ?? [];
    $userCourseId = isset($_POST['usercourseid']) ? intval($_POST['usercourseid']) : null;
    $visibleTo = isset($_POST['visibleto']) ? trim($_POST['visibleto']) : '';
    $durationHours = isset($_POST['duration_hours']) ? intval($_POST['duration_hours']) : 0;
    $durationMinutes = isset($_POST['duration_minutes']) ? intval($_POST['duration_minutes']) : 0;
    $duration = sprintf('%02d:%02d:00', $durationHours, $durationMinutes);
    $repeatQuestion = isset($_POST['repeat_question']) ? 1 : 0; // 1 if checked, 0 if not
    $examType = isset($_POST['exam_type']) ? $_POST['exam_type'] : 'practice'; // 'mock' or 'practice' (default)
    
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

    // Basic validation
    if (empty($examName)) {
        throw new Exception('Exam Name/Title is required');
    }
    if (empty($questions)) {
        throw new Exception('At least one question is required');
    }
    if (empty($visibleTo)) {
        throw new Exception('Visible To selection is required');
    }

    // Debug: Log received data
    error_log("[SAVE EXAM] Exam name: " . ($examName ?? 'NULL'));
    error_log("[SAVE EXAM] Number of questions: " . count($questions));
    error_log("[SAVE EXAM] FILES keys: " . implode(', ', array_keys($_FILES)));
    if (isset($_FILES['questions'])) {
        error_log("[SAVE EXAM] Questions FILES structure exists");
    } else {
        error_log("[SAVE EXAM] No questions in FILES");
    }

    // Start transaction
    $conn->begin_transaction();

    // Insert exam (facultyid set to NULL for admin)
    if ($userCourseId) {
        $examQuery = "INSERT INTO exam (facultyid, usercourseid, exam_name, date_uploaded, date_modified, status, duration, visibleto, repeat_question, exam_type, start_date, end_date)
                      VALUES (NULL, ?, ?, NOW(), NULL, ?, ?, ?, ?, ?, ?, ?)";
        $examStmt = $conn->prepare($examQuery);
        if (!$examStmt) {
            throw new Exception('Failed to prepare exam statement: ' . $conn->error);
        }
        $examStmt->bind_param("issssisss", $userCourseId, $examName, $status, $duration, $visibleTo, $repeatQuestion, $examType, $startDate, $endDate);
    } else {
        $examQuery = "INSERT INTO exam (facultyid, exam_name, date_uploaded, date_modified, status, duration, visibleto, repeat_question, exam_type, start_date, end_date)
                      VALUES (NULL, ?, NOW(), NULL, ?, ?, ?, ?, ?, ?, ?)";
        $examStmt = $conn->prepare($examQuery);
        if (!$examStmt) {
            throw new Exception('Failed to prepare exam statement: ' . $conn->error);
        }
        $examStmt->bind_param("ssssiss", $examName, $status, $duration, $visibleTo, $repeatQuestion, $examType, $startDate, $endDate);
    }

    if (!$examStmt->execute()) {
        throw new Exception('Failed to create exam: ' . $examStmt->error);
    }

    $newExamId = $conn->insert_id;
    $examStmt->close();

    // Insert questions - using correct database column names
    $questionQuery = "INSERT INTO question_bank (examid, topicid, question, question2, a, a2, b, b2, c, c2, d, d2, correct_ans, usercourseid, explanation, points)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $questionStmt = $conn->prepare($questionQuery);
    if (!$questionStmt) {
        throw new Exception('Failed to prepare question statement: ' . $conn->error);
    }

    foreach ($questions as $index => $question) {
        // Debug logging to see what's received
        error_log("[SAVE EXAM] Processing question " . ($index + 1));
        error_log("[SAVE EXAM] Question text: " . ($question['question'] ?? 'NULL'));
        error_log("[SAVE EXAM] Choice A: " . ($question['a'] ?? 'NULL'));
        error_log("[SAVE EXAM] Choice B: " . ($question['b'] ?? 'NULL'));
        error_log("[SAVE EXAM] Choice C: " . ($question['c'] ?? 'NULL'));
        error_log("[SAVE EXAM] Choice D: " . ($question['d'] ?? 'NULL'));
        error_log("[SAVE EXAM] Correct answer RAW: " . ($question['correct_ans'] ?? 'NULL'));
        error_log("[SAVE EXAM] Full question data: " . print_r($question, true));
        
        // Fix field name mapping to match frontend
        $topicId = !empty($question['topic']) ? intval($question['topic']) : null;
        $qText = $question['question'] ?? '';
        
        // Images are sent as form files, not in the questions array
        $qImg = null;
        if (isset($_FILES['questions']['tmp_name'][$index]['question_img']) && 
            is_uploaded_file($_FILES['questions']['tmp_name'][$index]['question_img'])) {
            $qImg = file_get_contents($_FILES['questions']['tmp_name'][$index]['question_img']);
        }
        
        $aText = $question['a'] ?? '';
        $aImg = null;
        if (isset($_FILES['questions']['tmp_name'][$index]['a_img']) && 
            is_uploaded_file($_FILES['questions']['tmp_name'][$index]['a_img'])) {
            $aImg = file_get_contents($_FILES['questions']['tmp_name'][$index]['a_img']);
        }
        
        $bText = $question['b'] ?? '';
        $bImg = null;
        if (isset($_FILES['questions']['tmp_name'][$index]['b_img']) && 
            is_uploaded_file($_FILES['questions']['tmp_name'][$index]['b_img'])) {
            $bImg = file_get_contents($_FILES['questions']['tmp_name'][$index]['b_img']);
        }
        
        $cText = $question['c'] ?? '';
        $cImg = null;
        if (isset($_FILES['questions']['tmp_name'][$index]['c_img']) && 
            is_uploaded_file($_FILES['questions']['tmp_name'][$index]['c_img'])) {
            $cImg = file_get_contents($_FILES['questions']['tmp_name'][$index]['c_img']);
        }
        
        $dText = $question['d'] ?? '';
        $dImg = null;
        if (isset($_FILES['questions']['tmp_name'][$index]['d_img']) && 
            is_uploaded_file($_FILES['questions']['tmp_name'][$index]['d_img'])) {
            $dImg = file_get_contents($_FILES['questions']['tmp_name'][$index]['d_img']);
        }
        
        $correctAns = $question['correct_ans'] ?? '';
        $explanation = $question['explanation'] ?? '';
        $points = isset($question['points']) ? floatval($question['points']) : 1.0;
        
        // Debug the values being inserted
        error_log("[SAVE EXAM] Correct answer before processing: '" . $correctAns . "'");
        
        // Debug the values being inserted
        error_log("[SAVE EXAM] Question " . $index . " values:");
        error_log("- Topic: " . ($topicId ?? 'NULL'));
        error_log("- Question: " . (empty($qText) ? 'EMPTY' : 'HAS_TEXT'));
        error_log("- Correct Answer FINAL: '" . $correctAns . "' (keeping as letter)");
        error_log("- Points: " . $points);
        error_log("- Images: Q=" . ($qImg ? 'YES' : 'NO') . 
                 ", A=" . ($aImg ? 'YES' : 'NO') . 
                 ", B=" . ($bImg ? 'YES' : 'NO') . 
                 ", C=" . ($cImg ? 'YES' : 'NO') . 
                 ", D=" . ($dImg ? 'YES' : 'NO'));

        // Log values before binding
        error_log("[SAVE EXAM] About to bind:");
        error_log("- qText: '" . $qText . "'");
        error_log("- aText: '" . $aText . "'");
        error_log("- bText: '" . $bText . "'");
        error_log("- cText: '" . $cText . "'");
        error_log("- dText: '" . $dText . "'");
        
        $bindResult = $questionStmt->bind_param(
            "iisssssssssssssd",
            $newExamId, $topicId,
            $qText, $qImg,
            $aText, $aImg,
            $bText, $bImg,
            $cText, $cImg,
            $dText, $dImg,
            $correctAns, $userCourseId, $explanation, $points
        );
        
        if (!$bindResult) {
            error_log("[SAVE EXAM] Bind param failed: " . $questionStmt->error);
            throw new Exception('Failed to bind parameters for question #' . ($index + 1) . ': ' . $questionStmt->error);
        } else {
            error_log("[SAVE EXAM] Bind param successful for question " . ($index + 1));
        }

        if (!is_null($qImg)) $questionStmt->send_long_data(4, $qImg);
        if (!is_null($aImg)) $questionStmt->send_long_data(6, $aImg);
        if (!is_null($bImg)) $questionStmt->send_long_data(8, $bImg);
        if (!is_null($cImg)) $questionStmt->send_long_data(10, $cImg);
        if (!is_null($dImg)) $questionStmt->send_long_data(12, $dImg);

        if (!$questionStmt->execute()) {
            throw new Exception('Failed to save question #' . ($index + 1) . ': ' . $questionStmt->error);
        }
    }

    $questionStmt->close();
    $conn->commit();

    // Success response - redirect to admin exam list
    $redirectUrl = '../view_exam/Admin_Exams.php';
    if ($userCourseId) {
        $redirectUrl .= '?ucid=' . urlencode($userCourseId);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Exam saved successfully with ' . count($questions) . ' questions',
        'examId' => $newExamId,
        'redirect' => $redirectUrl
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn->ping()) {
        $conn->rollback();
    }
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>