<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }

    require_once '../../db_connect.php';

    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'Material ID is required']);
        exit();
    }

    $materialId = intval($_GET['id']);

    try {
        
        $query = "SELECT r.reviewertitle, r.description, r.date_uploaded, r.date_modified, r.groupid, 
                        r.status, r.reviewer, r.usercourseid, r.facultyid, r.comments,
                        cl.classname
                FROM reviewer r
                LEFT JOIN class_list cl ON r.usercourseid = cl.usercourseid
                WHERE r.reviewerid = ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $materialId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Material not found']);
            exit();
        }

        $material = $result->fetch_assoc();
        $stmt->close();

        require_once __DIR__ . '/faculty_material_utils.php';

        // Detect file type and get filename
        $fileContent = !empty($material['reviewer']) ? $material['reviewer'] : '';
        $reviewerTitle = $material['reviewertitle'];
        $fileInfo = detectFileType($fileContent, $reviewerTitle);
        $fileType = $fileInfo['fileType'];
        $fileExtension = $fileInfo['fileExtension'];
        $filename = $fileInfo['filename'];

        $uploadDate = $material['date_uploaded'];
        $modifiedDate = $material['date_modified'];
        
        $displayDate = $modifiedDate && $modifiedDate !== $uploadDate ? 
            "Modified: " . date('M d, Y', strtotime($modifiedDate)) : 
            "Uploaded: " . date('M d, Y', strtotime($uploadDate));

        $category = '';
        if ($material['facultyid'] && $material['classname']) {
            $category = $material['classname'];
        } 
        
        else {
            $category = getCategoryName($material['groupid']);
        }

        $response = [
            'success' => true,
            'title' => $filename, //filename as title
            'description' => $material['description'],
            'category' => $category,
            'category_id' => $material['groupid'],
            'date' => $displayDate, 
            'upload_date' => $uploadDate,
            'modified_date' => $modifiedDate,
            'status' => $material['status'],
            'filename' => $filename,
            'filetype' => $fileType,
            'fileextension' => $fileExtension,
            'is_faculty_material' => !empty($material['facultyid']),
            'comments' => $material['comments']
        ];

        echo json_encode($response);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
?>
