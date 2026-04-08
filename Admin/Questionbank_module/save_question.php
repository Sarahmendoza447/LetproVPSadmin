<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

// Import database connection
require_once '../../db_connect.php';

// Get admin ID from session
$adminId = $_SESSION['admin_id'];

// Set content type to JSON for response
header('Content-Type: application/json');

// Check if connection is successful
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

// Process form data
$action = isset($_POST['action']) ? $_POST['action'] : 'add';

// For adding new question
if ($action == 'add') {
    // Get basic form data
    $usercourseid = isset($_POST['usercourseid']) && !empty($_POST['usercourseid']) ? intval($_POST['usercourseid']) : null;
    $topicId = isset($_POST['topicId']) && !empty($_POST['topicId']) ? intval($_POST['topicId']) : null;
    $question = isset($_POST['question']) ? $_POST['question'] : '';
    $optionA = isset($_POST['optionA']) ? $_POST['optionA'] : '';
    $optionB = isset($_POST['optionB']) ? $_POST['optionB'] : '';
    $optionC = isset($_POST['optionC']) ? $_POST['optionC'] : '';
    $optionD = isset($_POST['optionD']) ? $_POST['optionD'] : '';
    $points = isset($_POST['points']) ? floatval($_POST['points']) : 1.0;
    $explanation = isset($_POST['explanation']) ? $_POST['explanation'] : '';
    $correctAnswer = isset($_POST['correctAnswer']) ? $_POST['correctAnswer'] : '';
    
    // Validate required data
    if (empty($correctAnswer)) {
        echo json_encode(['success' => false, 'message' => 'Please select the correct answer']);
        exit();
    }
    
    // Check if question already exists for this user course
    try {
        $checkStmt = $conn->prepare("SELECT questionid FROM question_bank WHERE question = ?");
        $checkStmt->bind_param("s", $question);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'This question already exists in the database']);
            $checkStmt->close();
            exit();
        }
        $checkStmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error checking for duplicate question: ' . $e->getMessage()]);
        exit();
    }
    
    // Get image data as BLOBs for DB
    $questionImage = (isset($_FILES['questionImage']) && $_FILES['questionImage']['error'] === UPLOAD_ERR_OK)
        ? file_get_contents($_FILES['questionImage']['tmp_name']) : null;
    $optionAImage = (isset($_FILES['optionAImage']) && $_FILES['optionAImage']['error'] === UPLOAD_ERR_OK)
        ? file_get_contents($_FILES['optionAImage']['tmp_name']) : null;
    $optionBImage = (isset($_FILES['optionBImage']) && $_FILES['optionBImage']['error'] === UPLOAD_ERR_OK)
        ? file_get_contents($_FILES['optionBImage']['tmp_name']) : null;
    $optionCImage = (isset($_FILES['optionCImage']) && $_FILES['optionCImage']['error'] === UPLOAD_ERR_OK)
        ? file_get_contents($_FILES['optionCImage']['tmp_name']) : null;
    $optionDImage = (isset($_FILES['optionDImage']) && $_FILES['optionDImage']['error'] === UPLOAD_ERR_OK)
        ? file_get_contents($_FILES['optionDImage']['tmp_name']) : null;

    try {
        $stmt = $conn->prepare("INSERT INTO question_bank 
            (usercourseid, topicid, question, question2, a, a2, b, b2, c, c2, d, d2, points, explanation, correct_ans) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param("iissssssssssdss",
            $usercourseid,
            $topicId,
            $question,
            $questionImage,
            $optionA,
            $optionAImage,
            $optionB,
            $optionBImage,
            $optionC,
            $optionCImage,
            $optionD,
            $optionDImage,
            $points,
            $explanation,
            $correctAnswer
        );

        // For BLOBs, use send_long_data
        if ($questionImage !== null) $stmt->send_long_data(3, $questionImage);
        if ($optionAImage !== null) $stmt->send_long_data(5, $optionAImage);
        if ($optionBImage !== null) $stmt->send_long_data(7, $optionBImage);
        if ($optionCImage !== null) $stmt->send_long_data(9, $optionCImage);
        if ($optionDImage !== null) $stmt->send_long_data(11, $optionDImage);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Question added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save question: ' . $stmt->error]);
        }
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} 
// For updating existing question
else if ($action == 'update') {
    $questionId = isset($_POST['questionId']) ? intval($_POST['questionId']) : 0;
    
    if (!$questionId) {
        echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
        exit();
    }
    
    // Get updated data
    $usercourseid = isset($_POST['usercourseid']) && !empty($_POST['usercourseid']) ? intval($_POST['usercourseid']) : null;
    $topicId = isset($_POST['topicId']) && !empty($_POST['topicId']) ? intval($_POST['topicId']) : null;
    $question = isset($_POST['question']) ? $_POST['question'] : '';
    $optionA = isset($_POST['optionA']) ? $_POST['optionA'] : '';
    $optionB = isset($_POST['optionB']) ? $_POST['optionB'] : '';
    $optionC = isset($_POST['optionC']) ? $_POST['optionC'] : '';
    $optionD = isset($_POST['optionD']) ? $_POST['optionD'] : '';
    $points = isset($_POST['points']) ? floatval($_POST['points']) : 1.0;
    $explanation = isset($_POST['explanation']) ? $_POST['explanation'] : '';
    $correctAnswer = isset($_POST['correctAnswer']) ? $_POST['correctAnswer'] : '';
    
    // Validate required data
    if (empty($correctAnswer)) {
        echo json_encode(['success' => false, 'message' => 'Please select the correct answer']);
        exit();
    }
    
    // Update the question in the database
    try {
        $stmt = $conn->prepare("UPDATE question_bank SET 
                               usercourseid = ?, topicid = ?, question = ?, a = ?, b = ?, c = ?, d = ?, points = ?, explanation = ?, correct_ans = ? 
                               WHERE questionid = ?");
        
        $stmt->bind_param("iisssssdsi", 
            $usercourseid,
            $topicId, 
            $question, 
            $optionA, 
            $optionB, 
            $optionC, 
            $optionD, 
            $points,
            $explanation,
            $correctAnswer,
            $questionId
        );
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Question updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update question: ' . $stmt->error]);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} 
// For deleting a question
else if ($action == 'delete') {
    $questionId = isset($_POST['questionId']) ? intval($_POST['questionId']) : 0;
    
    if (!$questionId) {
        echo json_encode(['success' => false, 'message' => 'Invalid question ID']);
        exit();
    }
    
    try {
        $stmt = $conn->prepare("DELETE FROM question_bank WHERE questionid = ?");
        $stmt->bind_param("i", $questionId);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Question deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete question: ' . $stmt->error]);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
} 
else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}



$conn->close();
?>
