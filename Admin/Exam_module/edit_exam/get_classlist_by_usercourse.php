
<?php
// get_classlist_by_usercourse.php
session_start();

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once '../../../db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(["success" => false, "message" => "Not authorized", "classlist" => []]);
    exit;
}

$groupid = isset($_GET['groupid']) ? intval($_GET['groupid']) : 0;
$response = ["success" => false, "classlist" => [], "selected" => []];

// Get courseid and specializationid from parameters
$courseid = null;
if (isset($_GET['courseid']) && $_GET['courseid'] !== '' && $_GET['courseid'] !== 'null') {
    $courseid = intval($_GET['courseid']);
}

$specializationid = null;
if (isset($_GET['specializationid']) && $_GET['specializationid'] !== '' && $_GET['specializationid'] !== 'null') {
    $specializationid = intval($_GET['specializationid']);
}

// If courseid not provided, try to get from groupid
if (!$courseid && !$groupid) {
    $response['message'] = 'Missing courseid and groupid parameters';
    echo json_encode($response);
    exit;
}

// If courseid not provided, get it from groupid (backward compatibility)
if (!$courseid) {
    $usercourseid = null;
    $sql = "SELECT usercourseid FROM reviewer WHERE groupid = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $groupid);
    $stmt->execute();
    $stmt->bind_result($usercourseid);
    if (!$stmt->fetch() || !$usercourseid) {
        $usercourseid = $groupid;
    }
    $stmt->close();
    
    // Get courseid and specializationid from usercourseid
    $sql = "SELECT courseid, specializationid FROM user_course WHERE usercourseid = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $usercourseid);
    $stmt->execute();
    $stmt->bind_result($courseid, $specializationid);
    $stmt->fetch();
    $stmt->close();
}

// Fetch all classes for all user_course records with this courseid and specializationid
$classlist = [];
if ($specializationid && $specializationid > 0) {
    $sql = "SELECT DISTINCT cl.classlistid, cl.classname, cl.usercourseid 
            FROM class_list cl
            INNER JOIN user_course uc ON cl.usercourseid = uc.usercourseid
            WHERE uc.courseid = ? AND uc.specializationid = ?
            ORDER BY cl.classname";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $courseid, $specializationid);
} else {
    $sql = "SELECT DISTINCT cl.classlistid, cl.classname, cl.usercourseid 
            FROM class_list cl
            INNER JOIN user_course uc ON cl.usercourseid = uc.usercourseid
            WHERE uc.courseid = ?
            ORDER BY cl.classname";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $courseid);
}

if ($stmt->execute()) {
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $classlist[] = [
            'classid' => $row['classlistid'],
            'class_name' => $row['classname'],
            'usercourseid' => $row['usercourseid']
        ];
    }
    $stmt->close();
    $response['success'] = true;
} else {
    $response['message'] = 'Query execution failed: ' . $conn->error;
}

$response['classlist'] = $classlist;
$response['debug'] = [
    'courseid' => $courseid,
    'specializationid' => $specializationid,
    'count' => count($classlist)
];
echo json_encode($response);
