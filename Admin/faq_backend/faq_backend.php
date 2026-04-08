<?php
session_start();
require_once '../../db_connect.php';

header('Content-Type: application/json');

// Handle FAQ insertion (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$data = json_decode(file_get_contents('php://input'), true);
	$question = trim($data['question'] ?? '');
	$answer = trim($data['answer'] ?? '');
	
	// Use session adminid if available (more reliable than client input)
	$session_adminid = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0;
	$adminid = $session_adminid ? $session_adminid : (isset($data['adminid']) ? (int)$data['adminid'] : 0);
	
	if ($question && $answer && $adminid) {
		$stmt = $conn->prepare('INSERT INTO faq (adminid, question, answer) VALUES (?, ?, ?)');
		$stmt->bind_param('iss', $adminid, $question, $answer);
		if ($stmt->execute()) {
			$faqid = $stmt->insert_id;
			$stmt->close();
			echo json_encode(['success' => true, 'faqid' => $faqid, 'adminid' => $adminid]);
			exit();
		} else {
			$error = $stmt->error;
			$stmt->close();
			http_response_code(500);
			echo json_encode(['error' => 'Insert failed', 'adminid' => $adminid, 'question' => $question, 'answer' => $answer, 'sql_error' => $error]);
		}
	} else {
		http_response_code(400);
		echo json_encode(['error' => 'Question, answer, and adminid required', 'adminid' => $adminid, 'question' => $question, 'answer' => $answer]);
	}
	exit();
}

// Fetch all FAQs (GET)
$faqs = [];
$sql = 'SELECT f.faqid, f.adminid, f.question, f.answer, a.fname, a.lname, a.mi FROM faq f LEFT JOIN admin a ON f.adminid = a.adminid ORDER BY f.faqid DESC';
$result = $conn->query($sql);
if ($result) {
	while ($row = $result->fetch_assoc()) {
		$faqs[] = $row;
	}
}
echo json_encode($faqs);
exit();
