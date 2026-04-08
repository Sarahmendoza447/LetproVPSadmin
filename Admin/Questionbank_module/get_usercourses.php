<?php
// Returns all usercourses (admin sees all)
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['usercourses' => []]);
    exit();
}

require_once '../../db_connect.php';

if (!$conn) {
    echo json_encode(['usercourses' => []]);
    exit();
}

// Query: get all user courses (no faculty filtering)
$sql = "SELECT uc.usercourseid, c.course_name, s.specialization_name, p.program_name
        FROM user_course uc
        JOIN course c ON uc.courseid = c.courseid
        LEFT JOIN specialization s ON uc.specializationid = s.specializationid
        LEFT JOIN program p ON s.programid = p.programid";
$stmt = $conn->prepare($sql);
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
