<?php
// Ensure database exists
if (!isset($conn) || !$conn) {
    require_once __DIR__ . '../../db_connect.php';
}

$allClasses = [];

if (!$conn) {
    return; // stop silently if no connection
}

// Get classes
$classQuery = "SELECT DISTINCT 
                    cl.classlistid, cl.classname, cl.usercourseid, 
                    cl.classcode, cl.academicyear,
                    c.course_name, uc.facultyid as class_facultyid,
                    f_class.fname as class_faculty_fname, 
                    f_class.lname as class_faculty_lname,
                    f_class.mi as class_faculty_mi
               FROM class_list cl
               INNER JOIN user_course uc ON cl.usercourseid = uc.usercourseid  
               INNER JOIN course c ON uc.courseid = c.courseid
               LEFT JOIN faculty f_class ON uc.facultyid = f_class.facultyid
               WHERE cl.status = 'active'
               ORDER BY cl.classname";

$classResult = $conn->query($classQuery);

if ($classResult && $classResult->num_rows > 0) {

    while ($row = $classResult->fetch_assoc()) {

        $classId = $row['classlistid'];
        $userCourseId = $row['usercourseid'];
        $facultyId = $row['class_facultyid'];

        // Build faculty name
        $facultyName = '';
        if (!empty($row['class_faculty_fname'])) {
            $facultyName = $row['class_faculty_fname'];
            if (!empty($row['class_faculty_mi'])) {
                $facultyName .= ' ' . $row['class_faculty_mi'] . '.';
            }
            $facultyName .= ' ' . $row['class_faculty_lname'];
        }

        // Store class
        $allClasses[$classId] = [
            'classlistid' => $row['classlistid'],
            'classname' => $row['classname'],
            'usercourseid' => $row['usercourseid'],
            'classcode' => $row['classcode'],
            'academicyear' => $row['academicyear'],
            'course_name' => $row['course_name'],
            'faculty_name' => $facultyName,
            'materials' => []
        ];

        // Skip if no faculty
        if (!$facultyId) {
            continue;
        }

        // Get materials
        $materialsQuery = "SELECT 
                                reviewerid, reviewertitle, description, status,
                                date_uploaded, date_modified, comments, visibleto
                           FROM reviewer
                           WHERE facultyid = ?
                           AND usercourseid = ?
                           ORDER BY date_modified DESC, date_uploaded DESC";

        $stmt = $conn->prepare($materialsQuery);
        $stmt->bind_param("ii", $facultyId, $userCourseId);
        $stmt->execute();
        $materials = $stmt->get_result();

        while ($m = $materials->fetch_assoc()) {
            $date = $m['date_modified'] ?: $m['date_uploaded'];

            $allClasses[$classId]['materials'][] = [
                'reviewerid' => $m['reviewerid'],
                'title' => $m['reviewertitle'],
                'description' => $m['description'],
                'date' => $date,
                'status' => $m['status'],
                'comments' => $m['comments'],
                'visibleto' => $m['visibleto']
            ];
        }

        $stmt->close();
    }
}
?>
