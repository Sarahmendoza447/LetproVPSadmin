<?php
header('Content-Type: application/json');
include '../db_connect.php';

$data = [
    'programs' => [],
    'specializations' => []
];

// Get programs
$program_query = "SELECT programid, program_name FROM PROGRAM ORDER BY program_name";
$result = $conn->query($program_query);
while($row = $result->fetch_assoc()) {
    $data['programs'][] = $row;
}

// Get specializations, but exclude those for program ID 1
$spec_query = "SELECT specializationid, programid, specialization_name FROM SPECIALIZATION WHERE programid != 1 ORDER BY specialization_name";
$result = $conn->query($spec_query);
while($row = $result->fetch_assoc()) {
    $data['specializations'][] = $row;
}

echo json_encode($data);
$conn->close();
