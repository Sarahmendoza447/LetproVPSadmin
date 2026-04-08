<?php
session_start();

// Simulate admin login if not already logged in
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = 1; // Use a test admin ID
    echo "Set test admin_id = 1<br>";
}

echo "Testing topic fetching...<br>";
echo "Admin ID: " . $_SESSION['admin_id'] . "<br>";

// Test with different usercourseid values
$test_ids = [1, 2, 3];

foreach ($test_ids as $test_id) {
    echo "<h3>Testing usercourseid = $test_id</h3>";
    
    // Make a request to our endpoint
    $url = "http://localhost/leptpro/Admin/Questionbank_module/get_topics_by_course.php?usercourseid=$test_id";
    
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => 'Cookie: ' . session_name() . '=' . session_id()
        ]
    ]);
    
    $response = file_get_contents($url, false, $context);
    
    if ($response === false) {
        echo "Error: Could not fetch data<br>";
    } else {
        echo "Response: " . htmlspecialchars($response) . "<br>";
        
        $data = json_decode($response, true);
        if ($data && $data['success']) {
            echo "Found " . count($data['topics']) . " topics<br>";
            foreach ($data['topics'] as $topic) {
                echo "- " . $topic['topic_name'] . " (ID: " . $topic['topicid'] . ")<br>";
            }
        }
    }
    echo "<br>";
}

// Also check what topics exist in the database
require_once '../../db_connect.php';

echo "<h3>All topics in database:</h3>";
$query = "SELECT topicid, topic_name, usercourseid FROM topic ORDER BY usercourseid, topic_name";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "Topic: " . $row['topic_name'] . " (ID: " . $row['topicid'] . ", Course: " . $row['usercourseid'] . ")<br>";
    }
} else {
    echo "No topics found in database<br>";
}

echo "<h3>All user courses:</h3>";
$query = "SELECT usercourseid, course_name FROM usercourse ORDER BY usercourseid";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "Course: " . $row['course_name'] . " (ID: " . $row['usercourseid'] . ")<br>";
    }
} else {
    echo "No courses found in database<br>";
}

$conn->close();
?>