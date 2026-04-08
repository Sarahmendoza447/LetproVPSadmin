<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../process_login.php');
        exit();
    }
    
    // Import database connection - updated path
    require_once '../db_connect.php';
    
    // Get the admin ID
    $adminId = $_SESSION['admin_id'];
    
    // Get all user courses (admin can see everything)
    $userCourses = [];
    
    if ($conn) {
       
        $query = "SELECT DISTINCT c.courseid, c.course_name, s.specializationid, 
                 s.specialization_name, p.programid, p.program_name,
                 MIN(uc.usercourseid) as usercourseid
                 FROM user_course uc
                 JOIN course c ON uc.courseid = c.courseid
                 LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                 LEFT JOIN program p ON s.programid = p.programid
                 GROUP BY c.courseid, s.specializationid";
                 
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $userCourses[] = $row;
            }
            $stmt->close();
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Faculty Subjects - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/Admin_Exams.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php
                        $adminName = '';
                        if (isset($_SESSION['admin_accountid'])) {
                            $accountid = $_SESSION['admin_accountid'];
                            $stmt = $conn->prepare("SELECT fname, mi, lname FROM admin WHERE accountid = ?");
                            $stmt->bind_param("i", $accountid);
                            $stmt->execute();
                            $stmt->bind_result($fname, $mi, $lname);
                            if ($stmt->fetch()) {
                                $miFormatted = $mi ? $mi . '.' : '';
                                $adminName = htmlspecialchars(trim($fname . ' ' . $miFormatted . ' ' . $lname));
                            }
                            $stmt->close();
                        }
                        echo $adminName;
                    ?>
                </div>

            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link active" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                            <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownDashboard" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-gear"></i>
                                <span class="ms-2">Settings</span>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="settingsDropdownDashboard" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Exams</div>
            </div>
        </div>
            
        <div class="course-container">
                <?php if (count($userCourses) > 0): ?>
                    <?php foreach ($userCourses as $course): ?>
                        <?php 
                            $urlParams = 'courseid=' . urlencode($course['courseid']);
                            if (!empty($course['specializationid'])) {
                                $urlParams .= '&specializationid=' . urlencode($course['specializationid']);
                            }
                        ?>
                        <div class="course-card" onclick="window.location.href='Exam_module/view_exam/Admin_Exams.php?<?php echo $urlParams; ?>'">
                            <div class="card-image-container">
                                <img class="card-image" src="../assets/images/specialization.png">
                            </div>
                            <div class="card-content">
                                <div class="course-name">
                                    <?php echo htmlspecialchars($course['course_name']); ?>
                                </div>
                                <?php if (!empty($course['specialization_name'])): ?>
                                <div class="specialization-name">
                                    <?php echo htmlspecialchars($course['specialization_name']); ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($course['program_name'])): ?>
                                <div class="program-name">
                                    <?php echo htmlspecialchars($course['program_name']); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-courses">
                        <i class="bi bi-exclamation-circle"></i> You don't have any courses assigned. Please contact an administrator.
                    </div>
                <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
</body>
</html>
