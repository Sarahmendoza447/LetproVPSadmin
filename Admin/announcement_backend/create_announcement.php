<?php
session_start();
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Include database connection
require_once '../../db_connect.php';

// Check if required parameters are provided
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    // Get form data
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $courseId = intval($_POST['courseid'] ?? 0);
    $selectedClasses = $_POST['classes'] ?? '[]';
    $visibility = $_POST['visibility'] ?? 'visible';
    $publishAt = $_POST['publish_at'] ?? null;
    $pinned = isset($_POST['pinned']) ? 1 : 0;
    $notify = isset($_POST['notify']) ? 1 : 0;
    $status = $_POST['status'] ?? 'draft'; // 'draft' or 'published'
    
    // Validation
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title is required']);
        exit();
    }
    
    if (empty($content)) {
        echo json_encode(['success' => false, 'message' => 'Content is required']);
        exit();
    }
    
    if ($courseId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Course selection is required']);
        exit();
    }
    
    // Handle selected classes
    $visibleTo = '';
    
    // Decode JSON if it's a string, otherwise treat as array
    if (is_string($selectedClasses)) {
        $selectedClasses = json_decode($selectedClasses, true) ?? [];
    }
    
    if (is_array($selectedClasses)) {
        if (in_array('all', $selectedClasses)) {
            $visibleTo = 'all';
        } else {
            $visibleTo = implode(',', array_filter($selectedClasses, 'is_numeric'));
        }
    }
    
    // Get unique usercourseid values from selected classes
    $userCourseIds = [];
    if (!empty($selectedClasses) && !in_array('all', $selectedClasses)) {
        $classIds = array_filter($selectedClasses, 'is_numeric');
        if (!empty($classIds)) {
            $classIdList = implode(',', $classIds);
            $getCoursesStmt = $conn->prepare("SELECT DISTINCT usercourseid FROM class_list WHERE classlistid IN ($classIdList)");
            $getCoursesStmt->execute();
            $coursesResult = $getCoursesStmt->get_result();
            
            while ($row = $coursesResult->fetch_assoc()) {
                $userCourseIds[] = $row['usercourseid'];
            }
            $getCoursesStmt->close();
        }
    } else if (in_array('all', $selectedClasses)) {
        // If 'all' is selected, get all usercourseid for this course
        $getCoursesStmt = $conn->prepare("SELECT DISTINCT usercourseid FROM user_course WHERE courseid = ?");
        $getCoursesStmt->bind_param("i", $courseId);
        $getCoursesStmt->execute();
        $coursesResult = $getCoursesStmt->get_result();
        
        while ($row = $coursesResult->fetch_assoc()) {
            $userCourseIds[] = $row['usercourseid'];
        }
        $getCoursesStmt->close();
    }
    
    if (empty($userCourseIds)) {
        echo json_encode(['success' => false, 'message' => 'Please select at least one class']);
        exit();
    }
    
    // Handle file upload as BLOB
    $pictureBlob = null;
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
        $fileExtension = strtolower(pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($fileExtension, $allowedExtensions)) {
            // Read file content as binary data for BLOB storage
            $pictureBlob = file_get_contents($_FILES['picture']['tmp_name']);
            // Store the file extension as well for proper MIME type detection later
            // We'll prefix the BLOB with a marker and extension
            $_SESSION['picture_extension'] = $fileExtension;
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP files are allowed.']);
            exit();
        }
    } elseif (isset($_FILES['picture']) && $_FILES['picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Handle upload errors (but not when no file is selected)
        echo json_encode(['success' => false, 'message' => 'File upload error. Please try again.']);
        exit();
    }
    // If no file is uploaded (UPLOAD_ERR_NO_FILE), pictureBlob remains null which is fine
    
    // Determine status based on frontend input
    $finalStatus = ($status === 'published') ? 'published' : 'draft';
    
    // Set publish date
    $datePosted = null;
    if ($status === 'published') {
        if (!empty($publishAt)) {
            $datePosted = $publishAt;
        } else {
            $datePosted = date('Y-m-d H:i:s');
        }
    }
    
    // Get admin ID from session (for verification, not stored in fromid)
    $adminId = intval($_SESSION['admin_accountid'] ?? 0);
    
    if ($adminId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Admin ID not found in session']);
        exit();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    $announcementIds = [];
    
    // Insert announcement for each user course
    foreach ($userCourseIds as $userCourseId) {
        // Escape values for direct insertion
        $contentEscaped = $conn->real_escape_string($content);
        $visibleToEscaped = $conn->real_escape_string($visibleTo);
        $finalStatusEscaped = $conn->real_escape_string($finalStatus);
        $titleEscaped = $conn->real_escape_string($title);
        $datePostedSQL = $datePosted ? "'" . $conn->real_escape_string($datePosted) . "'" : "NULL";
        $pictureSQL = $pictureBlob !== null ? "0x" . bin2hex($pictureBlob) : "NULL";
        
        $query = "INSERT INTO announcement (usercourseid, picture, content, date_posted, visibleto, status, title, updated_at) 
                  VALUES ($userCourseId, $pictureSQL, '$contentEscaped', $datePostedSQL, '$visibleToEscaped', '$finalStatusEscaped', '$titleEscaped', NOW())";
        
        if (!$conn->query($query)) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit();
        }
        
        $announcementIds[] = $conn->insert_id;
    }
    
    // If notify is enabled and announcement is published, you could send notifications here
    if ($notify && $finalStatus === 'published') {
        // TODO: Implement notification system
    }
    
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => $finalStatus === 'published' ? 'Announcement published successfully!' : 'Announcement saved as draft!',
        'announcementIds' => $announcementIds,
        'status' => $finalStatus
    ]);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>