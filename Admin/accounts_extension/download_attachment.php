<?php
    require_once '../../db_connect.php';

    $outsiderid = isset($_GET['outsiderid']) ? intval($_GET['outsiderid']) : 0;
    $type = isset($_GET['type']) ? $_GET['type'] : '';

    if (!$outsiderid || !in_array($type, ['id', 'file'])) {
        http_response_code(400);
        exit('Invalid request.');
    }

    $sql = "SELECT o.`$type` FROM outsider o INNER JOIN account a ON o.accountid = a.accountid WHERE o.outsiderid = ? AND a.status = 'Pending'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $outsiderid);
    $stmt->execute();
    $stmt->bind_result($blob);
    if ($stmt->fetch() && $blob) {
        // Detect file type from blob data
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($blob);
        
        // Determine file extension based on MIME type
        $extension = '.pdf'; // default to PDF
        if (strpos($mimeType, 'pdf') !== false) {
            $extension = '.pdf';
        } elseif (strpos($mimeType, 'jpeg') !== false || strpos($mimeType, 'jpg') !== false) {
            $extension = '.jpg';
        } elseif (strpos($mimeType, 'png') !== false) {
            $extension = '.png';
        } elseif (strpos($mimeType, 'gif') !== false) {
            $extension = '.gif';
        } elseif (strpos($mimeType, 'msword') !== false) {
            $extension = '.doc';
        } elseif (strpos($mimeType, 'wordprocessingml') !== false) {
            $extension = '.docx';
        } elseif (strpos($mimeType, 'ms-excel') !== false) {
            $extension = '.xls';
        } elseif (strpos($mimeType, 'spreadsheetml') !== false) {
            $extension = '.xlsx';
        }
        
        // Clear any output buffers to prevent file corruption
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="attachment_' . $type . '_' . $outsiderid . $extension . '"');
        header('Content-Length: ' . strlen($blob));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        
        echo $blob;
        flush();
        exit;
    } else {
        http_response_code(404);
        exit('File not found or not allowed.');
    }
    $stmt->close();
?>
