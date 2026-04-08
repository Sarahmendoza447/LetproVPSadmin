<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Check if request is POST and contains required data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['reviewerid']) || !isset($input['visibleto'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

$reviewerid = intval($input['reviewerid']);
$visibleto = trim($input['visibleto']);

// Validate visibleto value
$allowedValues = ['All', 'BSU', 'Others'];
if (!in_array($visibleto, $allowedValues)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid visibleto value']);
    exit();
}

// Connect to database
require_once '../../db_connect.php';

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

try {
    // First verify the reviewer exists and is an admin material (no facultyid)
    $checkStmt = $conn->prepare("SELECT reviewerid FROM reviewer WHERE reviewerid = ? AND (facultyid IS NULL OR facultyid = 0)");
    $checkStmt->bind_param("i", $reviewerid);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Admin material not found']);
        exit();
    }
    $checkStmt->close();
    
    // Update the visibleto field
    $updateStmt = $conn->prepare("UPDATE reviewer SET visibleto = ? WHERE reviewerid = ?");
    $updateStmt->bind_param("si", $visibleto, $reviewerid);
    
    if ($updateStmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Visible to updated successfully',
            'reviewerid' => $reviewerid,
            'visibleto' => $visibleto
        ]);
    } else {
        throw new Exception('Failed to update visible to field');
    }
    
    $updateStmt->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error updating visible to: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?>