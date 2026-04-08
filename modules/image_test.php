<?php
session_start();

require_once '/xampp/htdocs\Thesis\db_connect.php';

if (!isset($_SESSION['faculty_id'])) {
    die('Please log in as faculty first');
}

$examId = isset($_GET['examid']) ? intval($_GET['examid']) : 1;
$facultyId = $_SESSION['faculty_id'];

echo "<!DOCTYPE html>
<html>
<head>
    <title>Image Test - Exam $examId</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-img { max-width: 300px; max-height: 200px; border: 1px solid #ccc; margin: 10px; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; border-radius: 4px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>";

echo "<h1>Image Test for Exam ID: $examId</h1>";

try {
    // Check if exam exists
    $stmt = $conn->prepare("SELECT examid FROM exam WHERE examid = ? AND facultyid = ?");
    $stmt->bind_param("ii", $examId, $facultyId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo "<p class='error'>Exam not found or not accessible</p>";
        exit();
    }
    
    echo "<p class='success'>✓ Exam found</p>";
    
    // Get questions with images
    $stmt = $conn->prepare("
        SELECT questionid, question, question2, a, a2, b, b2, c, c2, d, d2
        FROM question_bank 
        WHERE examid = ? 
        ORDER BY questionid ASC
        LIMIT 5
    ");
    
    $stmt->bind_param("i", $examId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $count = 0;
    while ($row = $result->fetch_assoc()) {
        $count++;
        echo "<div class='info'>";
        echo "<h3>Question $count (ID: {$row['questionid']})</h3>";
        echo "<p><strong>Text:</strong> " . htmlspecialchars(substr($row['question'], 0, 100)) . "</p>";
        
        // Test each image field
        $fields = [
            'question2' => 'Question Image',
            'a2' => 'Option A Image',
            'b2' => 'Option B Image', 
            'c2' => 'Option C Image',
            'd2' => 'Option D Image'
        ];
        
        foreach ($fields as $field => $label) {
            if (!empty($row[$field]) && strlen($row[$field]) > 100) {
                echo "<h4>$label:</h4>";
                echo "<p>Size: " . strlen($row[$field]) . " bytes</p>";
                
                // Try to convert to data URI
                try {
                    $imageData = $row[$field];
                    
                    // Detect image type
                    $header = substr($imageData, 0, 10);
                    $mimeType = 'image/jpeg'; // default
                    
                    if (strpos($header, "\xFF\xD8\xFF") === 0) {
                        $mimeType = 'image/jpeg';
                    } elseif (strpos($header, "\x89PNG") === 0) {
                        $mimeType = 'image/png';
                    } elseif (strpos($header, "GIF8") === 0) {
                        $mimeType = 'image/gif';
                    }
                    
                    $dataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                    echo "<p>Detected type: $mimeType</p>";
                    echo "<img src='$dataUri' class='test-img' alt='$label' onload=\"console.log('$label loaded')\" onerror=\"console.error('$label failed')\">";
                    echo "<p class='success'>✓ Image should display above</p>";
                } catch (Exception $e) {
                    echo "<p class='error'>Error processing image: " . $e->getMessage() . "</p>";
                }
            } else {
                echo "<p>No $label</p>";
            }
        }
        
        echo "</div><hr>";
    }
    
    if ($count === 0) {
        echo "<p>No questions found in this exam.</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>Database error: " . $e->getMessage() . "</p>";
}

echo "</body></html>";

if (isset($conn)) {
    $conn->close();
}
?>
