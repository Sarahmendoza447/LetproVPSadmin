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
    $stats = [
        'success' => true,
        'total_accounts' => 0,
        'active_accounts' => 0,
        'inactive_accounts' => 0,
        'total_students' => 0,
        'total_faculty' => 0,
        'total_outsiders' => 0,
        'pending_outsiders' => 0,
        'enrolled_students' => 0,
        'unenrolled_students' => 0,
        'inactive_outsiders' => 0,
        'active_outsiders' => 0
    ];

    // Get total accounts
    $totalAccountsQuery = "SELECT COUNT(*) as count FROM account";
    $totalAccountsResult = $conn->query($totalAccountsQuery);
    if ($totalAccountsResult && $row = $totalAccountsResult->fetch_assoc()) {
        $stats['total_accounts'] = (int)$row['count'];
    }

    // Get active accounts
    $activeAccountsQuery = "SELECT COUNT(*) as count FROM account WHERE status = 'Active'";
    $activeAccountsResult = $conn->query($activeAccountsQuery);
    if ($activeAccountsResult && $row = $activeAccountsResult->fetch_assoc()) {
        $stats['active_accounts'] = (int)$row['count'];
    }

    // Get inactive accounts
    $inactiveAccountsQuery = "SELECT COUNT(*) as count FROM account WHERE status != 'Active'";
    $inactiveAccountsResult = $conn->query($inactiveAccountsQuery);
    if ($inactiveAccountsResult && $row = $inactiveAccountsResult->fetch_assoc()) {
        $stats['inactive_accounts'] = (int)$row['count'];
    }

    // Get total students (all students)
    $studentQuery = "SELECT COUNT(*) as count FROM student";
    $studentResult = $conn->query($studentQuery);
    if ($studentResult && $row = $studentResult->fetch_assoc()) {
        $stats['total_students'] = (int)$row['count'];
    }

    // Get total faculty (active only)
    $facultyQuery = "SELECT COUNT(*) as count FROM account WHERE role = 'Faculty' AND status = 'Active'";
    $facultyResult = $conn->query($facultyQuery);
    if ($facultyResult && $row = $facultyResult->fetch_assoc()) {
        $stats['total_faculty'] = (int)$row['count'];
    }

    // Get active outsiders (external reviewees)
    $activeOutsiderQuery = "SELECT COUNT(*) as count FROM account WHERE role = 'Outsider' AND status = 'Active'";
    $activeOutsiderResult = $conn->query($activeOutsiderQuery);
    if ($activeOutsiderResult && $row = $activeOutsiderResult->fetch_assoc()) {
        $stats['active_outsiders'] = (int)$row['count'];
    }

    // Get inactive outsiders (external reviewees, not Active and not Pending)
    $inactiveOutsiderQuery = "SELECT COUNT(*) as count FROM account WHERE role = 'Outsider' AND status != 'Active' AND status != 'Pending'";
    $inactiveOutsiderResult = $conn->query($inactiveOutsiderQuery);
    if ($inactiveOutsiderResult && $row = $inactiveOutsiderResult->fetch_assoc()) {
        $stats['inactive_outsiders'] = (int)$row['count'];
    }

    // Get pending outsiders (separate)
    $pendingOutsiderQuery = "SELECT COUNT(*) as count FROM account WHERE role = 'Outsider' AND status = 'Pending'";
    $pendingOutsiderResult = $conn->query($pendingOutsiderQuery);
    if ($pendingOutsiderResult && $row = $pendingOutsiderResult->fetch_assoc()) {
        $stats['pending_outsiders'] = (int)$row['count'];
    }

    // Calculate total outsiders (active + inactive only, exclude pending)
    $stats['total_outsiders'] = $stats['active_outsiders'] + $stats['inactive_outsiders'];

    // Get enrolled students (classlistid IS NOT NULL)
    $enrolledQuery = "SELECT COUNT(*) as count FROM student WHERE classlistid IS NOT NULL";
    $enrolledResult = $conn->query($enrolledQuery);
    if ($enrolledResult && $row = $enrolledResult->fetch_assoc()) {
        $stats['enrolled_students'] = (int)$row['count'];
    }

    // Get unenrolled students (classlistid IS NULL)
    $unenrolledQuery = "SELECT COUNT(*) as count FROM student WHERE classlistid IS NULL";
    $unenrolledResult = $conn->query($unenrolledQuery);
    if ($unenrolledResult && $row = $unenrolledResult->fetch_assoc()) {
        $stats['unenrolled_students'] = (int)$row['count'];
    }

    echo json_encode($stats);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching statistics: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
