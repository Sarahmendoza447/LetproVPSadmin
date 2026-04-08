<?php
header('Content-Type: application/json');

// Ensure any uncaught exception or PHP error returns JSON so the client can handle it
set_exception_handler(function($e){
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Exception: ' . $e->getMessage()]);
    exit;
});
set_error_handler(function($errno, $errstr, $errfile, $errline){
    // Log non-fatal warnings/notices without terminating the script
    $nonfatal = E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED;
    if ($errno & $nonfatal) {
        return true; // prevent PHP internal handler from running
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => "PHP Error: $errstr"]);
    exit;
});

try {
    require_once '../../db_connect.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB connect failed: ' . $e->getMessage()]);
    exit;
}

if (!isset($conn) || !$conn) {
    echo json_encode(['success' => false, 'error' => 'Database connection unavailable']);
    exit;
}

$studentid = isset($_GET['studentid']) ? intval($_GET['studentid']) : 0;
if (!$studentid) {
    echo json_encode(['success' => false, 'error' => 'Missing studentid']);
    exit;
}

try {
    // Fetch student personal info joined with account
    $stmt = $conn->prepare("SELECT s.studentid, s.accountid, s.lname, s.fname, s.mi, s.sex, s.`sr-code`, s.courseid, s.specializationid, s.classlistid, a.acc_date, a.email, f.profile AS faculty_profile, s.profile AS student_profile, c.course_name, sp.specialization_name, p.program_name FROM student s LEFT JOIN account a ON s.accountid = a.accountid LEFT JOIN course c ON s.courseid = c.courseid LEFT JOIN specialization sp ON s.specializationid = sp.specializationid LEFT JOIN program p ON sp.programid = p.programid LEFT JOIN faculty f ON f.accountid = a.accountid WHERE s.studentid = ? LIMIT 1");
    $stmt->bind_param('i', $studentid);
    $stmt->execute();
    $res = $stmt->get_result();
    $student = null;
    if ($res && $res->num_rows > 0) {
        $student = $res->fetch_assoc();
    }
    $stmt->close();

    if (!$student) {
        echo json_encode(['success' => false, 'error' => 'Student not found']);
        exit;
    }

    // Determine profile: prefer student.profile, else faculty.profile (if migrated), else empty
    $profile = '';
    if (!empty($student['student_profile'])) $profile = $student['student_profile'];
    elseif (!empty($student['faculty_profile'])) $profile = $student['faculty_profile'];
    elseif (!empty($student['profile'])) $profile = $student['profile'];
    // Encode binary blob as base64 for safe JSON transport. Client expects base64 string.
    if ($profile !== '') {
        // If it's already binary data, base64_encode will produce a safe ASCII string.
        $student['profile'] = base64_encode($profile);
    } else {
        $student['profile'] = '';
    }

    // Fetch exam attempts for the student
    $stmt = $conn->prepare('SELECT a.attemptid, a.examid, a.score, a.total_items, a.percentage, a.attempt_date, e.exam_name FROM attempt a JOIN exam e ON a.examid = e.examid WHERE a.studentid = ? ORDER BY a.attempt_date DESC');
    $stmt->bind_param('i', $studentid);
    $stmt->execute();
    $result = $stmt->get_result();
    $attempts = [];
    while ($row = $result->fetch_assoc()) {
        // format date/time for display
        $dt = strtotime($row['attempt_date']);
        $row['date_formatted'] = date('M d, Y', $dt);
        $row['time_formatted'] = date('H:i', $dt);
        $attempts[] = $row;
    }
    $stmt->close();

    $out = ['success' => true, 'student' => $student, 'attempts' => $attempts];
    $json = json_encode($out);
    if ($json === false) {
        // Try sanitizing strings by removing invalid UTF-8 bytes
        function sanitize_for_json($data) {
            if (is_array($data)) {
                $ret = [];
                foreach ($data as $k => $v) $ret[$k] = sanitize_for_json($v);
                return $ret;
            } elseif (is_string($data)) {
                if (mb_check_encoding($data, 'UTF-8')) return $data;
                // try mb_convert_encoding if available (safest)
                if (function_exists('mb_convert_encoding')) {
                    $t = @mb_convert_encoding($data, 'UTF-8', 'auto');
                    if ($t !== false && mb_check_encoding($t, 'UTF-8')) return $t;
                }
                // try iconv fallback (suppress warnings)
                $t = @iconv('UTF-8', 'UTF-8//IGNORE', $data);
                if ($t !== false && mb_check_encoding($t, 'UTF-8')) return $t;
                // final fallback: strip invalid UTF-8 byte sequences (suppress warnings)
                $clean = @preg_replace('/[^\\x{0009}\\x{000A}\\x{000D}\\x{0020}-\\x{D7FF}\\x{E000}-\\x{FFFD}]+/u', '', $data);
                return $clean === null ? '' : $clean;
            } else {
                return $data;
            }
        }
        $out_sanitized = sanitize_for_json($out);
        $json = json_encode($out_sanitized, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
    echo $json;
    exit;
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
    exit;
}

?>