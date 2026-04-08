<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['admin_accountid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db_connect.php';

try {
    $result = [
        'success' => true,
        'labels' => [],
        'data' => []
    ];

    // Get students count by program
    $query = "SELECT 
                p.program_name,
                COUNT(DISTINCT s.studentid) as student_count
              FROM student s
              LEFT JOIN program p ON s.programid = p.programid
              WHERE s.classlistid IS NOT NULL
              GROUP BY p.programid, p.program_name
              ORDER BY p.programid";
    
    $queryResult = $conn->query($query);
    
    if ($queryResult) {
        while ($row = $queryResult->fetch_assoc()) {
            $result['labels'][] = $row['program_name'];
            $result['data'][] = (int)$row['student_count'];
        }
    }

    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching students by course: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
