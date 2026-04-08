<?php
session_start();
header('Content-Type: application/json');

// Check admin authentication
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['admin_accountid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../../db_connect.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['id']) || !isset($input['section_content'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $id = (int)$input['id'];
    // Don't use real_escape_string with prepared statements, and preserve actual newlines
    $section_content = $input['section_content'];
    
    $query = "UPDATE terms_and_agreements 
              SET section_content = ?, last_updated = NOW() 
              WHERE id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param('si', $section_content, $id);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Section updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update section'
        ]);
    }
    
    $stmt->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error updating section: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
