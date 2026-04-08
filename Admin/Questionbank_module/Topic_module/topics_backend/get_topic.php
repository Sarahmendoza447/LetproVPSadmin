<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Import database connection - updated path to match project structure
require_once '../../../../db_connect.php';

if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Topic ID not provided']);
    exit();
}

try {
    $topicId = intval($_GET['id']);
    
    if ($topicId <= 0) {
        throw new Exception('Invalid topic ID');
    }
    
    // Get topic details
    $query = "SELECT * FROM topic WHERE topicid = ? LIMIT 1";
    $stmt = $conn->prepare($query);
    
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }
    
    $stmt->bind_param("i", $topicId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $topic = $result->fetch_assoc()) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'topic' => $topic
        ]);
    } else {
        throw new Exception('Topic not found');
    }
    
    $stmt->close();
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
