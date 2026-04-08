<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Admin authentication required']);
        exit();
    }

    require_once '../../db_connect.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['reviewerid']) || !isset($input['comment'])) {
        echo json_encode(['success' => false, 'message' => 'Material ID and comment are required']);
        exit();
    }

    $reviewerid = intval($input['reviewerid']);
    $comment = trim($input['comment']);

    try {
        // First, verify that this is a faculty material (has facultyid)
        $checkQuery = "SELECT facultyid FROM reviewer WHERE reviewerid = ?";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bind_param("i", $reviewerid);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Material not found']);
            exit();
        }

        $row = $checkResult->fetch_assoc();
        if (empty($row['facultyid'])) {
            echo json_encode(['success' => false, 'message' => 'Comments can only be added to faculty materials']);
            exit();
        }

        $checkStmt->close();

        // Update the comment
        $updateQuery = "UPDATE reviewer SET comments = ? WHERE reviewerid = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("si", $comment, $reviewerid);

        if ($updateStmt->execute()) {
            $updateStmt->close();
            echo json_encode([
                'success' => true, 
                'message' => 'Comment updated successfully',
                'comment' => $comment
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update comment']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

    if (isset($conn)) {
        $conn->close();
    }
?>