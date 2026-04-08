<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Content-Type: text/plain');
        echo "Authentication required";
        exit();
    }

    require_once '../../db_connect.php';

    if (!isset($_GET['id'])) {
        header('Content-Type: text/plain');
        echo "File ID is required";
        exit();
    }

    $fileId = $_GET['id'];

    if ($conn) {
        try {
            $query = "SELECT reviewertitle, reviewer FROM reviewer WHERE reviewerid = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $fileId);
            $stmt->execute();
            
            $stmt->bind_result($filename, $fileContent);
            
            if ($stmt->fetch()) {
                $stmt->close();
                
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . strlen($fileContent));
                
                echo $fileContent;
                exit();
            } 
            
            else {
                $stmt->close();
                header('Content-Type: text/plain');
                echo "File not found";
            }
        } 
        
        catch (Exception $e) {
            header('Content-Type: text/plain');
            echo "Error retrieving file: " . $e->getMessage();
        }
    } 
    
    else {
        header('Content-Type: text/plain');
        echo "Database connection error";
    }
    ?>
              
