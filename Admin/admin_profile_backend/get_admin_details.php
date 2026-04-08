<?php
session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once '../../db_connect.php';

try {
    $accountid = intval($_SESSION['admin_accountid']);
    
    // Get admin details from both account and admin tables
    $stmt = $conn->prepare("
        SELECT 
            a.accountid, 
            a.email, 
            ad.adminid,
            ad.fname,
            ad.mi,
            ad.lname
        FROM account a
        LEFT JOIN admin ad ON a.accountid = ad.accountid
        WHERE a.accountid = ?
    ");
    
    $stmt->bind_param("i", $accountid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        $fullName = trim(
            ($admin['fname'] ?? '') . ' ' . 
            ($admin['mi'] ? $admin['mi'] . '. ' : '') . 
            ($admin['lname'] ?? '')
        );
        
        echo json_encode([
            'success' => true,
            'admin' => [
                'accountid' => $admin['accountid'],
                'email' => $admin['email'],
                'fname' => $admin['fname'] ?? '',
                'mi' => $admin['mi'] ?? '',
                'lname' => $admin['lname'] ?? '',
                'fullName' => $fullName,
                'adminid' => $admin['adminid'] ?? null
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Admin not found'
        ]);
    }
    
    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
