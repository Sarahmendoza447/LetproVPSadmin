<?php
require_once '../../db_connect.php';
header('Content-Type: application/json');

function get_setting($key) {
    global $conn;
    $stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $stmt->bind_result($value);
    $stmt->fetch();
    $stmt->close();
    return $value;
}

$data = [
    'contact' => [
        'number' => get_setting('contact_phone'),
        'gmail' => get_setting('contact_email'),
        'gpass' => get_setting('contact_gpass'),
        'time' => get_setting('contact_hours'),
    ],
    'chatgpt' => [
        'key' => get_setting('openai_api_key'),
        'status' => get_setting('openai_enabled'),
        'model' => get_setting('openai_model'),
    ],
    'azure' => [
        'key' => get_setting('azure_key'),
        'endpoint' => get_setting('azure_endpoint'),
        'model_id' => get_setting('azure_model_id'),
        'status' => get_setting('azure_status'),
    ],
    'success' => true
];

echo json_encode($data);
