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

try {
    // Get all announcements (admin can see all)
    $query = "SELECT a.announcementid, a.usercourseid, a.picture, a.fromid, a.content, 
                     a.date_posted, a.visibleto, a.status, a.title, a.updated_at,
                     c.courseid, c.course_name,
                     CASE 
                        WHEN a.visibleto = 'all' THEN 'All Classes'
                        ELSE CONCAT(
                            (SELECT COUNT(*) FROM class_list cl WHERE FIND_IN_SET(cl.classlistid, a.visibleto) > 0), 
                            ' Class', 
                            CASE WHEN (SELECT COUNT(*) FROM class_list cl WHERE FIND_IN_SET(cl.classlistid, a.visibleto) > 0) > 1 THEN 'es' ELSE '' END
                        )
                     END as audience_display
              FROM announcement a
              JOIN user_course uc ON a.usercourseid = uc.usercourseid
              JOIN course c ON uc.courseid = c.courseid
              ORDER BY a.updated_at DESC, a.announcementid DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $announcements = [];
    while ($row = $result->fetch_assoc()) {
        $pictureData = null;
        if ($row['picture']) {
            // Check if picture data is actually present
            $pictureSize = strlen($row['picture']);
            if ($pictureSize > 0) {
                $pictureBase64 = base64_encode($row['picture']);
                // Detect MIME type based on file content
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_buffer($finfo, $row['picture']);
                finfo_close($finfo);
                // Fallback to image/jpeg if detection fails
                if (!$mimeType || strpos($mimeType, 'image/') === false) {
                    $mimeType = 'image/jpeg';
                }
                $pictureData = 'data:' . $mimeType . ';base64,' . $pictureBase64;
            }
        }
        
        $announcements[] = [
            'id' => $row['announcementid'],
            'title' => $row['title'],
            'content' => $row['content'],
            'course' => $row['courseid'],
            'courseName' => $row['course_name'],
            'section' => $row['visibleto'],
            'sectionDisplay' => $row['audience_display'],
            'status' => ucfirst($row['status']),
            'publishAt' => $row['date_posted'] ? date('Y-m-d', strtotime($row['date_posted'])) : '—',
            'pinned' => false, // Default since column doesn't exist
            'visibility' => 'visible', // Default since column doesn't exist
            'picture' => $pictureData,
            'reach' => '—' // This would need to be calculated based on actual student data
        ];
    }
    
    $stmt->close();
    
    echo json_encode(['success' => true, 'announcements' => $announcements]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>