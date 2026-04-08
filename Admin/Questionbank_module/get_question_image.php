<?php
require_once '../../db_connect.php';

// Get parameters
$questionId = $_GET['id'] ?? 0;
$imageType = $_GET['type'] ?? ''; // question2, a2, b2, c2, d2

if (!$questionId || !is_numeric($questionId) || !$imageType) {
    http_response_code(400);
    echo "Invalid parameters";
    exit;
}

// Validate image type
$allowedTypes = ['question2', 'a2', 'b2', 'c2', 'd2'];
if (!in_array($imageType, $allowedTypes)) {
    http_response_code(400);
    echo "Invalid image type";
    exit;
}

try {
    // Get the image BLOB data from question_bank table
    $stmt = $conn->prepare("SELECT $imageType FROM question_bank WHERE questionid = ?");
    $stmt->bind_param("i", $questionId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $imageData = $row[$imageType];
        
        if ($imageData && strlen($imageData) > 0) {
            // Try to detect content type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($imageData);
            
            // Set appropriate headers
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . strlen($imageData));
            header('Cache-Control: public, max-age=3600'); // Cache for 1 hour
            
            // Output the image data
            echo $imageData;
        } else {
            // No image found, return 404
            http_response_code(404);
            echo "No image found";
        }
    } else {
        // Question not found
        http_response_code(404);
        echo "Question not found";
    }
    
    $stmt->close();
} catch (Exception $e) {
    http_response_code(500);
    echo "Error retrieving image";
}

$conn->close();
?>