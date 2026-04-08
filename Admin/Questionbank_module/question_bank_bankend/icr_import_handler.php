<?php
session_start();
set_time_limit(0); // Allow unlimited execution time for long ICR processing

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../process_login.php');
    exit();
}

header('Content-Type: application/json');

// Check file upload
if (!isset($_FILES['icrPdfFile']) || $_FILES['icrPdfFile']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error.']);
    exit();
}

$file = $_FILES['icrPdfFile'];
$allowedTypes = [
    'application/pdf',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/octet-stream' // Some servers may report .docx as octet-stream
];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($file['type'], $allowedTypes) && !in_array($ext, ['pdf', 'docx'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only PDF and DOCX are allowed.']);
    exit();
}

// Save uploaded file to a temp directory
$uploadDir = __DIR__ . '/uploads_icr/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}
$filename = uniqid('icr_') . '.' . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file.']);
    exit();
}

// --- ICR LOGIC: Call Node.js Azure Form Recognizer script ---
// Make sure you have a Node.js script (e.g., azure_icr_extract.js) that accepts a file path and outputs JSON

$nodeScript = __DIR__ . '/azure_icr_extract.js'; // Place your Node.js script here
$escapedPath = escapeshellarg($targetPath);
// Capture both stdout and stderr
$command = "node " . escapeshellarg($nodeScript) . " $escapedPath 2>&1";

// Run the Node.js script and capture output
$output = shell_exec($command);

// Default fallback
$extractedText = "";
$allLines = [];
$icrError = null;
$debugOutput = $output;

if ($output) {
    $json = json_decode($output, true);

    // Debug: If JSON decode fails, show raw output for troubleshooting
    if ($json === null) {
        $icrError = "Node.js output is not valid JSON. Raw output: " . $output;
    } elseif (isset($json['all_lines']) && is_array($json['all_lines']) && count($json['all_lines']) > 0) {
        $allLines = $json['all_lines'];
        $extractedText = implode("\n", $allLines);
    } elseif (isset($json['extracted_text']) && !empty($json['extracted_text'])) {
        $extractedText = $json['extracted_text'];
    } elseif (isset($json['error'])) {
        $icrError = $json['error'];
    } else {
        $icrError = 'ICR extraction failed or returned no text. Node.js output: ' . $output;
    }
} else {
    $icrError = 'ICR engine did not return any output.';
}

echo json_encode([
    'success' => $icrError === null,
    'message' => $icrError === null ? 'ICR text extraction completed.' : $icrError,
    'extracted_text' => $extractedText,
    'filename' => $filename,
    'debug_output' => $debugOutput // keep for frontend debugging
]);

// Clean up uploaded file after processing
if (file_exists($targetPath)) {
    if (unlink($targetPath)) {
        error_log("ICR CLEANUP: File deleted after processing - " . $targetPath);
    } else {
        error_log("ICR CLEANUP: Failed to delete file after processing - " . $targetPath);
    }
}
?>

