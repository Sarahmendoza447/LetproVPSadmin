<?php
    session_start();
    require_once '../../db_connect.php';

    header('Content-Type: application/json');

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $action = $_POST['action'] ?? '';
    $materialId = $_POST['materialId'] ?? '';

    if (!$materialId) {
        echo json_encode(['success' => false, 'message' => 'Material ID missing']);
        exit();
    }

    if ($action === 'update') {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'disabled';

        $fileSql = '';
        $params = [];
        $types = '';

        if (isset($_FILES['newFile']) && $_FILES['newFile']['error'] === UPLOAD_ERR_OK) {
            $fileContent = file_get_contents($_FILES['newFile']['tmp_name']);
            $fileName = $_FILES['newFile']['name'];
            $fileSql = ', reviewer = ?, reviewertitle = ?';
            $params = [$description, $status, $fileContent, $fileName, $materialId];
            $types = 'ssbsi';
        } else {
            $params = [$description, $status, $materialId];
            $types = 'ssi';
        }

        $sql = "UPDATE reviewer SET description = ?, status = ?, date_modified = NOW() $fileSql WHERE id = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }

        // Bind parameters
        if ($fileSql) {
            $stmt->bind_param($types, ...$params);
        } else {
            $stmt->bind_param($types, ...$params);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'date_modified' => date('Y-m-d H:i:s')]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }

    if ($action === 'delete') {
        $sql = "DELETE FROM reviewer WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param('i', $materialId);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed: ' . $stmt->error]);
        }
        $stmt->close();
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();

?>