<?php
// get_pass_fail_data.php
// Returns pass/fail counts from the 'attempt' table based on 'percentage' column, limited to mock exams
header('Content-Type: application/json');
require_once '../db_connect.php';

try {
    // $conn is already created in db_connect.php
    if ($conn->connect_error) {
        throw new Exception('Database connection failed: ' . $conn->connect_error);
    }

    // Pass: percentage >= 75, Fail: percentage < 75, only for mock exams
    $sql = "SELECT 
                SUM(CASE WHEN a.percentage >= 75 THEN 1 ELSE 0 END) AS pass_count,
                SUM(CASE WHEN a.percentage < 75 THEN 1 ELSE 0 END) AS fail_count
            FROM attempt a
            INNER JOIN exam e ON a.exaamid = e.exaamid
            WHERE e.exam_type = 'mock'";
    $result = $conn->query($sql);
    if (!$result) {
        throw new Exception('Query failed: ' . $conn->error);
    }
    $row = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'pass' => (int)$row['pass_count'],
        'fail' => (int)$row['fail_count']
    ]);
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
