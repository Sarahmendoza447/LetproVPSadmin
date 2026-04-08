
<?php
// get_classlist_by_usercourse.php

header('Content-Type: application/json');
require_once '../../db_connect.php';

$groupid = isset($_GET['groupid']) ? intval($_GET['groupid']) : 0;
$response = ["success" => false, "classlist" => [], "selected" => []];


if (!$groupid) {
    echo json_encode($response);
    exit;
}

// Try to get usercourseid from reviewer using groupid
$usercourseid = null;
$sql = "SELECT usercourseid FROM reviewer WHERE groupid = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $groupid);
$stmt->execute();
$stmt->bind_result($usercourseid);
if (!$stmt->fetch() || !$usercourseid) {
    // If not found, treat groupid as usercourseid (for new uploads)
    $usercourseid = $groupid;
}
$stmt->close();

// Fetch all classes from class_list with this usercourseid
$classlist = [];
$sql = "SELECT classlistid, classname, usercourseid FROM class_list WHERE usercourseid = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $usercourseid);
$stmt->execute();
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
$response['classlist'] = $classlist;
echo json_encode($response);
