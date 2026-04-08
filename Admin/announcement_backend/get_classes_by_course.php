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

// Check if courseid is provided
if (!isset($_GET['courseid']) || empty($_GET['courseid'])) {
    echo json_encode(['success' => false, 'message' => 'Course ID is required']);
    exit();
}

$courseId = intval($_GET['courseid']);

try {
    // Get classes for all user courses with this courseid
    $classes = [];
    $stmt = $conn->prepare("SELECT cl.classlistid, cl.classname, cl.classcode, cl.academicyear 
                           FROM class_list cl
                           JOIN user_course uc ON cl.usercourseid = uc.usercourseid
                           WHERE uc.courseid = ? 
                           ORDER BY cl.classname, cl.classcode");
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $classes[] = [
            'classlistid' => $row['classlistid'],
            'classname' => $row['classname'],
            'classcode' => $row['classcode'],
            'academicyear' => $row['academicyear']
        ];
    }
    $stmt->close();
    
    echo json_encode(['success' => true, 'classes' => $classes]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>