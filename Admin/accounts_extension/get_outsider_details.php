<?php
    require_once '../../db_connect.php';
    header('Content-Type: application/json');

    $outsiderid = isset($_GET['outsiderid']) ? intval($_GET['outsiderid']) : 0;
    if (!$outsiderid) {
        echo json_encode(['success' => false]);
        exit;
    }

    $sql = "SELECT o.*, a.email, a.status, a.acc_date, p.program_name, s.specialization_name
            FROM outsider o 
            INNER JOIN account a ON o.accountid = a.accountid 
            LEFT JOIN program p ON o.programid = p.programid
            LEFT JOIN specialization s ON o.specializationid = s.specializationid
            WHERE o.outsiderid = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $outsiderid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {

        $fullName = $row['fname'] . ' ';
        if ($row['mi']) {
            $fullName .= $row['mi'] . '. ';
        }
        $fullName .= $row['lname'];
        
        $programDisplay = $row['program_name'] ?? 'N/A';
        $showSpecialization = $row['program_name'] !== 'BEED' && !empty($row['specialization_name']);
        
        $details = [
            'Full Name' => $fullName,
            'Sex' => $row['sex'],
            'Email' => $row['email'],
            'Organization' => $row['organization'],
            'Program' => $programDisplay,
            'Registration Date' => $row['acc_date']
        ];
        
        if ($showSpecialization) {
            $details['Specialization'] = $row['specialization_name'];
        }
        
        echo json_encode(['success' => true, 'details' => $details, 'has_attachments' => true, 'show_specialization' => $showSpecialization]);
    } 
    
    else {
        echo json_encode(['success' => false]);
    }
    $stmt->close();
?>
