<?php
session_start();
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../db_connect.php';

// DEBUG: Log POST and FILES for troubleshooting
file_put_contents("debug_raw_input.txt", print_r(['POST' => $_POST, 'FILES' => $_FILES], true));

// Validate required fields
if (!isset($_POST['question_count'], $_POST['usercourseid'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required fields.',
        'post' => $_POST,
        'files' => $_FILES
    ]);
    exit();
}

$question_count = intval($_POST['question_count']);
$usercourseid = $_POST['usercourseid'];
$results = [];

for ($i = 0; $i < $question_count; $i++) {
    $question = $_POST["question_{$i}"] ?? '';
    $a = $_POST["choice_{$i}_A"] ?? '';
    $b = $_POST["choice_{$i}_B"] ?? '';
    $c = $_POST["choice_{$i}_C"] ?? '';
    $d = $_POST["choice_{$i}_D"] ?? '';
    $points = $_POST["points_{$i}"] ?? 1; // Default to 1 point if not specified
    $explanation = $_POST["explanation_{$i}"] ?? '';
    $topicid = $_POST["topic_{$i}"] ?? '';
    $correct_ans = $_POST["correct_{$i}"] ?? '';

    // Handle images
    $question_img = $_FILES["question_img_{$i}"] ?? null;
    $a_img = $_FILES["choice_img_{$i}_A"] ?? null;
    $b_img = $_FILES["choice_img_{$i}_B"] ?? null;
    $c_img = $_FILES["choice_img_{$i}_C"] ?? null;
    $d_img = $_FILES["choice_img_{$i}_D"] ?? null;

    // Prepare image data (null if not uploaded)
    $question_img_data = ($question_img && $question_img['tmp_name']) ? file_get_contents($question_img['tmp_name']) : null;
    $a_img_data = ($a_img && $a_img['tmp_name']) ? file_get_contents($a_img['tmp_name']) : null;
    $b_img_data = ($b_img && $b_img['tmp_name']) ? file_get_contents($b_img['tmp_name']) : null;
    $c_img_data = ($c_img && $c_img['tmp_name']) ? file_get_contents($c_img['tmp_name']) : null;
    $d_img_data = ($d_img && $d_img['tmp_name']) ? file_get_contents($d_img['tmp_name']) : null;

    // Insert into DB
    $question2 = $question_img_data !== null ? $question_img_data : null;
    $a2 = $a_img_data !== null ? $a_img_data : null;
    $b2 = $b_img_data !== null ? $b_img_data : null;
    $c2 = $c_img_data !== null ? $c_img_data : null;
    $d2 = $d_img_data !== null ? $d_img_data : null;

    // Check for duplicate question for this usercourseid
    $dup_stmt = $conn->prepare("SELECT questionid FROM question_bank WHERE usercourseid = ? AND question = ? LIMIT 1");
    $dup_stmt->bind_param('is', $usercourseid, $question);
    $dup_stmt->execute();
    $dup_stmt->store_result();
    $is_duplicate = $dup_stmt->num_rows > 0;
    $dup_stmt->close();

    if ($is_duplicate) {
        $results[] = [
            'success' => false,
            'duplicate' => true,
            'question' => $question,
            'topicid' => $topicid,
            'correct_ans' => $correct_ans,
            'message' => "Duplicate: This question already exists in the database for this course."
        ];
        continue;
    }

    $stmt = $conn->prepare("INSERT INTO question_bank (usercourseid, question, question2, a, a2, b, b2, c, c2, d, d2, points, explanation, topicid, correct_ans) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        $results[] = [
            'success' => false,
            'error' => 'Prepare failed: ' . $conn->error
        ];
        continue;
    }
    $stmt->bind_param(
        'issssssssssisis',
        $usercourseid,
        $question,
        $question2,
        $a,
        $a2,
        $b,
        $b2,
        $c,
        $c2,
        $d,
        $d2,
        $points,
        $explanation,
        $topicid,
        $correct_ans
    );

    $success = $stmt->execute();
    if ($success) {
        $results[] = [
            'success' => true,
            'question' => $question,
            'topicid' => $topicid,
            'correct_ans' => $correct_ans
        ];
    } else {
        $results[] = [
            'success' => false,
            'error' => $stmt->error
        ];
    }
    $stmt->close();
}

echo json_encode([
    'success' => true,
    'results' => $results
]);
exit();
