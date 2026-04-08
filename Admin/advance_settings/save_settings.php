<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once '../../db_connect.php';

try {
    $type = $_POST['type'] ?? '';
    
    if (empty($type)) {
        throw new Exception('Invalid settings type');
    }
    
    $conn->begin_transaction();
    

    // Get adminid for updated_by
    $adminid = isset($_SESSION['admin_accountid']) ? $_SESSION['admin_accountid'] : null;
    if (!$adminid) {
        throw new Exception('Admin account ID not found in session');
    }

    // Prepare statement for insert/update with updated_by
    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, updated_by) 
                           VALUES (?, ?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)");
    
    if ($type === 'contact') {
        $number = $_POST['number'] ?? '';
        $gmail = $_POST['gmail'] ?? '';
        $gpass = $_POST['gpass'] ?? '';
        $time = $_POST['time'] ?? '';

        $settings = [
            'contact_phone' => $number,
            'contact_email' => $gmail,
            'contact_gpass' => $gpass,
            'contact_hours' => $time
        ];

        foreach ($settings as $key => $value) {
            $stmt->bind_param("ssi", $key, $value, $adminid);
            $stmt->execute();
        }
        
    } elseif ($type === 'chatgpt') {
        $key = $_POST['key'] ?? '';
        $status = $_POST['status'] ?? 'disabled';
        $model = $_POST['model'] ?? 'gpt-3.5-turbo';

        $settings = [
            'openai_api_key' => $key,
            'openai_enabled' => $status,
            'openai_model' => $model
        ];

        foreach ($settings as $settingKey => $value) {
            $stmt->bind_param("ssi", $settingKey, $value, $adminid);
            $stmt->execute();
        }
        
    } elseif ($type === 'azure') {
        $key = $_POST['key'] ?? '';
        $endpoint = $_POST['endpoint'] ?? '';
        $model_id = $_POST['model_id'] ?? '';
        $status = $_POST['status'] ?? 'disabled';
        
        $settings = [
            'azure_key' => $key,
            'azure_endpoint' => $endpoint,
            'azure_model_id' => $model_id,
            'azure_status' => $status
        ];
        
        foreach ($settings as $settingKey => $value) {
            $stmt->bind_param("ssi", $settingKey, $value, $adminid);
            $stmt->execute();
        }

    } else {
        throw new Exception('Invalid settings type');
    }
    
    $stmt->close();
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

if (isset($conn)) {
    $conn->close();
}
?>
