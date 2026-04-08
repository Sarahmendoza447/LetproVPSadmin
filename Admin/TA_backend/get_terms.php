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
    $query = "SELECT * FROM terms_and_agreements WHERE is_active = 1 ORDER BY section_number ASC";
    $result = $conn->query($query);
    
    $sections = [];
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $sections[] = [
                'id' => (int)$row['id'],
                'section_number' => (int)$row['section_number'],
                'section_title' => $row['section_title'],
                'section_content' => $row['section_content'],
                'last_updated' => $row['last_updated']
            ];
        }
    }
    
    echo json_encode(['success' => true, 'sections' => $sections]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching terms: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
