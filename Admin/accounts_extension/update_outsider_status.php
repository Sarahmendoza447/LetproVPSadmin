<?php
    require_once '../../db_connect.php';
    header('Content-Type: application/json');

    session_start();
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    $outsiderid = isset($_POST['outsiderid']) ? intval($_POST['outsiderid']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if (!$outsiderid || !in_array($action, ['accept', 'reject'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid request parameters']);
        exit;
    }

    try {
        $conn->begin_transaction();

        $sql = "SELECT accountid FROM outsider WHERE outsiderid = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $outsiderid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $accountid = $row['accountid'];
            
            if ($action === 'accept') {
                $updateSql = "UPDATE account SET status = 'Active' WHERE accountid = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("i", $accountid);
                
                if ($updateStmt->execute()) {
                    $conn->commit();
                    echo json_encode(['success' => true, 'message' => 'Account approved successfully']);
                } 
                
                else {
                    throw new Exception('Failed to update account status');
                }
                
            } 
            
            else if ($action === 'reject') {
                $deleteSql = "DELETE FROM outsider WHERE outsiderid = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                $deleteStmt->bind_param("i", $outsiderid);
                
                if ($deleteStmt->execute()) {
                    $deleteAccountSql = "DELETE FROM account WHERE accountid = ?";
                    $deleteAccountStmt = $conn->prepare($deleteAccountSql);
                    $deleteAccountStmt->bind_param("i", $accountid);
                    
                    if ($deleteAccountStmt->execute()) {
                        $conn->commit();
                        echo json_encode(['success' => true, 'message' => 'Account rejected and removed successfully']);
                    } 
                    
                    else {
                        throw new Exception('Failed to delete account record');
                    }
                } 
                
                else {
                    throw new Exception('Failed to delete outsider record');
                }
            }
        } 
        
        else {
            throw new Exception('Outsider record not found');
        }
        
    } 
    
    catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

    $conn->close();
?>
