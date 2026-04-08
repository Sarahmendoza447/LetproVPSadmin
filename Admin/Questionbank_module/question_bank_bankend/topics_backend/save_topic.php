<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Import database connection - updated path to match project structure
require_once '../../../../db_connect.php';

// Check if form was submitted
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    // Get action type
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        // Add a new topic
        $topicName = trim($_POST['topicName'] ?? '');
        $topicDescription = trim($_POST['topicDescription'] ?? '');
        $userCourseId = !empty($_POST['userCourseId']) ? intval($_POST['userCourseId']) : null;
        
        // Validation
        if (empty($topicName)) {
            throw new Exception('Topic name is required');
        }
        
        // Check if topic with same name already exists
        $checkQuery = "SELECT topicid FROM topic WHERE LOWER(topic_name) = LOWER(?)";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("s", $topicName);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            throw new Exception('A topic with this name already exists');
        }
        $checkStmt->close();
        
        // Insert new topic
        $query = "INSERT INTO topic (topic_name, description, usercourseid) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssi", $topicName, $topicDescription, $userCourseId);
        
        if ($stmt->execute()) {
            $newTopicId = $stmt->insert_id;
            $stmt->close();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Topic added successfully',
                'topicId' => $newTopicId
            ]);
        } else {
            throw new Exception('Failed to add topic: ' . $stmt->error);
        }
    } elseif ($action === 'update') {
        // Update existing topic
        $topicId = intval($_POST['topicId'] ?? 0);
        $topicName = trim($_POST['topicName'] ?? '');
        $topicDescription = trim($_POST['topicDescription'] ?? '');
        $userCourseId = !empty($_POST['userCourseId']) ? intval($_POST['userCourseId']) : null;
        
        // Validation
        if ($topicId <= 0) {
            throw new Exception('Invalid topic ID');
        }
        
        if (empty($topicName)) {
            throw new Exception('Topic name is required');
        }
        
        // Check if topic with same name already exists (excluding current topic)
        $checkQuery = "SELECT topicid FROM topic WHERE LOWER(topic_name) = LOWER(?) AND topicid != ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("si", $topicName, $topicId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            throw new Exception('Another topic with this name already exists');
        }
        $checkStmt->close();
        
        // Update topic
        $query = "UPDATE topic SET topic_name = ?, description = ?, usercourseid = ? WHERE topicid = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssii", $topicName, $topicDescription, $userCourseId, $topicId);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Topic updated successfully'
            ]);
        } else {
            throw new Exception('Failed to update topic: ' . $stmt->error);
        }
    } elseif ($action === 'delete') {
        // Delete a topic
        $topicId = intval($_POST['topicId'] ?? 0);
        
        // Validation
        if ($topicId <= 0) {
            throw new Exception('Invalid topic ID');
        }
        
        // Check if topic is in use by any questions
        $checkQuery = "SELECT COUNT(*) as count FROM question_bank WHERE topicid = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("i", $topicId);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        $row = $checkResult->fetch_assoc();
        
        if ($row['count'] > 0) {
            throw new Exception('This topic is in use by ' . $row['count'] . ' questions and cannot be deleted');
        }
        $checkStmt->close();
        
        // Delete topic
        $query = "DELETE FROM topic WHERE topicid = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $topicId);
        
        if ($stmt->execute()) {
            $stmt->close();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Topic deleted successfully'
            ]);
        } else {
            throw new Exception('Failed to delete topic: ' . $stmt->error);
        }
    } else {
        throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
