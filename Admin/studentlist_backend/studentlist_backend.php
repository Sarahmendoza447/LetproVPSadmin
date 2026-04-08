
<?php
 require_once '../../db_connect.php';

function fetch_all_people($conn) {
    $all = [];
   
    $sql_students = "SELECT s.studentid AS id, s.accountid, s.classlistid, s.specializationid, s.courseid, s.lname, s.fname, s.mi, s.sex, s.organization, s.`sr-code`,
                    c.course_name, sp.specialization_name, p.program_name, cl.classname
            FROM student s
            LEFT JOIN course c ON s.courseid = c.courseid
            LEFT JOIN specialization sp ON s.specializationid = sp.specializationid
            LEFT JOIN program p ON sp.programid = p.programid
            LEFT JOIN class_list cl ON s.classlistid = cl.classlistid";
    $result_students = $conn->query($sql_students);
     if ($result_students && $result_students->num_rows > 0) {
        while ($row = $result_students->fetch_assoc()) {
            $row['type'] = 'student';
            if (!isset($row['classname']) || $row['classname'] === null || trim($row['classname']) === '') {
                $row['classname'] = 'Not Enrolled';
            }
            $all[] = $row;
        }
    }
   
    $sql_outsiders = "SELECT o.outsiderid AS id, o.accountid, o.programid, o.specializationid, o.lname, o.fname, o.mi, o.sex, o.organization,
                    p.program_name, sp.specialization_name
            FROM outsider o
            LEFT JOIN program p ON o.programid = p.programid
            LEFT JOIN specialization sp ON o.specializationid = sp.specializationid
            INNER JOIN account a ON o.accountid = a.accountid
            WHERE a.status = 'active'";
    $result_outsiders = $conn->query($sql_outsiders);
    if ($result_outsiders && $result_outsiders->num_rows > 0) {
        while ($row = $result_outsiders->fetch_assoc()) {
            $row['type'] = 'outsider';
            $row['sr-code'] = '';
            $row['course_name'] = '';
            $row['class_name'] = $row['organization']; 
            $all[] = $row;
        }
    }
   
    usort($all, function($a, $b) {
        $cmp = strcmp($a['lname'], $b['lname']);
        if ($cmp === 0) {
            return strcmp($a['fname'], $b['fname']);
        }
        return $cmp;
    });
    return $all;
}

// --- Handle multi-delete (AJAX POST: action=multi_delete, ids=[{id,type},...]) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Decode JSON request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action']) && $input['action'] === 'multi_delete') {
        $response = ['success' => false, 'message' => 'Invalid request.'];
        if (isset($input['items']) && is_array($input['items'])) {
            $successCount = 0;
            $failCount = 0;
            foreach ($input['items'] as $item) {
            $id = isset($item['id']) ? intval($item['id']) : 0;
            $type = isset($item['type']) ? $item['type'] : '';
            if ($id && ($type === 'student' || $type === 'outsider')) {
                if ($type === 'student') {
                    $stmt = $conn->prepare('DELETE FROM student WHERE studentid = ?');
                } else {
                    $stmt = $conn->prepare('DELETE FROM outsider WHERE outsiderid = ?');
                }
                if ($stmt) {
                    $stmt->bind_param('i', $id);
                    if ($stmt->execute()) {
                        $successCount++;
                    } else {
                        $failCount++;
                    }
                    $stmt->close();
                } else {
                    $failCount++;
                }
            } else {
                $failCount++;
            }
        }
        if ($successCount > 0 && $failCount === 0) {
            $response = ['success' => true, 'message' => "Deleted $successCount record(s) successfully."];
        } elseif ($successCount > 0) {
            $response = ['success' => true, 'message' => "Deleted $successCount record(s), $failCount failed."];
        } else {
            $response = ['success' => false, 'message' => 'Failed to delete selected records.'];
        }
        }
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}
