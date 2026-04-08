<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../db_connect.php';

try {
    $password = $_POST['password'] ?? '';
    
    if (empty($password)) {
        throw new Exception('Password is required');
    }
    
    // Get admin account hash from account table
    $accountid = $_SESSION['admin_accountid'];
    $stmt = $conn->prepare("SELECT hash FROM account WHERE accountid = ? LIMIT 1");
    $stmt->bind_param("i", $accountid);
    $stmt->execute();
    $stmt->bind_result($hash);
    if ($stmt->fetch()) {
        if (password_verify($password, $hash)) {
            echo json_encode(['success' => true, 'message' => 'Password verified']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid password']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Admin account not found']);
    }
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
