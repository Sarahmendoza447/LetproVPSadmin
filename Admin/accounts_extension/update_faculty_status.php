<?php
require_once '../../db_connect.php';
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$accountid = isset($_POST['accountid']) ? intval($_POST['accountid']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (!$accountid || !in_array($action, ['accept', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters']);
    exit;
}

try {
    $conn->begin_transaction();

    if ($action === 'accept') {
        $updateSql = "UPDATE account SET status = 'Active' WHERE accountid = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param('i', $accountid);
        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Faculty account approved successfully']);
            exit;
        } else {
            throw new Exception('Failed to update account status');
        }
    } else {
        // reject: delete faculty record then delete account
        $delFaculty = "DELETE FROM faculty WHERE accountid = ?";
        $stmt = $conn->prepare($delFaculty);
        $stmt->bind_param('i', $accountid);
        if (!$stmt->execute()) throw new Exception('Failed to delete faculty record');

        $delAccount = "DELETE FROM account WHERE accountid = ?";
        $stmt = $conn->prepare($delAccount);
        $stmt->bind_param('i', $accountid);
        if (!$stmt->execute()) throw new Exception('Failed to delete account');

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Faculty request rejected and removed']);
        exit;
    }

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>