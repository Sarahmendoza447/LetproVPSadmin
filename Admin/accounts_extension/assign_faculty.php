<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../index.php');
        exit();
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <style>
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 20px 60px 0 60px;
            background: #fff;
            height: 100vh;
            overflow: auto;
        }

        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px; /* Reduced from 36px */
            background: #fff;
        }

        .materials-title-card {
            background: #fff;
            border: 5px solid #03324a;
            border-radius: 10px;
            padding: 15px 450px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .materials-title {
            font-size: 1.5rem;
            font-weight: 500;
            color: var(--primary-color);
            letter-spacing: 0.5px;
            text-align: center;
            margin: 0;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px;
            padding: 0 20px; 
        }

        .material-card {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 20px;
            position: relative;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .material-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .material-title {
            font-size: 1.1rem;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-weight: 500;
        }

        .material-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .material-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: #888;
        }

        .material-dots {
            position: absolute;
            top: 15px;
            right: 15px;
            cursor: pointer;
            color: #666;
        }

        .material-dots:hover {
            color: var(--primary-color);
        }

        @media (max-width: 1200px) {
            .main-content {
                padding: 32px 10px 0 10px;
            }
            .materials-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 991.98px) {
            .sidebar {
                width: 70px;
                min-width: 70px;
                padding: 0;
            }

            .sidebar-upper, 
            .sidebar-lower {
                border-radius: 0;
                box-shadow: none;
            }

            .sidebar .profile-section,
            .sidebar .divider {
                display: none;
            }

            .sidebar .logo img,
            .sidebar .nav-section-title,
            .sidebar .logout span {
                display: none;
            }

            .sidebar .nav-link {
                justify-content: center;
                padding: 18px 0;
                border-radius: 30px;
                font-size: 1.3rem;
            }

            .main-content {
                margin-left: 70px;
                padding: 24px 4px 0 4px;
            }
            .materials-header {
                width: 90%;
                padding: 15px;
            }
            .materials-title {
                padding: 0 20px;
            }
        }

        @media (max-width: 767.98px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 10px 2px 0 2px;
            }
            .materials-actions {
                width: 100%;
                justify-content: space-between;
            }
            .action-button {
                flex: 1;
                justify-content: center;
            }
        }
    /* Add Faculty button style uses primary color */
    .add-faculty-btn:hover { transform: scale(1.08); box-shadow: 0 6px 20px rgba(3,50,74,0.32) !important; }
    .add-faculty-btn:focus { outline: none; box-shadow: 0 6px 20px rgba(3,50,74,0.32) !important; }
    /* Save button in Edit Assignment modal uses primary color */
    .save-assignment-btn { background: var(--primary-color,#03324a); border-color: var(--primary-color,#03324a); color: #ffffff; }
    .save-assignment-btn:hover, .save-assignment-btn:focus { filter: brightness(0.92); color: #ffffff; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php
                      
                        require_once '../../db_connect.php';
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
                <a class="nav-link" href="../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link active" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownAssignFaculty" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownAssignFaculty" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i> FAQ</a></li>
                            <li><a class="dropdown-item" href="../backup/backup.php"><i class="bi bi-hdd me-2"></i> Backup</a></li>
                            <li><a class="dropdown-item" href="../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card d-flex align-items-center" style="position:relative;">
                <a href="../Accounts.php" style="color:#03324a;text-decoration:none;font-size:1.7rem;position:absolute;left:20px;top:50%;transform:translateY(-50%);">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="materials-title w-100 text-center">Add Faculty</div>
            </div>
        </div>
        
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn btn-primary rounded-circle shadow add-faculty-btn" data-bs-toggle="modal" data-bs-target="#facultyModal" style="background:var(--primary-color,#03324a);border:none;width:60px;height:60px;transition:all 0.18s ease;">
                <i class="bi bi-plus" style="font-size:24px;color:white;"></i>
            </button>
        </div>

        <!-- Note: 'Add Faculty' initial modal removed — we now assign existing faculty via dropdown -->
        <!-- Faculty Step -->
        <div class="modal fade" id="facultyModal" tabindex="-1" aria-labelledby="facultyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 12px;">
                    <div class="modal-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <button type="button" class="btn btn-link p-0 me-2" id="backToAddFaculty" style="font-size: 1.5rem; color: #002b41;">
                                <i class="bi bi-arrow-left"></i>
                            </button>
                            <h2 class="text-center flex-grow-1 mb-0" style="font-size: 20px; font-weight: bold;">Assign Faculty</h2>
                        </div>
                        <form id="facultyForm">
                            <div class="form-group mb-3">
                                <label for="facultySelect" class="form-label" style="font-size: 14px;">Select Faculty</label>
                                <select class="form-select" id="facultySelect" name="facultyid" required style="border: none; border-radius: 10px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); font-size: 14px;">
                                    <option value="">Select Faculty</option>
                                    <?php
                                        // Fetch existing faculty with account emails
                                        // Only include faculty whose institution mentions BatStateU
                                        $facResult = $conn->query("SELECT f.facultyid, f.lname, f.fname, f.mi, a.email FROM faculty f LEFT JOIN account a ON f.accountid = a.accountid WHERE f.institution LIKE '%BatStateU%' ORDER BY f.lname, f.fname");
                                        if ($facResult && $facResult->num_rows > 0) {
                                            while ($fac = $facResult->fetch_assoc()) {
                                                $lname = htmlspecialchars($fac['lname']);
                                                $fname = htmlspecialchars($fac['fname']);
                                                $mi = $fac['mi'] ? ' ' . htmlspecialchars($fac['mi']) . '.' : '';
                                                $display = $lname . ', ' . $fname . $mi . ' (' . htmlspecialchars($fac['email']) . ')';
                                                echo '<option value="' . htmlspecialchars($fac['facultyid']) . '">' . $display . '</option>';
                                            }
                                        } else {
                                            echo '<option value="">No faculty available</option>';
                                        }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="program" class="form-label" style="font-size: 14px;">Program</label>
                                <select class="form-select" id="program" name="programid" required style="border: none; border-radius: 10px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); font-size: 14px;">
                                    <option value="">Select Program</option>
                                    <?php
                                        $progResult = $conn->query("SELECT programid, program_name FROM program ORDER BY program_name");
                                        if ($progResult && $progResult->num_rows > 0) {
                                            while ($prog = $progResult->fetch_assoc()) {
                                                echo '<option value="' . htmlspecialchars($prog['programid']) . '" data-programname="' . htmlspecialchars($prog['program_name']) . '">' . htmlspecialchars($prog['program_name']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label for="course" class="form-label" style="font-size: 14px;">Course</label>
                                <select class="form-select" id="course" name="courseid" required style="border: none; border-radius: 10px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); font-size: 14px;">
                                    <option value="">Select Course</option>
                                    <?php
                                        $courseResult = $conn->query("SELECT courseid, course_name FROM course ORDER BY course_name");
                                        if ($courseResult && $courseResult->num_rows > 0) {
                                            while ($course = $courseResult->fetch_assoc()) {
                                                echo '<option value="' . htmlspecialchars($course['courseid']) . '" data-coursename="' . htmlspecialchars($course['course_name']) . '">' . htmlspecialchars($course['course_name']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group mb-4">
                                <label for="specialization" class="form-label" style="font-size: 14px;">Specialization</label>
                                <select class="form-select" id="specialization" name="specializationid" required style="border: none; border-radius: 10px; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); font-size: 14px;">
                                    <option value="">Select Specialization</option>
                                    <?php
                                        // Load ALL specializations including 'None' options
                                        $specResult = $conn->query("SELECT specializationid, specialization_name, programid FROM specialization ORDER BY CASE WHEN LOWER(TRIM(specialization_name)) = 'none' THEN 1 ELSE 0 END, specialization_name");
                                        if ($specResult && $specResult->num_rows > 0) {
                                            while ($spec = $specResult->fetch_assoc()) {
                                                $isNone = strtolower(trim($spec['specialization_name'])) === 'none';
                                                $displayStyle = $isNone ? 'display:none;' : '';
                                                echo '<option value="' . htmlspecialchars($spec['specializationid']) . '" data-programid="' . htmlspecialchars($spec['programid']) . '" data-is-none="' . ($isNone ? '1' : '0') . '" style="' . $displayStyle . '">' . htmlspecialchars($spec['specialization_name']) . '</option>';
                                            }
                                        }
                                    ?>
                                </select>
                            </div>

                            <button type="submit" class="btn w-100" style="background-color: #002b41; color: white; border: none; border-radius: 6px; font-size: 14px;">Assign</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Faculty Assignment -->
        <div class="table-responsive mt-4">
            <table class="table table-bordered table-hover align-middle">
                <thead style="background-color: #f2f2f2;">
                    <tr>
                        <th>Teacher</th>
                        <th>Program</th>
                        <th>Course</th>
                        <th>Specialization</th>
                    </tr>
                </thead>
                <tbody>
                <?php
              
                    $sql = "SELECT 
                                uc.usercourseid,
                                uc.courseid AS uc_courseid,
                                uc.specializationid AS uc_specializationid,
                                uc.facultyid AS uc_facultyid,
                                p.programid AS uc_programid,
                                p.program_name,
                                s.specialization_name,
                                c.course_name,
                                f.lname AS f_lname, f.fname AS f_fname, f.mi AS f_mi
                            FROM user_course uc
                            LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                            LEFT JOIN program p ON s.programid = p.programid
                            LEFT JOIN faculty f ON uc.facultyid = f.facultyid
                            LEFT JOIN course c ON uc.courseid = c.courseid
                            ORDER BY f.lname ASC, f.fname ASC, p.program_name, c.course_name";
                    
                    $result = $conn->query($sql);
                    if ($result && $result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            
                            $lname = $row['f_lname'];
                            $fname = $row['f_fname'];
                            $mi = $row['f_mi'];
                            $teacher_name = '';
                            if ($lname || $fname) {
                                $teacher_name = ucfirst(strtolower($lname)) . ', ' . ucfirst(strtolower($fname));
                                if ($mi) {
                                    $teacher_name .= ' ' . strtoupper($mi) . '.';
                                }
                            } else {
                                $teacher_name = 'Not Assigned';
                            }
                            // Attach data attributes so rows can be clicked for edit/unassign
                            $ucid = htmlspecialchars($row['usercourseid']);
                            $row_facultyid = htmlspecialchars($row['uc_facultyid'] ?? '');
                            $row_courseid = htmlspecialchars($row['uc_courseid'] ?? '');
                            $row_specid = htmlspecialchars($row['uc_specializationid'] ?? '');
                            $row_programid = htmlspecialchars($row['uc_programid'] ?? '');

                            echo "<tr class=\"assignment-row\" data-usercourseid=\"{$ucid}\" data-facultyid=\"{$row_facultyid}\" data-courseid=\"{$row_courseid}\" data-specializationid=\"{$row_specid}\" data-programid=\"{$row_programid}\">\n"
                                . "<td>" . htmlspecialchars($teacher_name) . "</td>\n"
                                . "<td>" . htmlspecialchars($row['program_name'] ?? 'N/A') . "</td>\n"
                                . "<td>" . htmlspecialchars($row['course_name'] ?? 'N/A') . "</td>\n"
                                . "<td>" . htmlspecialchars($row['specialization_name'] ?? 'N/A') . "</td>\n"
                                . "</tr>";
                        }
                    } else {
                        echo '<tr><td colspan="4" class="text-center">No assignments found.</td></tr>';
                    }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/theme.js"></script>
    <script>
        // Step 1: (previous two-step flow removed) If next button exists, wire it to open the faculty modal
        var nextBtn = document.getElementById('nextToAssignFaculty');
        if (nextBtn) {
            nextBtn.addEventListener('click', function() {
                var facultyModal = new bootstrap.Modal(document.getElementById('facultyModal'));
                facultyModal.show();
            });
        }

        // Step 2: Back button logic (only if the back button exists)
        var backBtn = document.getElementById('backToAddFaculty');
        if (backBtn) {
            backBtn.addEventListener('click', function() {
                var facultyModal = bootstrap.Modal.getInstance(document.getElementById('facultyModal'));
                if (facultyModal) facultyModal.hide();
                // If addFacultyModal exists, show it; otherwise do nothing
                var addModalEl = document.getElementById('addFacultyModal');
                if (addModalEl) {
                    var addFacultyModal = new bootstrap.Modal(addModalEl);
                    addFacultyModal.show();
                }
            });
        }

        // Filter specializations and courses based on selected program and disable if BEED or BSED+GenEd/ProfEd
        function updateSpecializationAndCourses() {
            var programSelect = document.getElementById('program');
            var programId = programSelect.value;
            var programName = programSelect.options[programSelect.selectedIndex].getAttribute('data-programname');
            var specializationSelect = document.getElementById('specialization');
            var specializationOptions = specializationSelect.querySelectorAll('option[data-programid]');
            var courseSelect = document.getElementById('course');
            var courseOptions = courseSelect.querySelectorAll('option[data-coursename]');
            specializationSelect.value = "";
            // Don't reset courseSelect.value here to avoid breaking course change event

            // Specialization logic
            var courseName = '';
            if (courseSelect.selectedIndex > 0) {
                courseName = courseSelect.options[courseSelect.selectedIndex].getAttribute('data-coursename');
            }
            var isBEED = programName && programName.trim().toUpperCase() === 'BEED';
            var isBSED = programName && programName.trim().toUpperCase() === 'BSED';
            var isGenEd = courseName && courseName.trim().toUpperCase() === 'GENERAL EDUCATION';
            var isProfEd = courseName && courseName.trim().toUpperCase() === 'PROFESSIONAL EDUCATION';

            if (isBEED) {
                specializationSelect.disabled = true;
                // Auto-select 'None' specialization for BEED (programid 2)
                var noneOption = Array.from(specializationOptions).find(opt => 
                    opt.getAttribute('data-programid') === '2' && opt.getAttribute('data-is-none') === '1'
                );
                if (noneOption) specializationSelect.value = noneOption.value;
            } else if (isBSED && (isGenEd || isProfEd)) {
                specializationSelect.disabled = true;
                // Auto-select 'None' specialization for BSED (programid 1)
                var noneOption = Array.from(specializationOptions).find(opt => 
                    opt.getAttribute('data-programid') === '1' && opt.getAttribute('data-is-none') === '1'
                );
                if (noneOption) specializationSelect.value = noneOption.value;
            } else {
                specializationSelect.disabled = false;
            }
            specializationOptions.forEach(function(option) {
                var isNone = option.getAttribute('data-is-none') === '1';
                if (isNone) {
                    // Keep 'None' options hidden from user selection
                    option.style.display = 'none';
                } else if (!programId || option.getAttribute('data-programid') === programId) {
                    option.style.display = '';
                } else {
                    option.style.display = 'none';
                }
            });

            // Course logic: if BEED, only show Professional Education and General Education
            courseOptions.forEach(function(option) {
                var cName = option.getAttribute('data-coursename');
                if (isBEED) {
                    if (
                        cName &&
                        (
                            cName.trim().toUpperCase() === 'PROFESSIONAL EDUCATION' ||
                            cName.trim().toUpperCase() === 'GENERAL EDUCATION'
                        )
                    ) {
                        option.style.display = '';
                    } else {
                        option.style.display = 'none';
                    }
                } else {
                    // Show all courses for other programs
                    option.style.display = '';
                }
            });
        }
        document.getElementById('program').addEventListener('change', function() {
            updateSpecializationAndCourses();
        });
        document.getElementById('course').addEventListener('change', function() {
            updateSpecializationAndCourses();
        });

        // Handle form submission — assign existing faculty to selected program/course/specialization
        document.getElementById('facultyForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const facultyid = document.getElementById('facultySelect').value;
            const programid = document.getElementById('program').value;
            const specializationid = document.getElementById('specialization').value;
            const courseid = document.getElementById('course').value;

            if (!facultyid || !programid || !courseid || (!document.getElementById('specialization').disabled && !specializationid)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Missing Fields',
                    text: 'Please select faculty, program, course, and specialization (if applicable).',
                    confirmButtonColor: '#002b41'
                });
                return;
            }

            const formData = new FormData();
            formData.append('facultyid', facultyid);
            formData.append('programid', programid);
            formData.append('specializationid', specializationid);
            formData.append('courseid', courseid);
            formData.append('action', 'assign_existing_faculty');

            fetch('../accounts_backend/add_faculty_backend.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: data.message,
                        confirmButtonColor: '#002b41'
                    }).then(() => {
                        bootstrap.Modal.getInstance(document.getElementById('facultyModal')).hide();
                        document.getElementById('facultyForm').reset();
                        document.getElementById('specialization').innerHTML = '<option value="">Select Specialization</option>';
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message,
                        confirmButtonColor: '#002b41'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred while assigning faculty.',
                    confirmButtonColor: '#002b41'
                });
            });
        });

        // Reset addFacultyForm when its modal exists and is closed
        var addFacultyModalEl = document.getElementById('addFacultyModal');
        if (addFacultyModalEl) {
            addFacultyModalEl.addEventListener('hidden.bs.modal', function (e) {
                if (!document.getElementById('facultyModal').classList.contains('show')) {
                    var af = document.getElementById('addFacultyForm');
                    if (af) af.reset();
                }
            });
        }
        document.getElementById('facultyModal').addEventListener('hidden.bs.modal', function (e) {
            // Only reset if both modals are closed (not just switching)
            if (!document.getElementById('addFacultyModal').classList.contains('show')) {
                document.getElementById('facultyForm').reset();
                document.getElementById('specialization').innerHTML = '<option value="">Select Specialization</option>';
            }
        });

            // --- Edit / Unassign Assignment Modal Handling ---
            // Create Edit modal HTML and append to body
            (function(){
                var editModalHtml = `
                <div class="modal fade" id="editAssignmentModal" tabindex="-1" aria-labelledby="editAssignmentLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content" style="border-radius:12px;">
                            <div class="modal-body p-4">
                                <h5 class="mb-3">Edit Assignment</h5>
                                <form id="editAssignmentForm">
                                    <input type="hidden" id="edit_usercourseid" name="usercourseid">
                                    <div class="mb-2">
                                        <label class="form-label">Faculty</label>
                                        <select class="form-select" id="edit_facultySelect" name="facultyid" required>
                                            <option value="">Select Faculty</option>
                                            <?php
                                                // Reuse same faculty list for edit modal
                                                $facResult2 = $conn->query("SELECT f.facultyid, f.lname, f.fname, f.mi, a.email FROM faculty f LEFT JOIN account a ON f.accountid = a.accountid WHERE f.institution LIKE '%BatStateU%' ORDER BY f.lname, f.fname");
                                                if ($facResult2 && $facResult2->num_rows > 0) {
                                                    while ($fac2 = $facResult2->fetch_assoc()) {
                                                        $lname2 = htmlspecialchars($fac2['lname']);
                                                        $fname2 = htmlspecialchars($fac2['fname']);
                                                        $mi2 = $fac2['mi'] ? ' ' . htmlspecialchars($fac2['mi']) . '.' : '';
                                                        $display2 = $lname2 . ', ' . $fname2 . $mi2 . ' (' . htmlspecialchars($fac2['email']) . ')';
                                                        echo '<option value="' . htmlspecialchars($fac2['facultyid']) . '">' . $display2 . '</option>';
                                                    }
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Program</label>
                                        <select class="form-select" id="edit_program" name="programid" required>
                                            <option value="">Select Program</option>
                                            <?php
                                                $progResult2 = $conn->query("SELECT programid, program_name FROM program ORDER BY program_name");
                                                if ($progResult2 && $progResult2->num_rows > 0) {
                                                    while ($prog2 = $progResult2->fetch_assoc()) {
                                                        echo '<option value="' . htmlspecialchars($prog2['programid']) . '" data-programname="' . htmlspecialchars($prog2['program_name']) . '">' . htmlspecialchars($prog2['program_name']) . '</option>';
                                                    }
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Course</label>
                                        <select class="form-select" id="edit_course" name="courseid" required>
                                            <option value="">Select Course</option>
                                            <?php
                                                $courseResult2 = $conn->query("SELECT courseid, course_name FROM course ORDER BY course_name");
                                                if ($courseResult2 && $courseResult2->num_rows > 0) {
                                                    while ($course2 = $courseResult2->fetch_assoc()) {
                                                        echo '<option value="' . htmlspecialchars($course2['courseid']) . '" data-coursename="' . htmlspecialchars($course2['course_name']) . '">' . htmlspecialchars($course2['course_name']) . '</option>';
                                                    }
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Specialization</label>
                                        <select class="form-select" id="edit_specialization" name="specializationid">
                                            <option value="">Select Specialization</option>
                                            <?php
                                                // Load ALL specializations including 'None' for edit modal
                                                $specResult2 = $conn->query("SELECT specializationid, specialization_name, programid FROM specialization ORDER BY CASE WHEN LOWER(TRIM(specialization_name)) = 'none' THEN 1 ELSE 0 END, specialization_name");
                                                if ($specResult2 && $specResult2->num_rows > 0) {
                                                    while ($spec2 = $specResult2->fetch_assoc()) {
                                                        $isNone = strtolower(trim($spec2['specialization_name'])) === 'none';
                                                        $displayStyle = $isNone ? 'display:none;' : '';
                                                        echo '<option value="' . htmlspecialchars($spec2['specializationid']) . '" data-programid="' . htmlspecialchars($spec2['programid']) . '" data-is-none="' . ($isNone ? '1' : '0') . '" style="' . $displayStyle . '">' . htmlspecialchars($spec2['specialization_name']) . '</option>';
                                                    }
                                                }
                                            ?>
                                        </select>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn save-assignment-btn flex-grow-1">Save</button>
                                        <button type="button" id="unassignBtn" class="btn btn-outline-danger">Unassign</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>`;
                var div = document.createElement('div');
                div.innerHTML = editModalHtml;
                document.body.appendChild(div);
            })();

            // Helper: update edit modal specialization and course options based on selected program/course
            function updateEditSpecializationAndCourses(preselectCourseId, preselectSpecId) {
                var programSelect = document.getElementById('edit_program');
                var programId = programSelect.value;
                var programName = programSelect.options[programSelect.selectedIndex] ? programSelect.options[programSelect.selectedIndex].getAttribute('data-programname') : '';
                var specializationSelect = document.getElementById('edit_specialization');
                var specializationOptions = specializationSelect.querySelectorAll('option[data-programid]');
                var courseSelect = document.getElementById('edit_course');
                var courseOptions = courseSelect.querySelectorAll('option[data-coursename]');

                // Reset specialization selection, then show/hide based on program
                specializationSelect.value = '';

                var courseName = '';
                if (courseSelect.selectedIndex > 0) {
                    courseName = courseSelect.options[courseSelect.selectedIndex].getAttribute('data-coursename');
                }
                var isBEED = programName && programName.trim().toUpperCase() === 'BEED';
                var isBSED = programName && programName.trim().toUpperCase() === 'BSED';
                var isGenEd = courseName && courseName.trim().toUpperCase() === 'GENERAL EDUCATION';
                var isProfEd = courseName && courseName.trim().toUpperCase() === 'PROFESSIONAL EDUCATION';

                if (isBEED) {
                    specializationSelect.disabled = true;
                    // Auto-select 'None' specialization for BEED (programid 2)
                    var noneOption = Array.from(specializationOptions).find(opt => 
                        opt.getAttribute('data-programid') === '2' && opt.getAttribute('data-is-none') === '1'
                    );
                    if (noneOption) specializationSelect.value = noneOption.value;
                } else if (isBSED && (isGenEd || isProfEd)) {
                    specializationSelect.disabled = true;
                    // Auto-select 'None' specialization for BSED (programid 1)
                    var noneOption = Array.from(specializationOptions).find(opt => 
                        opt.getAttribute('data-programid') === '1' && opt.getAttribute('data-is-none') === '1'
                    );
                    if (noneOption) specializationSelect.value = noneOption.value;
                } else {
                    specializationSelect.disabled = false;
                }

                specializationOptions.forEach(function(option) {
                    var isNone = option.getAttribute('data-is-none') === '1';
                    if (isNone) {
                        // Keep 'None' options hidden from user selection
                        option.style.display = 'none';
                    } else if (!programId || option.getAttribute('data-programid') === programId) {
                        option.style.display = '';
                    } else {
                        option.style.display = 'none';
                    }
                });

                // Course logic: if BEED, only show Professional Education and General Education
                courseOptions.forEach(function(option) {
                    var cName = option.getAttribute('data-coursename');
                    if (isBEED) {
                        if (
                            cName &&
                            (
                                cName.trim().toUpperCase() === 'PROFESSIONAL EDUCATION' ||
                                cName.trim().toUpperCase() === 'GENERAL EDUCATION'
                            )
                        ) {
                            option.style.display = '';
                        } else {
                            option.style.display = 'none';
                        }
                    } else {
                        option.style.display = '';
                    }
                });

                // Preselect course and specialization after filtering
                if (preselectCourseId) {
                    courseSelect.value = preselectCourseId;
                }
                if (preselectSpecId && !specializationSelect.disabled) {
                    specializationSelect.value = preselectSpecId;
                }
            }

            // Wire edit modal select change events
            var editProg = document.getElementById('edit_program');
            if (editProg) editProg.addEventListener('change', function(){ updateEditSpecializationAndCourses(); });
            var editCourseSel = document.getElementById('edit_course');
            if (editCourseSel) editCourseSel.addEventListener('change', function(){ updateEditSpecializationAndCourses(); });

            // Row click opens edit modal (preselect program, then filter and set course/spec)
            document.querySelectorAll('.assignment-row').forEach(function(row){
                row.style.cursor = 'pointer';
                row.addEventListener('click', function(){
                    var usercourseid = row.getAttribute('data-usercourseid');
                    var facultyid = row.getAttribute('data-facultyid') || '';
                    var courseid = row.getAttribute('data-courseid') || '';
                    var specializationid = row.getAttribute('data-specializationid') || '';
                    var programid = row.getAttribute('data-programid') || '';

                    document.getElementById('edit_usercourseid').value = usercourseid;
                    if (document.getElementById('edit_facultySelect')) document.getElementById('edit_facultySelect').value = facultyid;

                    if (document.getElementById('edit_program')) {
                        document.getElementById('edit_program').value = programid;
                        // Now filter course/spec options and then preselect values
                        updateEditSpecializationAndCourses(courseid, specializationid);
                    } else {
                        if (document.getElementById('edit_course')) document.getElementById('edit_course').value = courseid;
                        if (document.getElementById('edit_specialization')) document.getElementById('edit_specialization').value = specializationid;
                    }

                    var em = new bootstrap.Modal(document.getElementById('editAssignmentModal'));
                    em.show();
                });
            });

            // Submit edit form -> update_assignment
            document.addEventListener('submit', function(e){
                if (e.target && e.target.id === 'editAssignmentForm') {
                    e.preventDefault();
                    var usercourseid = document.getElementById('edit_usercourseid').value;
                    var facultyid = document.getElementById('edit_facultySelect').value;
                    var programid = document.getElementById('edit_program').value;
                    var courseid = document.getElementById('edit_course').value;
                    var specializationid = document.getElementById('edit_specialization').value;

                    if (!usercourseid || !facultyid || !courseid) {
                        Swal.fire({icon:'warning', title:'Missing fields', text:'Faculty and course are required.' , confirmButtonColor: '#002b41'});
                        return;
                    }

                    var fd = new FormData();
                    fd.append('action','update_assignment');
                    fd.append('usercourseid', usercourseid);
                    fd.append('facultyid', facultyid);
                    fd.append('courseid', courseid);
                    fd.append('specializationid', specializationid);

                    fetch('../accounts_backend/add_faculty_backend.php',{method:'POST', body:fd})
                    .then(r=>r.json())
                    .then(data=>{
                        if (data.success) {
                            Swal.fire({icon:'success', title:'Saved', text:data.message, confirmButtonColor:'#002b41'}).then(()=>location.reload());
                        } else {
                            Swal.fire({icon:'error', title:'Error', text:data.message, confirmButtonColor:'#002b41'});
                        }
                    }).catch(err=>{console.error(err); Swal.fire({icon:'error', title:'Error', text:'Network error', confirmButtonColor:'#002b41'});});
                }
            });

            // Unassign button
            document.addEventListener('click', function(e){
                if (e.target && e.target.id === 'unassignBtn') {
                    var usercourseid = document.getElementById('edit_usercourseid').value;
                    if (!usercourseid) return;
                    Swal.fire({
                        title: 'Unassign? ',
                        text: 'This will remove the assignment.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, unassign',
                        confirmButtonColor: '#d33'
                    }).then(function(res){
                        if (res.isConfirmed) {
                            var fd = new FormData();
                            fd.append('action','unassign');
                            fd.append('usercourseid', usercourseid);
                            fetch('../accounts_backend/add_faculty_backend.php',{method:'POST', body:fd})
                            .then(r=>r.json())
                            .then(data=>{
                                if (data.success) { Swal.fire({icon:'success', title:'Unassigned', text:data.message, confirmButtonColor:'#002b41'}).then(()=>location.reload()); }
                                else { Swal.fire({icon:'error', title:'Error', text:data.message, confirmButtonColor:'#002b41'}); }
                            }).catch(err=>{console.error(err); Swal.fire({icon:'error', title:'Error', text:'Network error', confirmButtonColor:'#002b41'});});
                        }
                    });
                }
            });
    </script>
</body>
</html>
