<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['admin_accountid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db_connect.php';

try {
    $month = $_GET['month'] ?? '';
    $year = $_GET['year'] ?? '';
    
    $dateCondition = '';
    if (!empty($month) && !empty($year)) {
        $dateCondition = "AND MONTH(a.created_at) = '$month' AND YEAR(a.created_at) = '$year'";
    } elseif (!empty($month)) {
        $dateCondition = "AND MONTH(a.created_at) = '$month'";
    } elseif (!empty($year)) {
        $dateCondition = "AND YEAR(a.created_at) = '$year'";
    }
    
    $result = [
        'success' => true,
        'total_accounts' => 0,
        'active_accounts' => 0,
        'inactive_accounts' => 0,
        'total_students' => 0,
        'total_faculty' => 0,
        'total_outsiders' => 0,
        'pending_outsiders' => 0,
        'gender_distribution' => ['labels' => [], 'data' => []],
        'students_by_program' => ['labels' => [], 'data' => []]
    ];
    
    // Total accounts
    $query = "SELECT COUNT(*) as count FROM account a WHERE 1=1 $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['total_accounts'] = (int)$row['count'];
    }
    
    // Active accounts
    $query = "SELECT COUNT(*) as count FROM account a WHERE status = 'Active' $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['active_accounts'] = (int)$row['count'];
    }
    
    // Inactive accounts
    $query = "SELECT COUNT(*) as count FROM account a WHERE status != 'Active' $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['inactive_accounts'] = (int)$row['count'];
    }
    
    // Total students (active with classlistid)
    $query = "SELECT COUNT(DISTINCT s.studentid) as count 
              FROM student s 
              JOIN account a ON s.accountid = a.accountid 
              WHERE a.status = 'Active' AND s.classlistid IS NOT NULL $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['total_students'] = (int)$row['count'];
    }
    
    // Total faculty
    $query = "SELECT COUNT(*) as count FROM account a WHERE role = 'Faculty' AND status = 'Active' $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['total_faculty'] = (int)$row['count'];
    }
    
    // Active outsiders
    $query = "SELECT COUNT(*) as count FROM account a WHERE role = 'Outsider' AND status = 'Active' $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['total_outsiders'] = (int)$row['count'];
    }
    
    // Pending outsiders
    $query = "SELECT COUNT(*) as count FROM account a WHERE role = 'Outsider' AND status = 'Pending' $dateCondition";
    $queryResult = $conn->query($query);
    if ($queryResult && $row = $queryResult->fetch_assoc()) {
        $result['pending_outsiders'] = (int)$row['count'];
    }
    
    // Gender distribution
    $query = "SELECT s.sex, COUNT(*) as count
              FROM student s
              JOIN account a ON s.accountid = a.accountid
              WHERE 1=1 $dateCondition
              GROUP BY s.sex";
    $queryResult = $conn->query($query);
    if ($queryResult) {
        while ($row = $queryResult->fetch_assoc()) {
            $result['gender_distribution']['labels'][] = ucfirst($row['sex'] ?? 'Unknown');
            $result['gender_distribution']['data'][] = (int)$row['count'];
        }
    }
    
    // Students by program
    $query = "SELECT p.program_name, COUNT(DISTINCT s.studentid) as student_count
              FROM student s
              JOIN account a ON s.accountid = a.accountid
              LEFT JOIN program p ON s.programid = p.programid
              WHERE s.classlistid IS NOT NULL $dateCondition
              GROUP BY p.programid, p.program_name
              ORDER BY p.programid";
    $queryResult = $conn->query($query);
    if ($queryResult) {
        while ($row = $queryResult->fetch_assoc()) {
            $result['students_by_program']['labels'][] = $row['program_name'];
            $result['students_by_program']['data'][] = (int)$row['student_count'];
        }
    }
    
    echo json_encode($result);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
