<?php
require_once '../../db_connect.php';

function get_setting($key) {
    global $conn;
    $stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return null;
}

$openaiStatus = get_setting('openai_status');
$isEnabled = ($openaiStatus === 'enabled' || $openaiStatus === '1');

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'enabled' => $isEnabled
]);
