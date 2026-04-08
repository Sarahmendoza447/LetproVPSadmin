<?php
session_start();
// Set proper headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Turn off all output buffering
ob_clean();

// Function to process BLOB to data URI (must be outside the loop)
function processBlobToDataUri($blobData, $fieldName) {
    if (empty($blobData) || $blobData === "\0") {
        return null;
    }
    // If the data is a stream/resource (MySQLi BLOB), read it
    if (is_resource($blobData)) {
        $blobData = stream_get_contents($blobData);
        error_log("$fieldName: Read BLOB from resource stream");
    }
    // If the data is a hex string (common with some MySQL configs), convert to binary
    if (is_string($blobData) && ctype_xdigit($blobData) && strlen($blobData) % 2 === 0) {
        $blobData = hex2bin($blobData);
        error_log("$fieldName: Converted hex string to binary");
    }
    try {
        // Try to detect image type using getimagesizefromstring
        $imageInfo = @getimagesizefromstring($blobData);
        if ($imageInfo && isset($imageInfo['mime'])) {
            $mimeType = $imageInfo['mime'];
            error_log("$fieldName: Detected MIME type via getimagesizefromstring: $mimeType");
        } else {
            // Fallback: manual header detection
            $header = substr($blobData, 0, 10);
            if (strpos($header, "\xFF\xD8\xFF") === 0) {
                $mimeType = 'image/jpeg';
            } elseif (strpos($header, "\x89PNG") === 0) {
                $mimeType = 'image/png';
            } elseif (strpos($header, "GIF8") === 0) {
                $mimeType = 'image/gif';
            } elseif (strpos($header, "RIFF") === 0 && strpos(substr($blobData, 8, 4), "WEBP") !== false) {
                $mimeType = 'image/webp';
            } else {
                // Default to JPEG for undetected types
                $mimeType = 'image/jpeg';
                error_log("$fieldName: Could not detect image type, defaulting to JPEG");
            }
            error_log("$fieldName: Detected MIME type via header: $mimeType");
        }
        $base64Data = base64_encode($blobData);
        $dataUri = 'data:' . $mimeType . ';base64,' . $base64Data;
        error_log("$fieldName: Successfully converted to data URI (length: " . strlen($dataUri) . ")");
        // Only return if valid base64 and mime
        if (strpos($dataUri, 'base64,') !== false && strlen($base64Data) > 20) {
            return $dataUri;
        } else {
            error_log("$fieldName: Data URI not valid or too short");
            return null;
        }
    } catch (Exception $e) {
        error_log("$fieldName: Error processing BLOB: " . $e->getMessage());
        // Last resort: try as JPEG
        try {
            $base64Data = base64_encode($blobData);
            $dataUri = 'data:image/jpeg;base64,' . $base64Data;
            error_log("$fieldName: Fallback JPEG conversion successful");
            if (strlen($base64Data) > 20) {
                return $dataUri;
            } else {
                return null;
            }
        } catch (Exception $e2) {
            error_log("$fieldName: Fallback conversion also failed: " . $e2->getMessage());
            return null;
        }
    }
}

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../../db_connect.php';

if (!isset($_GET['examid'])) {
    echo json_encode(['success' => false, 'message' => 'Exam ID is required']);
    exit();
}

$examId = intval($_GET['examid']);
$adminId = $_SESSION['admin_id'];

try {
    // Admin can view all exams - just verify exam exists
    $stmtVerify = $conn->prepare("SELECT examid FROM thesis.exam WHERE examid = ?");
    $stmtVerify->bind_param("i", $examId);
    $stmtVerify->execute();
    $verifyResult = $stmtVerify->get_result();
    
    if ($verifyResult->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Exam not found']);
        exit();
    }
    $stmtVerify->close();
    
    // Fetch questions from question_bank with correct column names
    $stmt = $conn->prepare("
        SELECT 
            questionid,
            examid,
            topicid,
            question,
            question2,
            a,
            a2,
            b,
            b2,
            c,
            c2,
            d,
            d2,
            correct_ans
        FROM question_bank 
        WHERE examid = ? 
        ORDER BY questionid ASC
    ");
    
    $stmt->bind_param("i", $examId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $questions = [];
    while ($row = $result->fetch_assoc()) {
        // Debug: Log what we got from database
        error_log("Question ID: " . ($row['questionid'] ?? 'null'));
        error_log("Question2 data length: " . (isset($row['question2']) ? strlen($row['question2']) : 'null'));
        error_log("A2 data length: " . (isset($row['a2']) ? strlen($row['a2']) : 'null'));
        error_log("B2 data length: " . (isset($row['b2']) ? strlen($row['b2']) : 'null'));
        error_log("C2 data length: " . (isset($row['c2']) ? strlen($row['c2']) : 'null'));
        error_log("D2 data length: " . (isset($row['d2']) ? strlen($row['d2']) : 'null'));

        // Convert blob data to base64 for images if they exist
        $question2_data = processBlobToDataUri($row['question2'], 'question2');
        $a2_data = processBlobToDataUri($row['a2'], 'a2');
        $b2_data = processBlobToDataUri($row['b2'], 'b2');
        $c2_data = processBlobToDataUri($row['c2'], 'c2');
        $d2_data = processBlobToDataUri($row['d2'], 'd2');

        $questions[] = [
            'questionid' => $row['questionid'] ?? 0,
            'examid' => $row['examid'] ?? 0,
            'topicid' => $row['topicid'] ?? 0,
            'question_text' => htmlspecialchars($row['question'] ?? ''),
            'question_image' => $question2_data,
            'question_type' => 'multiple_choice',
            'option_a' => htmlspecialchars($row['a'] ?? ''),
            'option_a_image' => $a2_data,
            'option_b' => htmlspecialchars($row['b'] ?? ''),
            'option_b_image' => $b2_data,
            'option_c' => htmlspecialchars($row['c'] ?? ''),
            'option_c_image' => $c2_data,
            'option_d' => htmlspecialchars($row['d'] ?? ''),
            'option_d_image' => $d2_data,
            'correct_answer' => strtoupper($row['correct_ans'] ?? ''),
            'points' => 1,
            'difficulty_level' => ''
        ];

        // Debug: Log what we're sending to frontend
        error_log("Final question data - question_image: " . ($question2_data ? "present (" . strlen($question2_data) . " chars)" : "null"));
        error_log("Final question data - option_a_image: " . ($a2_data ? "present (" . strlen($a2_data) . " chars)" : "null"));
    }
    
    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'total_questions' => count($questions)
    ]);
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database error occurred',
        'debug' => $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>
