<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit();
}

require_once '../../db_connect.php';

if (!isset($_GET['userid']) || !isset($_GET['role'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}

$userid = intval($_GET['userid']);
$role = strtolower(trim($_GET['role']));

$userDetails = [];

try {
    // Get basic account info first
    $accountStmt = $conn->prepare("SELECT email, acc_date, status FROM account WHERE accountid = ?");
    $accountStmt->bind_param("i", $userid);
    $accountStmt->execute();
    $accountResult = $accountStmt->get_result();
    
    if ($accountResult->num_rows === 0) {
        echo json_encode(['error' => 'User not found']);
        exit();
    }
    
    $accountData = $accountResult->fetch_assoc();
    $userDetails['email'] = $accountData['email'];
    $userDetails['acc_date'] = $accountData['acc_date'];
    $userDetails['status'] = $accountData['status'];
    $userDetails['role'] = $role;
    
    // Get role-specific details
    switch ($role) {
        case 'admin':
            // include profile (longblob) for admin if present
            $stmt = $conn->prepare("SELECT fname, mi, lname, profile FROM admin WHERE accountid = ?");
            $stmt->bind_param("i", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $userDetails['fname'] = $data['fname'];
                $userDetails['mi'] = $data['mi'];
                $userDetails['lname'] = $data['lname'];
                $userDetails['institution'] = 'BatStateU - TNEU ARASOF-Nasugbu';
                $userDetails['profile'] = isset($data['profile']) && $data['profile'] ? base64_encode($data['profile']) : null;
            }
            break;
            
        case 'faculty':
        case 'outside faculty':
            $stmt = $conn->prepare("SELECT fname, mi, lname, institution, profile FROM faculty WHERE accountid = ?");
            $stmt->bind_param("i", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $userDetails['fname'] = $data['fname'];
                $userDetails['mi'] = $data['mi'];
                $userDetails['lname'] = $data['lname'];
                $userDetails['institution'] = $data['institution'] ?: 'Not specified';
                $userDetails['profile'] = $data['profile'] ? base64_encode($data['profile']) : null;
            }
            break;
            
        case 'student':
            $stmt = $conn->prepare("SELECT s.fname, s.mi, s.lname, s.sex, s.organization, s.`sr-code`, s.profile, 
                                          sp.specialization_name, p.program_name
                                  FROM student s 
                                  LEFT JOIN specialization sp ON s.specializationid = sp.specializationid 
                                  LEFT JOIN program p ON sp.programid = p.programid 
                                  WHERE s.accountid = ?");
            $stmt->bind_param("i", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $userDetails['fname'] = $data['fname'];
                $userDetails['mi'] = $data['mi'];
                $userDetails['lname'] = $data['lname'];
                $userDetails['sex'] = $data['sex'];
                $userDetails['organization'] = $data['organization'];
                $userDetails['schoolid'] = $data['sr-code']; // Using sr-code as schoolid for consistency
                $userDetails['profile'] = $data['profile'] ? base64_encode($data['profile']) : null;
                $userDetails['program'] = $data['program_name'];
                $userDetails['specialization'] = $data['specialization_name'];
                $userDetails['institution'] = 'BatStateU - TNEU ARASOF-Nasugbu';
            }
            break;
            
        case 'outsider':
            $stmt = $conn->prepare("SELECT o.fname, o.mi, o.lname, o.sex, o.organization, o.schoolid, o.profile, p.program_name, sp.specialization_name 
                                  FROM outsider o 
                                  LEFT JOIN program p ON o.programid = p.programid 
                                  LEFT JOIN specialization sp ON o.specializationid = sp.specializationid 
                                  WHERE o.accountid = ?");
            $stmt->bind_param("i", $userid);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $data = $result->fetch_assoc();
                $userDetails['fname'] = $data['fname'];
                $userDetails['mi'] = $data['mi'];
                $userDetails['lname'] = $data['lname'];
                $userDetails['sex'] = $data['sex'];
                $userDetails['organization'] = $data['organization'];
                $userDetails['schoolid'] = $data['schoolid'];
                $userDetails['profile'] = $data['profile'] ? base64_encode($data['profile']) : null;
                $userDetails['program'] = $data['program_name'];
                $userDetails['specialization'] = $data['specialization_name'];
                $userDetails['institution'] = $data['organization'] ?: 'Not specified';
            }
            break;
            
        default:
            echo json_encode(['error' => 'Invalid role']);
            exit();
    }
    
    echo json_encode(['success' => true, 'data' => $userDetails]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
