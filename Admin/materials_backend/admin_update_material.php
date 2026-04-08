<?php
    ob_start();
    ini_set('display_errors', 0);
    error_reporting(E_ALL);

    session_start();
    if (!isset($_SESSION['admin_id'])) {
        $response = ['success' => false, 'message' => 'Authentication required'];
        outputResponse($response);
    }

    require_once '../../db_connect.php';

    if (!$conn) {
        $response = ['success' => false, 'message' => 'Database connection failed'];
        outputResponse($response);
    }

    $response = ['success' => false, 'message' => 'No action specified'];

    try {
        if (isset($_POST['action'])) {
            $action = $_POST['action'];
            $materialId = $_POST['materialId'] ?? '';
            
            switch ($action) {
                case 'update':
                    $response = updateAdminMaterial($conn, $materialId);
                    break;
                    
                case 'delete':
                    $response = deleteAdminMaterial($conn, $materialId);
                    break;
                    
                default:
                    $response = ['success' => false, 'message' => 'Invalid action'];
                    break;
            }
        }
    } 
    catch (Exception $e) {
        error_log("Error in admin_update_material.php: " . $e->getMessage());
        $response = ['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()];
    }

    outputResponse($response);

    function outputResponse($response) {
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }

    function updateAdminMaterial($conn, $materialId) {
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'enabled';
        $adminComments = $_POST['admin_comments'] ?? '';
        
        if (empty($title)) {
            return ['success' => false, 'message' => 'Title is required'];
        }
        
        $fileUpdated = false;
        
        if (isset($_FILES['newFile']) && $_FILES['newFile']['error'] === UPLOAD_ERR_OK) {
            $fileContent = file_get_contents($_FILES['newFile']['tmp_name']);
            $fileName = $_FILES['newFile']['name'];
            
            if ($fileContent === false) {
                return ['success' => false, 'message' => 'Failed to read uploaded file'];
            }
            
            $query = "UPDATE reviewer SET reviewertitle = ?, description = ?, reviewer = ?, status = ?, comments = ?, date_modified = NOW() WHERE reviewerid = ?";
            $stmt = $conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Failed to prepare statement with file: " . $conn->error);
            }
            
            $stmt->bind_param("sssssi", $fileName, $description, $fileContent, $status, $adminComments, $materialId);
            $fileUpdated = true;
        } 
        
        else {
    
            $query = "UPDATE reviewer SET reviewertitle = ?, description = ?, status = ?, comments = ?, date_modified = NOW() WHERE reviewerid = ?";
            $stmt = $conn->prepare($query);
            
            if (!$stmt) {
                throw new Exception("Failed to prepare statement: " . $conn->error);
            }
            
            $stmt->bind_param("ssssi", $title, $description, $status, $adminComments, $materialId);
        }
        
        $updated = $stmt->execute();
        
        if (!$updated) {
            throw new Exception("Failed to update material: " . $stmt->error);
        }
        
        $stmt->close();
        
        $message = 'Material updated successfully';
        if ($fileUpdated) {
            $message .= ' with new file';
        }
        
        return [
            'success' => true, 
            'message' => $message,
            'file_updated' => $fileUpdated,
            'status_updated' => true,
            'date_modified' => date('Y-m-d H:i:s') 
        ];
    }

    function deleteAdminMaterial($conn, $materialId) {
        $query = "DELETE FROM reviewer WHERE reviewerid = ?";
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Failed to prepare delete statement: " . $conn->error);
        }
        
        $stmt->bind_param("i", $materialId);
        $result = $stmt->execute();
        $deletedCount = $stmt->affected_rows;
        $stmt->close();
        
        return [
            'success' => $result, 
            'message' => $result ? 'Material deleted successfully' : 'Failed to delete material', 
            'deleted_count' => $deletedCount
        ];
    }
?>
