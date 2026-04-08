<?php

require_once '../../db_connect.php';
header('Content-Type: application/json');


$uType = '';
if (isset($_GET['user_type'])) {
	$uType = strtolower(trim((string)$_GET['user_type']));
	if ($uType === 'others') $uType = 'outsider';
}


function get_filter_options($conn) {
    $programs = [];
    $specializations = [];
    $classes = [];
    $academic_years = [];
    // Programs
    $res = $conn->query("SELECT DISTINCT program_name FROM program WHERE program_name IS NOT NULL AND program_name != '' ORDER BY program_name");
    while ($row = $res->fetch_assoc()) $programs[] = $row['program_name'];
    // Specializations
    $res = $conn->query("SELECT DISTINCT specialization_name FROM specialization WHERE specialization_name IS NOT NULL AND specialization_name != '' ORDER BY specialization_name");
    while ($row = $res->fetch_assoc()) $specializations[] = $row['specialization_name'];
    // Classes (from both student and outsider tables)
    $res = $conn->query("SELECT DISTINCT cl.classname FROM class_list cl WHERE cl.classname IS NOT NULL AND cl.classname != '' ORDER BY cl.classname");
    while ($row = $res->fetch_assoc()) $classes[] = $row['classname'];
    // Academic Years (from class_list)
    $res = $conn->query("SELECT DISTINCT academicyear FROM class_list WHERE academicyear IS NOT NULL AND academicyear != '' ORDER BY academicyear DESC");
    while ($row = $res->fetch_assoc()) $academic_years[] = $row['academicyear'];
    return [ 'programs' => $programs, 'specializations' => $specializations, 'classes' => $classes, 'academic_years' => $academic_years ];
}

if (isset($_GET['action']) && $_GET['action'] === 'filter_options') {
    echo json_encode(get_filter_options($conn));
    exit;
}

$all = [];
// --- Student Query ---
$where = [];
$params = [];
$types = '';
if (!empty($_GET['program'])) {
    $where[] = 'p.program_name = ?';
    $params[] = $_GET['program'];
    $types .= 's';
}
if (!empty($_GET['specialization'])) {
    $where[] = 'sp.specialization_name = ?';
    $params[] = $_GET['specialization'];
    $types .= 's';
}
if (!empty($_GET['class'])) {
    $where[] = 'cl.classname = ?';
    $params[] = $_GET['class'];
    $types .= 's';
}
if (!empty($_GET['ay'])) {
    $where[] = 'cl.academicyear = ?';
    $params[] = $_GET['ay'];
    $types .= 's';
}
if (!empty($_GET['sex'])) {
    $where[] = 's.sex = ?';
    $params[] = $_GET['sex'];
    $types .= 's';
}
if ($uType === 'outsider') {
    $where[] = '0'; // No students if outsider selected
}
$sql_students = "SELECT s.studentid AS id, s.accountid, s.classlistid, s.specializationid, s.courseid, s.lname, s.fname, s.mi, s.sex, s.organization, s.`sr-code`,
    c.course_name, sp.specialization_name, p.program_name, cl.classname, 'student' as type
    FROM student s
    LEFT JOIN course c ON s.courseid = c.courseid
    LEFT JOIN specialization sp ON s.specializationid = sp.specializationid
    LEFT JOIN program p ON sp.programid = p.programid
    LEFT JOIN class_list cl ON s.classlistid = cl.classlistid";
$whereClause = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
$stmt = $conn->prepare($sql_students . $whereClause);
if ($params && $types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    if (!isset($row['classname']) || $row['classname'] === null || trim($row['classname']) === '') {
        $row['classname'] = 'Not Enrolled';
    }
    $all[] = $row;
}
$stmt->close();

// --- Outsider Query ---
$where = [];
$params = [];
$types = '';
if (!empty($_GET['program'])) {
    $where[] = 'p.program_name = ?';
    $params[] = $_GET['program'];
    $types .= 's';
}
if (!empty($_GET['specialization'])) {
    $where[] = 'sp.specialization_name = ?';
    $params[] = $_GET['specialization'];
    $types .= 's';
}
if (!empty($_GET['class'])) {
    $where[] = 'o.organization = ?';
    $params[] = $_GET['class'];
    $types .= 's';
}

if (!empty($_GET['sex'])) {
    $where[] = 'o.sex = ?';
    $params[] = $_GET['sex'];
    $types .= 's';
}
if ($uType === 'student') {
    $where[] = '0'; // No outsiders if student selected
}
$where[] = "a.status = 'Active'";
$sql_outsiders = "SELECT o.outsiderid AS id, o.accountid, o.programid, o.specializationid, o.lname, o.fname, o.mi, o.sex, o.organization, o.schoolid,
    p.program_name, sp.specialization_name, '' as course_name, NULL as class_name, 'outsider' as type
    FROM outsider o
    LEFT JOIN program p ON o.programid = p.programid
    LEFT JOIN specialization sp ON o.specializationid = sp.specializationid
    INNER JOIN account a ON o.accountid = a.accountid";
$whereClause = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
$stmt2 = $conn->prepare($sql_outsiders . $whereClause);
if ($params && $types) $stmt2->bind_param($types, ...$params);
$stmt2->execute();
$res2 = $stmt2->get_result();
while ($row = $res2->fetch_assoc()) {
    $row['sr-code'] = $row['schoolid'] ?? '';
    $row['course_name'] = '';
    $all[] = $row;
}
$stmt2->close();

usort($all, function($a, $b) {
    $cmp = strcmp($a['lname'], $b['lname']);
    if ($cmp === 0) {
        return strcmp($a['fname'], $b['fname']);
    }
    return $cmp;
});

echo json_encode($all);
