<?php
session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once '../../db_connect.php';

// Check if required parameters are provided
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$action = $_POST['action'] ?? '';
$announcementId = intval($_POST['announcementId'] ?? 0);

if ($action !== 'publish' || $announcementId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    // Start transaction
    $conn->begin_transaction();
    
    // Verify that the announcement exists and is a draft (admin can access all)
    $verifyStmt = $conn->prepare("
        SELECT a.announcementid, a.status
        FROM announcement a
        WHERE a.announcementid = ? AND a.status = 'draft'
    ");
    $verifyStmt->bind_param("i", $announcementId);
    $verifyStmt->execute();
    $verifyResult = $verifyStmt->get_result();
    
    if ($verifyResult->num_rows === 0) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Announcement not found or already published']);
        exit();
    }

    $announcement = $verifyResult->fetch_assoc();
    $verifyStmt->close();    // Update the announcement status to published and set the publish date
    $publishStmt = $conn->prepare("
        UPDATE announcement 
        SET status = 'published', date_posted = CURRENT_TIMESTAMP 
        WHERE announcementid = ?
    ");
    $publishStmt->bind_param("i", $announcementId);
    
    if ($publishStmt->execute()) {
        $publishStmt->close();
        $conn->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Announcement published successfully!',
            'announcementId' => $announcementId
        ]);
    } else {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Failed to publish announcement']);
    }
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

$conn->close();
?>