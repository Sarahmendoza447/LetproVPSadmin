<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

require_once '../../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Set UTF-8 encoding
    $conn->set_charset('utf8mb4');
    
    // Fetch all active privacy policy sections ordered by section_number
    $query = "SELECT id, section_number, section_title, section_content, last_updated FROM privacy_policy WHERE is_active = 1 ORDER BY section_number ASC";
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception("Database query failed: " . $conn->error);
    }
    
    $sections = [];
    while ($row = $result->fetch_assoc()) {
        $sections[] = $row;
    }

    // Separate header from content sections
    $header = null;
    $content = [];

    foreach ($sections as $section) {
        if ($section['section_number'] == 0 || strtolower($section['section_title']) === 'header') {
            $header = $section;
        } else {
            $content[] = $section;
        }
    }

    echo json_encode([
        'success' => true,
        'header' => $header,
        'sections' => $content,
        'total_sections' => count($content),
        'last_updated' => $header ? $header['last_updated'] : null
    ]);

} catch (Exception $e) {
    error_log("Privacy Policy fetch error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to fetch privacy policy',
        'error' => $e->getMessage()
    ]);
}
?>
