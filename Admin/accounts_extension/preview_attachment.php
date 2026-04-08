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
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="preview_' . $type . '_' . $outsiderid . '.pdf"');
        echo $blob;
    } else {
        http_response_code(404);
        echo '<html><body><div style="text-align:center;margin-top:50px;"><h3>File not found or not available for preview.</h3></div></body></html>';
    }
    $stmt->close();
?>
