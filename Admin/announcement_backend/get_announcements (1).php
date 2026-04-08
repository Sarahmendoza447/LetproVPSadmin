<?php
session_start();
header('Content-Type: application/json');

// Check if faculty is logged in
if (!isset($_SESSION['faculty_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once '../../db_connect.php';

$facultyId = $_SESSION['faculty_id'];

try {
    // Get announcements for this faculty
    $query = "SELECT a.announcementid, a.usercourseid, a.picture, a.fromid, a.content, 
                     a.date_posted, a.visibleto, a.status, a.title, a.updated_at,
                     c.course_name, s.specialization_name,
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
              LEFT JOIN specialization s ON uc.specializationid = s.specializationid
              WHERE uc.facultyid = ?
              ORDER BY a.date_posted DESC, a.announcementid DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $facultyId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $announcements = [];
    while ($row = $result->fetch_assoc()) {
        $announcements[] = [
            'id' => $row['announcementid'],
            'title' => $row['title'],
            'content' => $row['content'],
            'course' => $row['usercourseid'],
            'courseName' => $row['course_name'] . (!empty($row['specialization_name']) && strtolower($row['specialization_name']) !== 'none' ? ' - ' . $row['specialization_name'] : ''),
            'section' => $row['visibleto'],
            'sectionDisplay' => $row['audience_display'],
            'status' => ucfirst($row['status']),
            'publishAt' => $row['date_posted'] ? date('Y-m-d', strtotime($row['date_posted'])) : '—',
            'pinned' => false, // Default since column doesn't exist
            'visibility' => 'visible', // Default since column doesn't exist
            'picture' => $row['picture'] ? 'get_announcement_picture.php?id=' . $row['announcementid'] . '&t=' . strtotime($row['updated_at']) : null,
            'reach' => '—' // This would need to be calculated based on actual student data
        ];
    }
    
    $stmt->close();
    
    echo json_encode(['success' => true, 'announcements' => $announcements]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>