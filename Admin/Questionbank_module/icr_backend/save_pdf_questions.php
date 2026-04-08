
<?php
// save_pdf_questions.php
// Receives PDF, calls model.js, returns extracted labeled text as JSON

// Set maximum execution time to 5 minutes (300 seconds)
set_time_limit(300);
ini_set('max_execution_time', 300);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    if ($_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        $pdfPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('pdf_', true) . '.pdf';
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], $pdfPath);

        // Call Node.js model.js and get raw JSON result
        $modelJsPath = __DIR__ . DIRECTORY_SEPARATOR . 'model.js';
        $output = shell_exec("node " . escapeshellarg($modelJsPath) . " " . escapeshellarg($pdfPath));
        @unlink($pdfPath);

        // Parse the raw JSON output
        $json = json_decode($output, true);
        $extracted = [];
        if ($json && isset($json['analyzeResult']['documents'][0]['fields'])) {
            $fields = $json['analyzeResult']['documents'][0]['fields'];
            // Find all Question(number) and Choice(number)A-D
            foreach ($fields as $label => $field) {
                // Match Question1, Question2, etc.
                if (preg_match('/^Question(\d+)$/i', $label, $qm)) {
                    $num = $qm[1];
                    $extracted[$num]['question'] = isset($field['content']) ? $field['content'] : '';
                }
                // Match Choice1A, Choice1B, ..., Choice2A, etc.
                if (preg_match('/^Choice(\d+)([A-D])$/i', $label, $cm)) {
                    $num = $cm[1];
                    $letter = strtoupper($cm[2]);
                    $extracted[$num]['choices'][$letter] = isset($field['content']) ? $field['content'] : '';
                }
            }
            // Format for frontend
            $result = [];
            foreach ($extracted as $num => $data) {
                $result[] = [
                    'question_number' => $num,
                    'question' => isset($data['question']) ? $data['question'] : '',
                    'choices' => isset($data['choices']) ? $data['choices'] : []
                ];
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'questions' => $result]);
        } else {
            // If not found, return raw JSON for debugging
            header('Content-Type: application/json');
            echo $output;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'PDF upload failed']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}
?>
