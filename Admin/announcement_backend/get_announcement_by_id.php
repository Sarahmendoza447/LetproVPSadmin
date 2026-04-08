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

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Announcement ID is required']);
    exit();
}

$announcementId = intval($_GET['id']);

try {
    // Get the specific announcement (admin can access all)
    $stmt = $conn->prepare("
        SELECT a.announcementid as id, a.title, a.content, a.visibleto as section, 
               a.status, a.created_at, a.updated_at, a.picture,
               uc.usercourseid as course, c.courseid, c.course_name
        FROM announcement a
        JOIN user_course uc ON a.usercourseid = uc.usercourseid
        JOIN course c ON uc.courseid = c.courseid
        WHERE a.announcementid = ?
    ");
    
    $stmt->bind_param("i", $announcementId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $announcement = $result->fetch_assoc();
        
        // Convert picture BLOB to base64 data URL for preview
        if ($announcement['picture']) {
            $pictureSize = strlen($announcement['picture']);
            // Verify picture data exists
            if ($pictureSize > 0) {
                $pictureBase64 = base64_encode($announcement['picture']);
                // Detect MIME type based on file content
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_buffer($finfo, $announcement['picture']);
                finfo_close($finfo);
                // Fallback to image/jpeg if detection fails
                if (!$mimeType || strpos($mimeType, 'image/') === false) {
                    $mimeType = 'image/jpeg';
                }
                $announcement['picture'] = 'data:' . $mimeType . ';base64,' . $pictureBase64;
            } else {
                $announcement['picture'] = null;
            }
        }
        
        // Format the dates
        $announcement['createdAt'] = date('M j, Y g:i A', strtotime($announcement['created_at']));
        $announcement['publishAt'] = $announcement['status'] === 'Published' ? 
            date('M j, Y g:i A', strtotime($announcement['updated_at'])) : null;
        
        echo json_encode([
            'success' => true,
            'announcement' => $announcement
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Announcement not found or access denied'
        ]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>