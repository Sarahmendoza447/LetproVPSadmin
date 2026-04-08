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
        
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            http_response_code(404);
            exit('Material not found');
        }

        $material = $result->fetch_assoc();
        $stmt->close();

        //from binary content
        $fileContent = $material['reviewer'];
        $contentType = 'application/octet-stream';
        $filename = $material['reviewertitle'];
        
        //based on file signature
        if (substr($fileContent, 0, 4) === '%PDF') {
            $contentType = 'application/pdf';
            $filename .= '.pdf';
        } 
        
        elseif (substr($fileContent, 0, 2) === 'PK') {
            // ZIP-based formats (DOCX, XLSX, PPTX)
            $contentType = 'application/octet-stream';
            $filename .= '.docx'; // Default assumption
        } 
        
        elseif (substr($fileContent, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            // Microsoft Office legacy formats (DOC, XLS, PPT)
            $contentType = 'application/msword';
            $filename .= '.doc';
        }

        header("Content-Type: $contentType");
        
        // For PDF, try to display inline; for others, force download
        if ($contentType === 'application/pdf') {
            header('Content-Disposition: inline; filename="' . $filename . '"');
        } else {
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        }

        echo $fileContent;
        exit();
    } catch (Exception $e) {
        header('Content-Type: text/plain');
        echo "Error retrieving file: " . $e->getMessage();
        exit();
    }
} 

else {
    header('Content-Type: text/plain');
    echo "Database connection error";
    exit();
}
?>





        echo "Error retrieving file: " . $e->getMessage();
        exit();
    }
} else {
    header('Content-Type: text/plain');
    echo "Database connection error";
    exit();
}
?>
            exit();
        } else {
            $stmt->close();
            header('Content-Type: text/plain');
            echo "File not found";
            exit();
        }
    } catch (Exception $e) {
        header('Content-Type: text/plain');
        echo "Error retrieving file: " . $e->getMessage();
        exit();
    }
} else {
    header('Content-Type: text/plain');
    echo "Database connection error";
    exit();
}
?>
                    break;
                case 'gif':
                    $contentType = 'image/gif';
                    break;
                case 'doc':
                case 'docx':
                    $contentType = 'application/msword';
                    break;
                case 'xls':
                case 'xlsx':
                    $contentType = 'application/vnd.ms-excel';
                    break;
                case 'ppt':
                case 'pptx':
                    $contentType = 'application/vnd.ms-powerpoint';
                    break;
            }
            
            // Output file
            header("Content-Type: $contentType");
            
            // For other file types, use attachment disposition
            if (!in_array(strtolower($fileExt), ['pdf', 'jpg', 'jpeg', 'png', 'gif'])) {
                header('Content-Disposition: attachment; filename="' . $filename . '"');
            }
            
            echo $fileContent;
            exit();
        } else {
            $stmt->close();
            header('Content-Type: text/plain');
            echo "File not found";
            exit();
        }
    } catch (Exception $e) {
        header('Content-Type: text/plain');
        echo "Error retrieving file: " . $e->getMessage();
        exit();
    }
} else {
    header('Content-Type: text/plain');
    echo "Database connection error";
    exit();
}
?>
