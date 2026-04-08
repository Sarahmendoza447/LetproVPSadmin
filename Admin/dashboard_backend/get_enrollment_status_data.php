<?php
// get_enrollment_status_data.php
// Returns enrolled and not enrolled student counts based on classlistid in student table
header('Content-Type: application/json');
require_once '../../db_connect.php';

try {
    // $conn is already created in db_connect.php
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // Enrolled: classlistid IS NOT NULL, Unenrolled: classlistid IS NULL
    $sql = "SELECT 
                COUNT(*) AS total_count,
                COUNT(classlistid) AS enrolled_count,
                COUNT(*) - COUNT(classlistid) AS not_enrolled_count
            FROM student";
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'enrolled' => (int)$row['enrolled_count'],
        'not_enrolled' => (int)$row['not_enrolled_count']
    ]);
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
