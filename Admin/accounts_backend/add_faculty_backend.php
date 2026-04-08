<?php
    require_once '../../db_connect.php';

    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_faculty_full') {
        $lname = $_POST['faculty_lname'] ?? '';
        $fname = $_POST['faculty_fname'] ?? '';
        $mi = $_POST['faculty_mi'] ?? '';
        $email = $_POST['faculty_email'] ?? '';
        $password = $_POST['faculty_password'] ?? '';
        $programid = $_POST['programid'] ?? '';
        $specializationid = $_POST['specializationid'] ?? '';
        $courseid = $_POST['courseid'] ?? '';

        if (!$lname || !$fname || !$email || !$password || !$courseid) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
            exit;
        }

        $plain_password = $password; 
        $plain_hash = hash('sha256', $password);

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO account (email, password, hash, acc_date, role, Status) VALUES (?, ?, ?, NOW(), 'Faculty', 'Active')");
            $stmt->bind_param("sss", $email, $plain_password, $plain_hash);
            $stmt->execute();
            $accountid = $stmt->insert_id;
            $stmt->close();

            $stmt = $conn->prepare("INSERT INTO faculty (accountid, lname, fname, mi) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $accountid, $lname, $fname, $mi);
            $stmt->execute();
            $facultyid = $stmt->insert_id;
            $stmt->close();

            if (!$specializationid && $programid) {
                $stmt = $conn->prepare("SELECT specializationid FROM specialization WHERE programid = ? LIMIT 1");
                $stmt->bind_param("i", $programid);
                $stmt->execute();
                $stmt->bind_result($specializationid_found);
                if ($stmt->fetch()) {
                    $specializationid = $specializationid_found;
                }
                $stmt->close();
            }

            if (!$courseid && isset($_POST['course_name'])) {
                $course_name = $_POST['course_name'];
                $stmt = $conn->prepare("SELECT courseid FROM course WHERE course_name = ? LIMIT 1");
                $stmt->bind_param("s", $course_name);
                $stmt->execute();
                $stmt->bind_result($courseid_found);
                if ($stmt->fetch()) {
                    $courseid = $courseid_found;
                }
                $stmt->close();
            }

            $stmt = $conn->prepare("INSERT INTO user_course (courseid, specializationid, facultyid) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $courseid, $specializationid, $facultyid);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Faculty added and assigned successfully.']);
        } 
        
        catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Assign an existing faculty to a course/specialization
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'assign_existing_faculty') {
        $facultyid = intval($_POST['facultyid'] ?? 0);
        $programid = intval($_POST['programid'] ?? 0);
        $specializationid = intval($_POST['specializationid'] ?? 0);
        $courseid = intval($_POST['courseid'] ?? 0);

        if (!$facultyid || !$programid || !$courseid) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
            exit;
        }

        // Get course name to check if it's GenEd or ProfEd
        $courseStmt = $conn->prepare("SELECT course_name FROM course WHERE courseid = ?");
        $courseStmt->bind_param("i", $courseid);
        $courseStmt->execute();
        $courseStmt->bind_result($courseName);
        $courseStmt->fetch();
        $courseStmt->close();

        $courseNameUpper = strtoupper(trim($courseName ?? ''));
        $isGenEd = $courseNameUpper === 'GENERAL EDUCATION';
        $isProfEd = $courseNameUpper === 'PROFESSIONAL EDUCATION';

        // For BEED (programid 2) or BSED (programid 1) with GenEd/ProfEd, force 'None' specialization
        if ($programid == 2 || ($programid == 1 && ($isGenEd || $isProfEd))) {
            $noneStmt = $conn->prepare("SELECT specializationid FROM specialization WHERE programid = ? AND LOWER(TRIM(specialization_name)) = 'none' LIMIT 1");
            $noneStmt->bind_param("i", $programid);
            $noneStmt->execute();
            $noneStmt->bind_result($noneSpecId);
            if ($noneStmt->fetch()) {
                $specializationid = $noneSpecId;
            }
            $noneStmt->close();
        }

        // If specialization still not set, pick a default one for the program
        if (!$specializationid) {
            $stmt = $conn->prepare("SELECT specializationid FROM specialization WHERE programid = ? LIMIT 1");
            $stmt->bind_param("i", $programid);
            $stmt->execute();
            $stmt->bind_result($spec_found);
            if ($stmt->fetch()) {
                $specializationid = $spec_found;
            }
            $stmt->close();
        }

        try {
            $stmt = $conn->prepare("INSERT INTO user_course (courseid, specializationid, facultyid) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $courseid, $specializationid, $facultyid);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Faculty assigned successfully.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Update an existing assignment (user_course)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_assignment') {
        $usercourseid = intval($_POST['usercourseid'] ?? 0);
        $facultyid = intval($_POST['facultyid'] ?? 0);
        $courseid = intval($_POST['courseid'] ?? 0);
        $specializationid = intval($_POST['specializationid'] ?? 0);

        if (!$usercourseid || !$facultyid || !$courseid) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
            exit;
        }

        // Get course name and program from specializationid to validate
        $courseStmt = $conn->prepare("SELECT course_name FROM course WHERE courseid = ?");
        $courseStmt->bind_param("i", $courseid);
        $courseStmt->execute();
        $courseStmt->bind_result($courseName);
        $courseStmt->fetch();
        $courseStmt->close();

        // Get programid from specialization
        $specStmt = $conn->prepare("SELECT programid FROM specialization WHERE specializationid = ?");
        $specStmt->bind_param("i", $specializationid);
        $specStmt->execute();
        $specStmt->bind_result($programid);
        $specStmt->fetch();
        $specStmt->close();

        $courseNameUpper = strtoupper(trim($courseName ?? ''));
        $isGenEd = $courseNameUpper === 'GENERAL EDUCATION';
        $isProfEd = $courseNameUpper === 'PROFESSIONAL EDUCATION';

        // For BEED (programid 2) or BSED (programid 1) with GenEd/ProfEd, force 'None' specialization
        if ($programid && ($programid == 2 || ($programid == 1 && ($isGenEd || $isProfEd)))) {
            $noneStmt = $conn->prepare("SELECT specializationid FROM specialization WHERE programid = ? AND LOWER(TRIM(specialization_name)) = 'none' LIMIT 1");
            $noneStmt->bind_param("i", $programid);
            $noneStmt->execute();
            $noneStmt->bind_result($noneSpecId);
            if ($noneStmt->fetch()) {
                $specializationid = $noneSpecId;
            }
            $noneStmt->close();
        }

        try {
            $stmt = $conn->prepare("UPDATE user_course SET facultyid = ?, courseid = ?, specializationid = ? WHERE usercourseid = ?");
            $stmt->bind_param("iiii", $facultyid, $courseid, $specializationid, $usercourseid);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Assignment updated.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Unassign (delete user_course)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'unassign') {
        $usercourseid = intval($_POST['usercourseid'] ?? 0);
        if (!$usercourseid) {
            echo json_encode(['success' => false, 'message' => 'Missing usercourseid.']);
            exit;
        }
        try {
            $stmt = $conn->prepare("DELETE FROM user_course WHERE usercourseid = ?");
            $stmt->bind_param("i", $usercourseid);
            $stmt->execute();
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Assignment removed.']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
?>