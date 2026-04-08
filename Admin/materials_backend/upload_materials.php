<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../index.php');
    exit();
}

require_once '../../db_connect.php';

if ($conn) {
    mysqli_options($conn, MYSQLI_OPT_CONNECT_TIMEOUT, 60);
    mysqli_options($conn, MYSQLI_OPT_READ_TIMEOUT, 60);
    $conn->query("SET SESSION wait_timeout = 300");
    $conn->query("SET SESSION interactive_timeout = 300");
}

// Preview Docx if docx
if (isset($_POST['preview_mode']) && $_POST['preview_mode'] === '1' && isset($_FILES['fileInput'])) {
    $_FILES['docx'] = $_FILES['fileInput'];
    include 'preview_docx.php';
    exit();
}

$message = '';
$messageType = '';

//submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    
    $groupId = null;
    switch($category) {
        case 'beed_professional':
            $groupId = 1; 
            break;
        case 'beed_general':
            $groupId = 2; 
            break;
        case 'bsed_professional':
            $groupId = 3; 
            break;
        case 'bsed_general':
            $groupId = 4; 
            break;
        case 'bsed_math':
            $groupId = 5; 
            break;
        case 'bsed_science':
            $groupId = 6; 
            break;
        case 'bsed_english':
            $groupId = 7; 
            break;
    }
    
    if (empty($category)) {
        $_SESSION['upload_message'] = 'Please select a category for the material.';
        $_SESSION['upload_message_type'] = 'error';
        header('Location: ../Admin_Upload_Material.php');
        exit();
    }
    
    if (!isset($_FILES['fileInput']) || $_FILES['fileInput']['error'][0] == UPLOAD_ERR_NO_FILE) {
        $_SESSION['upload_message'] = 'Please select at least one file to upload.';
        $_SESSION['upload_message_type'] = 'error';
        header('Location: ../Admin_Upload_Material.php');
        exit();
    }
    
    // Check file size
    $maxFileSizeMB = 20; 
    $maxFileSizeBytes = $maxFileSizeMB * 1024 * 1024;
    $fileCount = count($_FILES['fileInput']['name']);
    
    for ($i = 0; $i < $fileCount; $i++) {
        if ($_FILES['fileInput']['error'][$i] == UPLOAD_ERR_OK) {
            if ($_FILES['fileInput']['size'][$i] > $maxFileSizeBytes) {
                $fileName = $_FILES['fileInput']['name'][$i];
                $fileSizeMB = round($_FILES['fileInput']['size'][$i] / (1024 * 1024), 2);
                
                $_SESSION['upload_message'] = "File '$fileName' exceeds the maximum allowed size of $maxFileSizeMB MB (actual size: $fileSizeMB MB).";
                $_SESSION['upload_message_type'] = 'error';
                header('Location: ../Admin_Upload_Material.php');
                exit();
            }
        }
    }
    
    $uploadedCount = 0;
    $skippedFiles = [];
    
    // Check connection before starting transaction
    if (!$conn || $conn->ping() === false) {
        $_SESSION['upload_message'] = 'Database connection lost. Please try again.';
        $_SESSION['upload_message_type'] = 'error';
        header('Location: ../Admin_Upload_Material.php');
        exit();
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        
        for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['fileInput']['error'][$i] == UPLOAD_ERR_OK) {
                $fileContent = file_get_contents($_FILES['fileInput']['tmp_name'][$i]);
                $fileName = $_FILES['fileInput']['name'][$i];
                $visibility = 'enabled'; 

                $fileTitle = $fileName;

                if (!$conn->ping()) {
                    throw new Exception("Database connection lost during upload");
                }

                // Duplicate check: do not insert if same reviewertitle exists in same groupid
                $checkQuery = "SELECT COUNT(*) AS cnt FROM reviewer WHERE reviewertitle = ? AND groupid = ?";
                $checkStmt = $conn->prepare($checkQuery);
                if (!$checkStmt) {
                    throw new Exception("Failed to prepare duplicate-check statement: " . $conn->error);
                }
                $checkStmt->bind_param("si", $fileName, $groupId);
                if (!$checkStmt->execute()) {
                    $checkStmt->close();
                    throw new Exception("Failed to execute duplicate-check for file: " . $fileName);
                }
                $checkStmt->bind_result($existingCount);
                $checkStmt->fetch();
                $checkStmt->close();

                if (!empty($existingCount) && $existingCount > 0) {
                    // Skip duplicate file
                    $skippedFiles[] = $fileName;
                    continue;
                }

                $query = "INSERT INTO reviewer (reviewertitle, description, reviewer, date_uploaded, date_modified, groupid, status, visibleto) 
                          VALUES (?, ?, ?, CURDATE(), CURDATE(), ?, ?, 'all')";
                $stmt = $conn->prepare($query);

                if (!$stmt) {
                    throw new Exception("Failed to prepare statement: " . $conn->error);
                }

                $stmt->bind_param("sssis", 
                    $fileName,  
                    $description, 
                    $fileContent,
                    $groupId, 
                    $visibility
                );

                if ($stmt->execute()) {
                    $uploadedCount++;
                } 

                else {
                    throw new Exception("Failed to upload file: " . $fileName . " - " . $stmt->error);
                }
                $stmt->close();
            }
        }
        
        // Commit transaction 
        $conn->commit();
        
        if ($uploadedCount > 0) {
            $_SESSION['upload_message'] = 'Successfully uploaded ' . $uploadedCount . ' file(s).';
            if (!empty($skippedFiles)) {
                $_SESSION['upload_message'] .= ' Skipped ' . count($skippedFiles) . ' duplicate file(s): ' . implode(', ', $skippedFiles) . '.';
            }
            $_SESSION['upload_message_type'] = 'success';
        } 
        else {
            if (!empty($skippedFiles)) {
                $_SESSION['upload_message'] = 'No files uploaded. Skipped ' . count($skippedFiles) . ' duplicate file(s): ' . implode(', ', $skippedFiles) . '.';
            } else {
                $_SESSION['upload_message'] = 'Failed to upload files. Please try again.';
            }
            $_SESSION['upload_message_type'] = 'error';
        }
        
    } 
    
    catch (Exception $e) {
       
        if ($conn) {
            try {
                $conn->rollback();
            } 
            catch (Exception $rollbackException) {
                error_log("Rollback failed: " . $rollbackException->getMessage());
            } 
            catch (mysqli_sql_exception $sqlException) {
                error_log("MySQL connection lost during rollback: " . $sqlException->getMessage());
            }
        }
        
        $_SESSION['upload_message'] = 'Error uploading files: ' . $e->getMessage();
        $_SESSION['upload_message_type'] = 'error';
    }
}

header('Location: ../Admin_Upload_Material.php');
exit();
?>
