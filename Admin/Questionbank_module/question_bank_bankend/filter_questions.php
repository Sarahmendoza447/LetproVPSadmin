<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

require_once '../../../db_connect.php';

$adminId = $_SESSION['admin_id'];
header('Content-Type: application/json');

$requestData = json_decode(file_get_contents('php://input'), true);

$searchTerm = isset($requestData['search']) ? trim($requestData['search']) : '';
$topicId = isset($requestData['topicId']) && !empty($requestData['topicId']) ? intval($requestData['topicId']) : null;
$userCourseId = isset($requestData['userCourseId']) && !empty($requestData['userCourseId']) ? intval($requestData['userCourseId']) : null;

// Use the same query as the main page for consistency
$query = "SELECT DISTINCT qb.*, e.examid as exam_name, t.topic_name 
          FROM question_bank qb
          LEFT JOIN exam e ON qb.examid = e.examid
          LEFT JOIN topic t ON qb.topicid = t.topicid
          LEFT JOIN user_course uc ON t.usercourseid = uc.usercourseid
          WHERE (e.facultyid = ? OR uc.facultyid = ?)";

$params = [$facultyId, $facultyId];
$types = "ii";

if ($topicId) {
    $query .= " AND qb.topicid = ?";
    $params[] = $topicId;
    $types .= "i";
}

if ($userCourseId) {
    $query .= " AND t.usercourseid = ?";
    $params[] = $userCourseId;
    $types .= "i";
}

if (!empty($searchTerm)) {
    $query .= " AND (
        qb.question LIKE ? OR 
        qb.a LIKE ? OR 
        qb.b LIKE ? OR 
        qb.c LIKE ? OR 
        qb.d LIKE ? OR
        t.topic_name LIKE ?
    )";
    $searchPattern = "%{$searchTerm}%";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $searchPattern;
        $types .= "s";
    }
}

$query .= " ORDER BY qb.questionid DESC";

// Execute the query
try {
    $stmt = $conn->prepare($query);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $questions = [];
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }

    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'count' => count($questions),
        'filters' => [
            'search' => $searchTerm,
            'topicId' => $topicId,
            'userCourseId' => $userCourseId
        ]
    ]);

    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error executing query: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
 