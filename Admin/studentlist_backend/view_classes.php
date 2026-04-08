<?php

require_once '../../db_connect.php';
header('Content-Type: application/json');

$status = isset($_GET['status']) ? $_GET['status'] : 'active';
$sy = isset($_GET['sy']) ? $_GET['sy'] : '';

$where = [];
$params = [];
$types = '';

if ($status === 'archived') {
    $where[] = "cl.status = 'archived'";
} else {
    $where[] = "cl.status = 'active'";
}
if (!empty($sy)) {
    $where[] = 'cl.academicyear = ?';
    $params[] = $sy;
    $types .= 's';
}

$sql = "SELECT cl.classlistid, cl.classname, cl.classcode, cl.academicyear, cl.status, 
    c.course_name AS program, sp.specialization_name AS specialization,
    (SELECT COUNT(*) FROM student s WHERE s.classlistid = cl.classlistid) AS num_students
    FROM class_list cl
    LEFT JOIN user_course uc ON cl.usercourseid = uc.usercourseid
    LEFT JOIN course c ON uc.courseid = c.courseid
    LEFT JOIN specialization sp ON uc.specializationid = sp.specializationid";
$whereClause = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
$sql .= $whereClause . ' ORDER BY cl.academicyear DESC, cl.classname ASC';

$stmt = $conn->prepare($sql);
if ($params && $types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
$stmt->close();

echo json_encode($rows);
