<?php
session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Import database connection
require_once '../../db_connect.php';

try {
    // Get the announcement ID
    if (!isset($_POST['announcementId']) || empty($_POST['announcementId'])) {
        throw new Exception('Announcement ID is required');
    }
    
    $announcementId = intval($_POST['announcementId']);
    
    // Check if this is an archive action
    if (isset($_POST['action']) && $_POST['action'] === 'archive') {
        // Update only the status to archived
        $stmt = $conn->prepare("UPDATE announcement SET status = 'Archived', updated_at = NOW() WHERE announcementid = ?");
        $stmt->bind_param("i", $announcementId);
        
        if ($stmt->execute()) {
            $affectedRows = $stmt->affected_rows;
            
            if ($affectedRows === 0) {
                throw new Exception('No announcement found with the provided ID');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Announcement archived successfully'
            ]);
        } else {
            throw new Exception('Failed to archive announcement: ' . $stmt->error);
        }
        
        $stmt->close();
        $conn->close();
        exit();
    }
    
    // Check if this is a republish action
    if (isset($_POST['action']) && $_POST['action'] === 'republish') {
        // Update only the status to published
        $stmt = $conn->prepare("UPDATE announcement SET status = 'Published', updated_at = NOW() WHERE announcementid = ?");
        $stmt->bind_param("i", $announcementId);
        
        if ($stmt->execute()) {
            $affectedRows = $stmt->affected_rows;
            
            if ($affectedRows === 0) {
                throw new Exception('No announcement found with the provided ID');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Announcement published successfully'
            ]);
        } else {
            throw new Exception('Failed to publish announcement: ' . $stmt->error);
        }
        
        $stmt->close();
        $conn->close();
        exit();
    }
    
    // Check if this is a delete action
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        // Delete the announcement
        $stmt = $conn->prepare("DELETE FROM announcement WHERE announcementid = ?");
        $stmt->bind_param("i", $announcementId);
        
        if ($stmt->execute()) {
            $affectedRows = $stmt->affected_rows;
            
            if ($affectedRows === 0) {
                throw new Exception('No announcement found with the provided ID');
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Announcement deleted successfully'
            ]);
        } else {
            throw new Exception('Failed to delete announcement: ' . $stmt->error);
        }
        
        $stmt->close();
        $conn->close();
        exit();
    }
    
    // Regular update functionality
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $classes = json_decode($_POST['classes'] ?? '[]', true) ?: [];
    
    // Prepare the visibleto value
    $visibleToValue = in_array('all', $classes) ? 'all' : implode(',', array_filter($classes, 'is_numeric'));
    
    // Handle file upload if present
    $updatePicture = false;
    $pictureData = null;
    
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $fileExtension = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        
        if (in_array($fileExtension, $allowedExtensions)) {
            $pictureData = file_get_contents($_FILES['picture']['tmp_name']);
            $updatePicture = true;
        }
    }
    
    // Update the announcement
    if ($updatePicture) {
        // Update with new picture
        $pictureSQL = "0x" . bin2hex($pictureData);
        $query = "UPDATE announcement SET title = '" . $conn->real_escape_string($title) . "', 
                  content = '" . $conn->real_escape_string($content) . "', 
                  visibleto = '" . $conn->real_escape_string($visibleToValue) . "', 
                  picture = $pictureSQL, 
                  updated_at = NOW() 
                  WHERE announcementid = $announcementId";
    } else {
        // Update without changing picture
        $query = "UPDATE announcement SET title = '" . $conn->real_escape_string($title) . "', 
                  content = '" . $conn->real_escape_string($content) . "', 
                  visibleto = '" . $conn->real_escape_string($visibleToValue) . "', 
                  updated_at = NOW() 
                  WHERE announcementid = $announcementId";
    }
    
    if ($conn->query($query)) {
        $affectedRows = $conn->affected_rows;
        
        if ($affectedRows === 0) {
            throw new Exception('No announcement found with the provided ID or no changes were made');
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Announcement updated successfully'
        ]);
    } else {
        throw new Exception('Failed to update announcement: ' . $conn->error);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>