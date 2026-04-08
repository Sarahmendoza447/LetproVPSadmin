<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    http_response_code(403);
    exit('Access denied');
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    http_response_code(400);
    exit('Announcement ID is required');
}

// Import database connection
require_once '../../db_connect.php';

$announcementId = intval($_GET['id']);

try {
    // Get the picture for the announcement (admin can access all)
    $stmt = $conn->prepare("
        SELECT a.picture 
        FROM announcement a
        WHERE a.announcementid = ? AND a.picture IS NOT NULL
    ");
    
    $stmt->bind_param("i", $announcementId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $pictureData = $row['picture'];
        
        // Set appropriate headers with no caching for immediate updates
        header('Content-Type: image/jpeg'); // Default to JPEG, could be improved to detect actual type
        header('Content-Length: ' . strlen($pictureData));
        header('Cache-Control: no-cache, no-store, must-revalidate'); // Prevent caching
        header('Pragma: no-cache'); // HTTP 1.0 compatibility
        header('Expires: 0'); // Proxies
        
        // Output the image data
        echo $pictureData;
    } else {
        // No picture found or access denied
        http_response_code(404);
        exit('Picture not found');
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    http_response_code(500);
    exit('Database error');
}

$conn->close();
?>