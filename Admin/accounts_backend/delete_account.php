<?php
require_once '../../db_connect.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['userid'])) {
    echo json_encode(['success' => false, 'error' => 'Missing userid']);
    exit;
}
$userid = intval($input['userid']);

try {
    // Start transaction
    $conn->begin_transaction();

    // Fetch role and related ids
    $stmt = $conn->prepare("SELECT role FROM account WHERE accountid = ? LIMIT 1");
    $stmt->bind_param('i', $userid);
    $stmt->execute();
    $stmt->bind_result($role);
    if (!$stmt->fetch()) {
        $stmt->close();
        $conn->rollback();
        echo json_encode(['success' => false, 'error' => 'Account not found']);
        exit;
    }
    $stmt->close();

    $roleLower = strtolower($role);

    // Delete role-specific rows. Order matters for FK constraints.
    if ($roleLower === 'admin') {
        $stmt = $conn->prepare("DELETE FROM admin WHERE accountid = ?");
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $stmt->close();
    }

    if ($roleLower === 'faculty' || $roleLower === 'outside faculty') {
        // delete user_course rows referencing this faculty
        // first find facultyid(s) for account
        $stmt = $conn->prepare("SELECT facultyid FROM faculty WHERE accountid = ?");
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $stmt->bind_result($facultyid);
        $facultyIds = [];
        while ($stmt->fetch()) {
            $facultyIds[] = $facultyid;
        }
        $stmt->close();

        if (!empty($facultyIds)) {
            $delUc = $conn->prepare("DELETE FROM user_course WHERE facultyid = ?");
            foreach ($facultyIds as $fid) {
                $delUc->bind_param('i', $fid);
                $delUc->execute();
            }
            $delUc->close();
        }

        // delete faculty row(s)
        $stmt = $conn->prepare("DELETE FROM faculty WHERE accountid = ?");
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $stmt->close();
    }

    if ($roleLower === 'student') {
        // delete student row(s)
        $stmt = $conn->prepare("DELETE FROM student WHERE accountid = ?");
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $stmt->close();
    }

    if ($roleLower === 'outsider') {
        // delete outsider row(s)
        $stmt = $conn->prepare("DELETE FROM outsider WHERE accountid = ?");
        $stmt->bind_param('i', $userid);
        $stmt->execute();
        $stmt->close();
    }

    // Finally delete account
    $stmt = $conn->prepare("DELETE FROM account WHERE accountid = ?");
    $stmt->bind_param('i', $userid);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Account and related records deleted']);
    exit;
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}
?>