<?php
require_once '../../../db_connect.php';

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

$azureKey = get_setting('azure_key');
$azureEndpoint = get_setting('azure_endpoint');
$azureModelId = get_setting('azure_model_id');

if (!$azureKey || !$azureEndpoint || !$azureModelId) {
    echo json_encode([
        'error' => 'Azure configuration not found in database',
        'key' => $azureKey,
        'endpoint' => $azureEndpoint,
        'modelId' => $azureModelId
    ]);
    exit(1);
}

echo json_encode([
    'key' => $azureKey,
    'endpoint' => $azureEndpoint,
    'modelId' => $azureModelId
]);
