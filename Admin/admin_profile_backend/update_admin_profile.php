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
    $fname = trim($_POST['fname'] ?? '');
    $mi = trim($_POST['mi'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    
    // Validate inputs
    if (empty($fname) || empty($lname) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'First name, last name, and email are required']);
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update account email
        $stmt = $conn->prepare("UPDATE account SET email = ? WHERE accountid = ?");
        $stmt->bind_param("si", $email, $accountid);
        $stmt->execute();
        $stmt->close();
        
        // Update admin details
        $stmt = $conn->prepare("
            UPDATE admin 
            SET fname = ?, mi = ?, lname = ?
            WHERE accountid = ?
        ");
        $stmt->bind_param("sssi", $fname, $mi, $lname, $accountid);
        $stmt->execute();
        $stmt->close();
        
        // Update session email
        $_SESSION['admin_email'] = $email;
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Profile updated successfully!'
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating profile: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
