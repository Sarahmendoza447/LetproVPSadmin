<?php

session_start();
header('Content-Type: application/json');
require_once '../db_connect.php';

$facultyid = isset($_GET['facultyid']) ? intval($_GET['facultyid']) : 0;
$isAdmin = isset($_SESSION['admin_id']);

if (!$conn) {
    echo json_encode(['usercourses' => []]);
    exit();
}

if ($isAdmin && !$facultyid) {
    // Admin: get all usercourses
    $sql = "SELECT uc.usercourseid, c.course_name, s.specialization_name, p.program_name
            FROM user_course uc
            JOIN course c ON uc.courseid = c.courseid
            JOIN specialization s ON uc.specializationid = s.specializationid
            JOIN program p ON s.programid = p.programid";
    $stmt = $conn->prepare($sql);
} else if ($facultyid) {
    // Faculty: get only their usercourses
    $sql = "SELECT uc.usercourseid, c.course_name, s.specialization_name, p.program_name
            FROM user_course uc
            JOIN course c ON uc.courseid = c.courseid
            JOIN specialization s ON uc.specializationid = s.specializationid
            JOIN program p ON s.programid = p.programid
            WHERE uc.facultyid = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $facultyid);
} else {
    echo json_encode(['usercourses' => []]);
    exit();
}

$stmt->execute();
$result = $stmt->get_result();
$usercourses = [];
while ($row = $result->fetch_assoc()) {
    $usercourses[] = [
        'usercourseid' => $row['usercourseid'],
        'course_name' => $row['course_name'],
        'specialization_name' => $row['specialization_name'],
        'program_name' => $row['program_name']
    ];
}
$stmt->close();
$conn->close();
echo json_encode(['usercourses' => $usercourses]);
?>
