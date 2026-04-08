<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../db_connect.php';

try {
    // Get gender distribution from student table
    $query = "SELECT 
                sex,
                COUNT(*) as count
              FROM student
              GROUP BY sex";
    
    $result = $conn->query($query);
    
    $labels = [];
    $data = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $gender = ucfirst($row['sex'] ?? 'Unknown');
            $labels[] = $gender;
            $data[] = (int)$row['count'];
        }
    }
    
    echo json_encode([
        'success' => true,
        'labels' => $labels,
        'data' => $data
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
