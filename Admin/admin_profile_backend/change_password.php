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
    $currentPassword = $_POST['currentPassword'] ?? '';
    $newPassword = $_POST['newPassword'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    
    // Validate inputs
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        echo json_encode(['success' => false, 'message' => 'All password fields are required']);
        exit();
    }
    
    // Validate new password
    if ($newPassword !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        exit();
    }
    
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
        exit();
    }
    
    // Get current password hash
    $stmt = $conn->prepare("SELECT hash FROM account WHERE accountid = ?");
    $stmt->bind_param("i", $accountid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Admin account not found']);
        exit();
    }
    $row = $result->fetch_assoc();
    $stmt->close();

    // Verify current password using hash column
    $storedHash = $row['hash'];
    $passwordVerified = password_verify($currentPassword, $storedHash);
    if (!$passwordVerified) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        exit();
    }
    
    // SECURITY NOTE: Hash the new password before storage
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update only the hash column in database
    $stmt = $conn->prepare("UPDATE account SET hash = ? WHERE accountid = ?");
    $stmt->bind_param("si", $hashedPassword, $accountid);
    $stmt->execute();
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Password changed successfully!'
    ]);
    // If this is an AJAX request, let frontend handle redirect after success
    // If not, you can redirect after a short delay or via frontend
    session_unset();
    session_destroy();
    // Remove header redirect here to avoid interfering with AJAX response
    // header('Location: ../../index.php');
    // exit();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error changing password: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
