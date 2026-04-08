<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../process_login.php');
        exit();
    }
    
    // Import database connection
    require_once '../db_connect.php';
    
    // Get the admin ID
    $adminId = $_SESSION['admin_id'];
    
    // Get admin information
    $adminInfo = [];
    try {
        $stmt = $conn->prepare("SELECT fname, mi, lname FROM admin WHERE adminid = ?");
        $stmt->bind_param("i", $adminId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $adminInfo = $result->fetch_assoc();
        }
        $stmt->close();
    } catch (Exception $e) {
        // Handle error silently
    }
    
    // Fetch questions from question_bank table (admin sees all)
    $questions = [];
    
    if ($conn) {
        // Fetch all questions where examid is null (admin sees everything)
        $questionsQuery = "SELECT qb.*, t.topic_name 
                          FROM question_bank qb 
                          LEFT JOIN topic t ON qb.topicid = t.topicid 
                          ORDER BY qb.questionid DESC";
        
        $questionsStmt = $conn->prepare($questionsQuery);
        $questionsStmt->execute();
        $questionsResult = $questionsStmt->get_result();
        
        if ($questionsResult) {
            while ($row = $questionsResult->fetch_assoc()) {
                $questions[] = $row;
            }
            $questionsStmt->close();
        }
        }
        
        // Fetch all topics for the filter dropdown
        $topicsQuery = "SELECT * FROM topic ORDER BY topic_name ASC";
        $topicsResult = $conn->query($topicsQuery);
        $topics = [];
        
        if ($topicsResult) {
            while ($row = $topicsResult->fetch_assoc()) {
                $topics[] = $row;
            }
        }
        
        // Remove the exam fetch query and replace with improved user course query
        
        // Fetch all user courses (admin sees all)
        $userCoursesQuery = "SELECT DISTINCT c.courseid, c.course_name, s.specializationid, s.specialization_name, p.program_name,
                           MIN(uc.usercourseid) as usercourseid
                           FROM user_course uc
                           JOIN course c ON uc.courseid = c.courseid
                           LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                           LEFT JOIN program p ON s.programid = p.programid
                           GROUP BY c.courseid, c.course_name, s.specializationid, s.specialization_name, p.program_name
                           ORDER BY p.program_name, c.course_name ASC";
        $userCoursesStmt = $conn->prepare($userCoursesQuery);
        $userCoursesStmt->execute();
        $userCoursesResult = $userCoursesStmt->get_result();
        $userCourses = [];
        
        if ($userCoursesResult) {
            while ($row = $userCoursesResult->fetch_assoc()) {
                $userCourses[] = $row;
            }
            $userCoursesStmt->close();
        }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Question Bank - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="../assets/css/Admin_QuestionBank.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css">
    <script src="https://unpkg.com/mathlive"></script>
    
    <style>
        /* Enhanced Question Card Design */
        .question-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(3, 50, 74, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .question-card:hover {
            box-shadow: 0 6px 25px rgba(3, 50, 74, 0.12);
            transform: translateY(-2px);
            border-color: #dee2e6;
        }
        
        .question-header {
            margin-bottom: 20px;
            padding-top: 8px;
        }
        
        .question-meta {
            flex: 1;
            margin-right: 16px;
        }
        
        .question-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
        
        .edit-btn, .delete-btn {
            background: none;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 8px 12px;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        
        .edit-btn {
            color: #03324a;
        }
        
        .delete-btn {
            color: #dc3545;
        }
        
        .edit-btn:hover {
            background: #03324a;
            border-color: #03324a;
            color: white;
        }
        
        .delete-btn:hover {
            background:  #dc3545;
            border-color: #dc3545;
            color: white;
        }
        
        #applyFilterBtn {
            background-color: #03324a;
            border-color: #03324a;
            color: white;
        }
        
        #applyFilterBtn:hover {
            background-color: #02293a;
            border-color: #02293a;
        }
        
        /* Math formula rendering */
        .question-text math-field,
        .option-content math-field,
        .option > div:not(.option-letter) math-field {
            display: inline-block;
            margin: 0 2px;
            font-size: 1em;
        }
        
        .question-text {
            font-size: 1.1rem;
            font-weight: 500;
            color: #2c3e50;
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 16px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            border-left: 4px solid #03324a;
        }
        
        .question-image img {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .question-options {
            margin: 20px 0;
        }
        
        .option {
            display: flex;
            align-items: flex-start;
            padding: 12px 16px;
            margin-bottom: 8px;
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid #e9ecef;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        
        .option:hover {
            background: rgba(255, 255, 255, 0.9);
            border-color: #03324a;
        }
        
        .correct-option {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-color: #28a745;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);
        }
        
        .option-letter {
            min-width: 30px;
            width: 30px;
            height: 30px;
            background: #03324a;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 12px;
            font-size: 0.9rem;
        }
        
        .correct-option .option-letter {
            background: #28a745;
        }
        
        .option-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .option-image img {
            border-radius: 6px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .correct-answer {
            text-align: center;
            margin: 20px 0;
        }
        
        .correct-answer .badge {
            font-size: 0.95rem;
            padding: 10px 20px;
            border-radius: 25px;
        }
        
        .explanation {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 16px;
            margin-top: 20px;
        }
        
        .explanation-header {
            display: flex;
            align-items: center;
            color: #856404;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .explanation-content {
            color: #856404;
            line-height: 1.6;
            font-size: 0.95rem;
        }
        
        .badge {
            font-size: 1rem;
            padding: 8px 16px;
            border-radius: 20px;
        }
        
        .badge.bg-primary {
            background-color: #6f42c1 !important;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            .question-card {
                padding: 16px;
                margin-bottom: 16px;
            }
            
            .question-header {
                flex-direction: column;
                gap: 12px;
            }
            
            .question-actions {
                align-self: flex-end;
            }
            
            .question-text {
                font-size: 1rem;
                padding: 12px;
            }
        }
        
        /* Questions Header Styling */
        .questions-header {
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }
        
        .header-actions .btn {
            min-width: 44px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .search-filter-row {
            border-top: 1px solid #e9ecef;
            padding-top: 16px;
        }
        
        .search-filter-row .form-control,
        .search-filter-row .form-select {
            height: 38px;
        }
        
        .search-filter-row .btn {
            height: 38px;
        }
        
        @media (max-width: 992px) {
            .questions-header {
                padding: 16px;
            }
            
            .header-actions .btn span {
                display: none !important;
            }
            
            .search-filter-row .row {
                row-gap: 12px;
            }
        }
        
        @media (max-width: 576px) {
            .questions-header .d-flex {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }
            
            .header-actions {
                justify-content: center;
            }
        }

        /* Import Modal Course Cards */
        .course-selection-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
            padding: 8px;
        }

        .course-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        .course-card:hover {
            transform: translateY(-4px);
            border-color: #28a745;
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.15);
        }

        .course-card.selected {
            border-color: #28a745;
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.25);
        }

        .course-card-content {
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
        }

        .course-icon {
            background: linear-gradient(135deg, #03324a 0%, #05456b 100%);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .course-card.selected .course-icon {
            background: linear-gradient(135deg, #021a28 0%, #032a42 100%);
        }

        .course-details {
            flex: 1;
        }

        .course-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 1.1rem;
            line-height: 1.3;
        }

        .course-program {
            color: #6c757d;
            margin-bottom: 4px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .course-specialization {
            color: #17a2b8;
            font-size: 0.85rem;
            font-style: italic;
            margin: 0;
        }

        .course-select-indicator {
            position: absolute;
            top: 12px;
            right: 12px;
            color: #03324a;
            font-size: 1.5rem;
            opacity: 0;
            transition: all 0.3s ease;
        }

        .course-card.selected .course-select-indicator {
            opacity: 1;
            transform: scale(1.1);
        }

        .course-card.selected .course-title {
            color: #03324a;
        }

        .course-card.selected .course-program {
            color: #0d6348;
        }

        .course-card.selected .course-specialization {
            color: #0c5460;
        }

        /* Add Modal Course Cards - Same styles as import modal */
        .add-course-card {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            overflow: hidden;
            position: relative;
        }

        .add-course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #03324a;
        }

        @media (max-width: 768px) {
            .course-selection-grid {
                grid-template-columns: 1fr;
            }
            
            .course-card-content {
                padding: 15px;
                gap: 12px;
            }
            
            .course-icon {
                width: 45px;
                height: 45px;
                font-size: 1.3rem;
            }
        }

        /* Search styling */
        .search-container input:focus {
            border-color: #03324a;
            box-shadow: 0 0 0 3px rgba(3, 50, 74, 0.1);
            outline: none;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .course-card {
            animation: fadeIn 0.3s ease;
        }
        /* Fix sidebar positioning */
        .sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            height: 100vh !important;
            z-index: 1000 !important;
        }
        
        body {
            margin: 0 !important;
            padding: 0 !important;
        }
    </style>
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
                    if ($adminInfo) {
                        $fullName = trim($adminInfo['fname'] . ' ' . 
                                   ($adminInfo['mi'] ? $adminInfo['mi'] . '. ' : '') . 
                                   $adminInfo['lname']);
                        echo htmlspecialchars($fullName);
                    } else {
                        echo 'Admin User';
                    }
                    ?>
                </div>
            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link active" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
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
            <a class="logout mt-auto" href="process_login.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <!-- Import Questions Modal -->
        <div class="modal fade" id="importQuestionsModal" tabindex="-1" aria-labelledby="importQuestionsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #03324a 0%, #05456b 100%); color: white;">
                        <h5 class="modal-title" id="importQuestionsModalLabel">
                            <i class="bi bi-upload me-2"></i>Import Questions - Click Course to Start
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                        <div class="text-center mb-4">
                            <i class="bi bi-mortarboard-fill" style="font-size: 3rem; color: #03324a;"></i>
                            <h6 class="mt-2 text-muted">Click on any course to start importing questions immediately</h6>
                        </div>
                        
                        <!-- Search Bar -->
                        <div class="search-container mb-4">
                            <div class="position-relative">
                                <input type="text" class="form-control form-control-lg" id="courseSearchInput" 
                                       placeholder="🔍 Search courses by name, program, or specialization..." 
                                       style="border-radius: 25px; padding-left: 50px; border: 2px solid #dee2e6;">
                                <i class="bi bi-search position-absolute" style="left: 18px; top: 50%; transform: translateY(-50%); color: #6c757d;"></i>
                            </div>
                        </div>

                        <!-- Course Cards Grid -->
                        <div class="course-selection-grid" id="courseSelectionGrid" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach ($userCourses as $course): ?>
                                <div class="course-card" data-course-id="<?php echo $course['usercourseid']; ?>" 
                                     data-search-text="<?php echo strtolower(htmlspecialchars($course['program_name'] . ' ' . $course['course_name'] . ' ' . $course['specialization_name'])); ?>">
                                    <div class="course-card-content">
                                        <div class="course-icon">
                                            <i class="bi bi-book"></i>
                                        </div>
                                        <div class="course-details">
                                            <h6 class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></h6>
                                            <p class="course-program"><?php echo htmlspecialchars($course['program_name']); ?></p>
                                            <?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?>
                                                <p class="course-specialization"><?php echo htmlspecialchars($course['specialization_name']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="course-select-indicator">
                                            <i class="bi bi-check-circle-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- No courses message -->
                        <div class="text-center py-4 d-none" id="noCoursesMessage">
                            <i class="bi bi-search" style="font-size: 2rem; color: #6c757d;"></i>
                            <p class="text-muted mt-2">No courses found matching your search.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Questions Modal -->
        <div class="modal fade" id="addQuestionsModal" tabindex="-1" aria-labelledby="addQuestionsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #03324a 0%, #05456b 100%); color: white;">
                        <h5 class="modal-title" id="addQuestionsModalLabel">
                            <i class="bi bi-plus-lg me-2"></i>Add Question - Click Course to Start
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);">
                        <div class="text-center mb-4">
                            <i class="bi bi-mortarboard-fill" style="font-size: 3rem; color: #03324a;"></i>
                            <h6 class="mt-2 text-muted">Click on any course to start adding questions immediately</h6>
                        </div>
                        
                        <!-- Search Bar -->
                        <div class="search-container mb-4">
                            <div class="position-relative">
                                <input type="text" class="form-control form-control-lg" id="addCourseSearchInput" 
                                       placeholder="🔍 Search courses by name, program, or specialization..." 
                                       style="border-radius: 25px; padding-left: 50px; border: 2px solid #dee2e6;">
                                <i class="bi bi-search position-absolute" style="left: 18px; top: 50%; transform: translateY(-50%); color: #6c757d;"></i>
                            </div>
                        </div>

                        <!-- Course Cards Grid -->
                        <div class="course-selection-grid" id="addCourseSelectionGrid" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach ($userCourses as $course): ?>
                                <div class="add-course-card" data-course-id="<?php echo $course['usercourseid']; ?>" 
                                     data-search-text="<?php echo strtolower(htmlspecialchars($course['program_name'] . ' ' . $course['course_name'] . ' ' . $course['specialization_name'])); ?>">
                                    <div class="course-card-content">
                                        <div class="course-icon">
                                            <i class="bi bi-book"></i>
                                        </div>
                                        <div class="course-details">
                                            <h6 class="course-title"><?php echo htmlspecialchars($course['course_name']); ?></h6>
                                            <p class="course-program"><?php echo htmlspecialchars($course['program_name']); ?></p>
                                            <?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?>
                                                <p class="course-specialization"><?php echo htmlspecialchars($course['specialization_name']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="course-select-indicator">
                                            <i class="bi bi-check-circle-fill"></i>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- No courses message -->
                        <div class="text-center py-4 d-none" id="addNoCoursesMessage">
                            <i class="bi bi-search" style="font-size: 2rem; color: #6c757d;"></i>
                            <p class="text-muted mt-2">No courses found matching your search.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Question Modal -->
        <div class="modal fade" id="editQuestionModal" tabindex="-1" aria-labelledby="editQuestionModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <form id="editQuestionForm">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editQuestionModalLabel">Edit Question</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="editQuestionId" name="questionId">
                            <div class="mb-3">
                                <label for="editUserCourseId" class="form-label">User Course</label>
                                <select class="form-select" id="editUserCourseId" name="usercourseid">
                                    <option value="">Select User Course</option>
                                    <?php foreach ($userCourses as $course): ?>
                                        <option value="<?php echo $course['usercourseid']; ?>">
                                            <?php echo htmlspecialchars($course['program_name']); ?> - <?php echo htmlspecialchars($course['course_name']); ?><?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?> - <?php echo htmlspecialchars($course['specialization_name']); ?><?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="editTopicId" class="form-label">Topic</label>
                                    <select class="form-select" id="editTopicId" name="topicid">
                                        <option value="">Select Topic</option>
                                        <?php foreach ($topics as $topic): ?>
                                            <option value="<?php echo $topic['topicid']; ?>"><?php echo htmlspecialchars($topic['topic_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="editPoints" class="form-label">Points</label>
                                    <input type="number" class="form-control" id="editPoints" name="points" step="0.5" min="0" placeholder="Enter points">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="editQuestionText" class="form-label">Question</label>
                                <textarea class="form-control" id="editQuestionText" name="question" rows="2"></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="editQuestionImage" class="form-label">Question Image</label>
                                <input type="file" class="form-control" id="editQuestionImage" name="question2" accept="image/*">
                                <div id="editQuestionImagePreview" class="mt-2"></div>
                                <div id="editQuestionImageActions" class="mt-2" style="display: none;">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="deleteImage('question2')">
                                        <i class="bi bi-trash"></i> Delete Image
                                    </button>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="editOptionA" class="form-label">Option A</label>
                                    <input type="text" class="form-control" id="editOptionA" name="a">
                                </div>
                                <div class="col-md-6">
                                    <label for="editOptionAImage" class="form-label">Option A Image</label>
                                    <input type="file" class="form-control" id="editOptionAImage" name="a2" accept="image/*">
                                    <div id="editOptionAImagePreview" class="mt-2"></div>
                                    <div id="editOptionAImageActions" class="mt-2" style="display: none;">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteImage('a2')">
                                            <i class="bi bi-trash"></i> Delete Image
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="editOptionB" class="form-label">Option B</label>
                                    <input type="text" class="form-control" id="editOptionB" name="b">
                                </div>
                                <div class="col-md-6">
                                    <label for="editOptionBImage" class="form-label">Option B Image</label>
                                    <input type="file" class="form-control" id="editOptionBImage" name="b2" accept="image/*">
                                    <div id="editOptionBImagePreview" class="mt-2"></div>
                                    <div id="editOptionBImageActions" class="mt-2" style="display: none;">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteImage('b2')">
                                            <i class="bi bi-trash"></i> Delete Image
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="editOptionC" class="form-label">Option C</label>
                                    <input type="text" class="form-control" id="editOptionC" name="c">
                                </div>
                                <div class="col-md-6">
                                    <label for="editOptionCImage" class="form-label">Option C Image</label>
                                    <input type="file" class="form-control" id="editOptionCImage" name="c2" accept="image/*">
                                    <div id="editOptionCImagePreview" class="mt-2"></div>
                                    <div id="editOptionCImageActions" class="mt-2" style="display: none;">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteImage('c2')">
                                            <i class="bi bi-trash"></i> Delete Image
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="editOptionD" class="form-label">Option D</label>
                                    <input type="text" class="form-control" id="editOptionD" name="d">
                                </div>
                                <div class="col-md-6">
                                    <label for="editOptionDImage" class="form-label">Option D Image</label>
                                    <input type="file" class="form-control" id="editOptionDImage" name="d2" accept="image/*">
                                    <div id="editOptionDImagePreview" class="mt-2"></div>
                                    <div id="editOptionDImageActions" class="mt-2" style="display: none;">
                                        <button type="button" class="btn btn-sm btn-danger" onclick="deleteImage('d2')">
                                            <i class="bi bi-trash"></i> Delete Image
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="editExplanation" class="form-label">Explanation</label>
                                <textarea class="form-control" id="editExplanation" name="explanation" rows="3" placeholder="Provide an explanation for the correct answer..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Correct Answer</label>
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="correct_ans" id="editCorrectA" value="a">
                                        <label class="form-check-label" for="editCorrectA">A</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="correct_ans" id="editCorrectB" value="b">
                                        <label class="form-check-label" for="editCorrectB">B</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="correct_ans" id="editCorrectC" value="c">
                                        <label class="form-check-label" for="editCorrectC">C</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="correct_ans" id="editCorrectD" value="d">
                                        <label class="form-check-label" for="editCorrectD">D</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Question Bank</div>
            </div>
        </div>
        
        <div class="questions-container">
            <div class="questions-list">
                <!-- Header Section -->
                <div class="questions-header mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">Questions List</h4>
                        <div class="header-actions d-flex align-items-center gap-2">
                            <button class="btn btn-outline-primary" id="addBtn" title="Add Question">
                                <i class="bi bi-plus-lg"></i>
                                <span class="d-none d-md-inline ms-1">Add</span>
                            </button>
                            <button class="btn btn-outline-success" id="importBtn" title="Import Questions">
                                <i class="bi bi-upload"></i>
                                <span class="d-none d-md-inline ms-1">Import</span>
                            </button>
                            <a href="Questionbank_module/Topic_module/Admin_Topics.php" class="btn btn-outline-secondary" title="Manage Topics">
                                <i class="bi bi-tag"></i>
                                <span class="d-none d-md-inline ms-1">Topics</span>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Search and Filters Row -->
                    <div class="search-filter-row">
                        <div class="row g-3 align-items-center">
                            <div class="col-lg-4 col-md-6">
                                <div class="input-group">
                                    <input type="text" class="form-control" id="searchQuestion" placeholder="Search questions...">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearch" title="Clear search">
                                        <i class="bi bi-x"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <select class="form-select" id="topicFilter">
                                    <option value="">All Topics</option>
                                    <?php foreach ($topics as $topic): ?>
                                        <option value="<?php echo $topic['topicid']; ?>">
                                            <?php echo htmlspecialchars($topic['topic_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-3 col-md-8">
                                <select class="form-select" id="userCourseFilter">
                                    <option value="">All Courses</option>
                                    <?php foreach ($userCourses as $course): ?>
                                        <option value="<?php echo $course['usercourseid']; ?>">
                                            <?php if (!empty($course['program_name'])): ?>[<?php echo htmlspecialchars($course['program_name']); ?>] <?php endif; ?>
                                            <?php echo htmlspecialchars($course['course_name']); ?>
                                            <?php if (!empty($course['specialization_name']) && strtolower($course['specialization_name']) !== 'none'): ?> - <?php echo htmlspecialchars($course['specialization_name']); ?><?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-1 col-md-4">
                                <button class="btn btn-primary w-100" id="applyFilterBtn" title="Apply filters">
                                    <i class="bi bi-filter"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="questionsList">
                    <?php
                    if (count($questions) > 0):
                        foreach ($questions as $question):
                    ?>
                            <div class="question-card" data-id="<?php echo $question['questionid']; ?>" 
                                 data-examid="<?php echo $question['examid']; ?>"
                                 data-topicid="<?php echo $question['topicid']; ?>">
                                <div class="question-header">
                                    <div class="d-flex justify-content-between align-items-center w-100">
                                        <div class="question-meta d-flex align-items-center gap-2 flex-wrap">
                                            <?php if (!empty($question['exam_name'])): ?>
                                                <span class="badge bg-primary">
                                                    <i class="bi bi-file-text-fill me-1"></i> 
                                                    <?php echo htmlspecialchars($question['exam_name']); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($question['topic_name'])): ?>
                                                <span class="badge bg-secondary">
                                                    <i class="bi bi-tag-fill me-1"></i> 
                                                    <?php echo htmlspecialchars($question['topic_name']); ?>
                                                </span>
                                            <?php endif; ?>
                                            
                                            <span class="badge bg-info">
                                                <i class="bi bi-trophy-fill me-1"></i> 
                                                <?php echo htmlspecialchars($question['points'] ?? '1'); ?> Point(s)
                                            </span>
                                        </div>
                                        
                                        <div class="question-actions">
                                            <button class="edit-btn" title="Edit question" onclick="editQuestion(<?php echo $question['questionid']; ?>)">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button class="delete-btn" title="Delete question" onclick="deleteQuestion(<?php echo $question['questionid']; ?>)">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="question-text">
                                    <?php echo $question['question']; ?>
                                    <?php if (!empty($question['question2'])): ?>
                                        <div class="question-image mt-2">
                                            <img src="Questionbank_module/get_question_image.php?id=<?php echo $question['questionid']; ?>&type=question2" 
                                                 alt="Question Image" class="img-fluid" style="max-height: 200px;">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="question-options">
                                    <div class="option <?php echo ($question['correct_ans'] == 'a') ? 'correct-option' : ''; ?>">
                                        <div class="option-letter">A.</div>
                                        <div class="option-content">
                                            <?php if (!empty($question['a'])): ?>
                                                <div><?php echo $question['a']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($question['a2'])): ?>
                                                <div class="option-image mt-1">
                                                    <img src="Questionbank_module/get_question_image.php?id=<?php echo $question['questionid']; ?>&type=a2" 
                                                         alt="Option A Image" class="img-fluid" style="max-height: 100px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="option <?php echo ($question['correct_ans'] == 'b') ? 'correct-option' : ''; ?>">
                                        <div class="option-letter">B.</div>
                                        <div class="option-content">
                                            <?php if (!empty($question['b'])): ?>
                                                <div><?php echo $question['b']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($question['b2'])): ?>
                                                <div class="option-image mt-1">
                                                    <img src="Questionbank_module/get_question_image.php?id=<?php echo $question['questionid']; ?>&type=b2" 
                                                         alt="Option B Image" class="img-fluid" style="max-height: 100px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="option <?php echo ($question['correct_ans'] == 'c') ? 'correct-option' : ''; ?>">
                                        <div class="option-letter">C.</div>
                                        <div class="option-content">
                                            <?php if (!empty($question['c'])): ?>
                                                <div><?php echo $question['c']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($question['c2'])): ?>
                                                <div class="option-image mt-1">
                                                    <img src="Questionbank_module/get_question_image.php?id=<?php echo $question['questionid']; ?>&type=c2" 
                                                         alt="Option C Image" class="img-fluid" style="max-height: 100px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="option <?php echo ($question['correct_ans'] == 'd') ? 'correct-option' : ''; ?>">
                                        <div class="option-letter">D.</div>
                                        <div class="option-content">
                                            <?php if (!empty($question['d'])): ?>
                                                <div><?php echo $question['d']; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($question['d2'])): ?>
                                                <div class="option-image mt-1">
                                                    <img src="Questionbank_module/get_question_image.php?id=<?php echo $question['questionid']; ?>&type=d2" 
                                                         alt="Option D Image" class="img-fluid" style="max-height: 100px;">
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="correct-answer mt-3">
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle-fill me-1"></i>
                                        Correct Answer: <?php echo strtoupper(htmlspecialchars($question['correct_ans'])); ?>
                                    </span>
                                </div>
                                
                                <?php if (!empty($question['explanation'])): ?>
                                <div class="explanation mt-3">
                                    <div class="explanation-header">
                                        <i class="bi bi-info-circle me-2"></i>
                                        <strong>Explanation:</strong>
                                    </div>
                                    <div class="explanation-content mt-2">
                                        <?php echo nl2br(htmlspecialchars($question['explanation'])); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                    <?php
                        endforeach;
                    else:
                    ?>
                        <div class="alert alert-info">
                            No questions have been added yet. Use the form to add your first question.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="question-actions-section">
                <!-- OCR section and manage topics button removed -->
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
        // Function to render LaTeX formulas in text
        function renderMathInElement(element) {
            if (!element) return;
            
            // Get the HTML content
            const htmlContent = element.innerHTML;
            
            // Check if content contains LaTeX patterns
            if (!htmlContent.includes('$') && !htmlContent.includes('\\begin{')) {
                return;
            }
            
            // Parse HTML and replace LaTeX formulas with math-field elements
            let result = htmlContent;
            
            // Replace block formulas: \begin{...}...\end{...}
            result = result.replace(/\\begin\{([^}]+)\}([\s\S]*?)\\end\{\1\}/g, function(match, envName, content) {
                const latex = match;
                return `<math-field read-only style="display: inline-block; margin: 0 2px;">${latex}</math-field>`;
            });
            
            // Replace inline formulas: $...$
            // Use a more careful regex to avoid matching $$ 
            result = result.replace(/\$([^$]+)\$/g, function(match, latex) {
                return `<math-field read-only style="display: inline-block; margin: 0 2px;">${latex}</math-field>`;
            });
            
            // Update element with rendered content
            element.innerHTML = result;
            
            // Wait for math-field elements to render
            setTimeout(() => {
                const mathFields = element.querySelectorAll('math-field');
                mathFields.forEach(mf => {
                    // Trigger rendering by getting and setting value
                    const val = mf.textContent;
                    mf.value = val;
                });
            }, 50);
        }
        
        // Render math in all question elements on page load
        function renderAllMath() {
            // Render in question text
            document.querySelectorAll('.question-text').forEach(el => {
                renderMathInElement(el);
            });
            
            // Render in option content
            document.querySelectorAll('.option-content').forEach(el => {
                renderMathInElement(el);
            });
            
            // Render in options that don't have option-content wrapper
            document.querySelectorAll('.option > div:not(.option-letter)').forEach(el => {
                renderMathInElement(el);
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Wait for MathLive to load
            setTimeout(() => {
                renderAllMath();
            }, 500);
            
    
            const searchInput = document.getElementById('searchQuestion');
            const clearSearchBtn = document.getElementById('clearSearch');
            const topicFilter = document.getElementById('topicFilter');
            // examFilter removed
            const userCourseFilter = document.getElementById('userCourseFilter');
            const importBtn = document.getElementById('importBtn');
            
            // Declare applyFilterBtn here (only once)
            const applyFilterBtn = document.getElementById('applyFilterBtn');
            
            // Cancel button handler
            // Fix: Only add event listener if cancelBtn exists
            const cancelBtn = document.getElementById('cancelBtn');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', function() {
                    resetForm();
                });
            }
            
            // Import button handler
            importBtn.addEventListener('click', async function() {
                // Check Azure status first
                try {
                    const statusResponse = await fetch('Questionbank_module/get_azure_status.php');
                    const statusData = await statusResponse.json();
                    
                    if (!statusData.enabled) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Feature Not Available',
                            text: 'ICR import feature is currently disabled. Please enable Azure Document Intelligence in system settings to use this feature.',
                            confirmButtonColor: '#03324a'
                        });
                        return;
                    }
                } catch (error) {
                    console.error('Error checking Azure status:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Unable to verify ICR feature status. Please try again.',
                        confirmButtonColor: '#03324a'
                    });
                    return;
                }
                
                // Show the import modal instead of directly navigating
                const importModal = new bootstrap.Modal(document.getElementById('importQuestionsModal'));
                importModal.show();
            });

            // Add button handler
            const addBtn = document.getElementById('addBtn');
            addBtn.addEventListener('click', function() {
                // Show the add modal
                const addModal = new bootstrap.Modal(document.getElementById('addQuestionsModal'));
                addModal.show();
            });

            // Import modal functionality
            const courseSearchInput = document.getElementById('courseSearchInput');
            const courseSelectionGrid = document.getElementById('courseSelectionGrid');
            const noCoursesMessage = document.getElementById('noCoursesMessage');

            // Handle course card selection
            function initializeCourseSelection() {
                const courseCards = document.querySelectorAll('.course-card');
                
                courseCards.forEach(card => {
                    card.addEventListener('click', function() {
                        // Get the course ID and navigate immediately
                        const courseId = this.getAttribute('data-course-id');
                        window.location.href = `Questionbank_module/Admin_import_questions.php?usercourseid=${courseId}`;
                    });
                });
            }

            // Search functionality for courses
            courseSearchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const courseCards = document.querySelectorAll('.course-card');
                let visibleCount = 0;
                
                courseCards.forEach(card => {
                    const searchText = card.getAttribute('data-search-text');
                    const isVisible = searchText.includes(searchTerm);
                    
                    if (isVisible) {
                        card.style.display = 'block';
                        visibleCount++;
                        // Add fade-in animation
                        card.style.animation = 'fadeIn 0.3s ease';
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Show/hide no results message
                if (visibleCount === 0 && searchTerm !== '') {
                    noCoursesMessage.classList.remove('d-none');
                    courseSelectionGrid.style.display = 'none';
                } else {
                    noCoursesMessage.classList.add('d-none');
                    courseSelectionGrid.style.display = 'grid';
                }
            });

            // Reset modal when it's closed
            document.getElementById('importQuestionsModal').addEventListener('hidden.bs.modal', function() {
                // Reset search
                courseSearchInput.value = '';
                
                // Show all courses again
                document.querySelectorAll('.course-card').forEach(card => {
                    card.style.display = 'block';
                    card.style.transform = '';
                    card.style.opacity = '';
                });
                
                // Hide no courses message
                noCoursesMessage.classList.add('d-none');
                courseSelectionGrid.style.display = 'grid';
            });

            // Initialize course selection
            initializeCourseSelection();

            // Add modal functionality
            const addCourseSearchInput = document.getElementById('addCourseSearchInput');
            const addCourseSelectionGrid = document.getElementById('addCourseSelectionGrid');
            const addNoCoursesMessage = document.getElementById('addNoCoursesMessage');

            // Handle add course card selection
            function initializeAddCourseSelection() {
                const addCourseCards = document.querySelectorAll('.add-course-card');
                
                addCourseCards.forEach(card => {
                    card.addEventListener('click', function() {
                        // Get the course ID and navigate immediately to add page
                        const courseId = this.getAttribute('data-course-id');
                        window.location.href = `Questionbank_module/Add_module/Admin_addquestion.php?usercourseid=${courseId}`;
                    });
                });
            }

            // Search functionality for add courses
            addCourseSearchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const addCourseCards = document.querySelectorAll('.add-course-card');
                let visibleCount = 0;
                
                addCourseCards.forEach(card => {
                    const searchText = card.getAttribute('data-search-text');
                    const isVisible = searchText.includes(searchTerm);
                    
                    if (isVisible) {
                        card.style.display = 'block';
                        visibleCount++;
                        // Add fade-in animation
                        card.style.animation = 'fadeIn 0.3s ease';
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Show/hide no results message
                if (visibleCount === 0 && searchTerm !== '') {
                    addNoCoursesMessage.classList.remove('d-none');
                    addCourseSelectionGrid.style.display = 'none';
                } else {
                    addNoCoursesMessage.classList.add('d-none');
                    addCourseSelectionGrid.style.display = 'grid';
                }
            });

            // Reset add modal when it's closed
            document.getElementById('addQuestionsModal').addEventListener('hidden.bs.modal', function() {
                // Reset search
                addCourseSearchInput.value = '';
                
                // Show all courses again
                document.querySelectorAll('.add-course-card').forEach(card => {
                    card.style.display = 'block';
                    card.style.transform = '';
                    card.style.opacity = '';
                });
                
                // Hide no courses message
                addNoCoursesMessage.classList.add('d-none');
                addCourseSelectionGrid.style.display = 'grid';
            });

            // Initialize add course selection
            initializeAddCourseSelection();
            
            // Apply Filter button event listener
            if (applyFilterBtn) {
                applyFilterBtn.addEventListener('click', function(event) {
                    event.preventDefault();
                    filterQuestions();
                });
            }
            
            // Real-time search functionality
            searchInput.addEventListener('input', function() {
                filterQuestions();
            });
            
            // Topic filter change
            topicFilter.addEventListener('change', function() {
                filterQuestions();
            });
            
            // Course filter change
            userCourseFilter.addEventListener('change', function() {
                filterQuestions();
            });
            
            // Clear search
            clearSearchBtn.addEventListener('click', function() {
                searchInput.value = '';
                filterQuestions();
            });
            
            // Filter questions based on search and dropdowns


            function filterQuestions() {
                console.log('filterQuestions function called');
                const searchTerm = searchInput.value.toLowerCase();
                const selectedTopic = topicFilter.value;
                const selectedCourse = userCourseFilter.value;
                
                console.log('Filter params:', {
                    search: searchTerm,
                    topicId: selectedTopic,
                    userCourseId: selectedCourse
                });
                
                // Display loading indicator
                const questionsList = document.getElementById('questionsList');
                questionsList.innerHTML = '<div class="text-center my-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Filtering questions...</p></div>';
                
                // Use the correct path to the backend file
                fetch('Questionbank_module/filter_questions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        search: searchTerm,
                        topicId: selectedTopic,
                        userCourseId: selectedCourse
                    })
                })
                .then(response => {
                    console.log('Filter response status:', response.status);
                    if (!response.ok) {
                        return response.text().then(text => {
                            console.error('Response error text:', text);
                            throw new Error(`HTTP error! Status: ${response.status}`);
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Filter response data:', data);
                    if (data.success) {
                        // Update the questions list
                        questionsList.innerHTML = '';
                        
                        if (data.questions && data.questions.length > 0) {
                            data.questions.forEach(question => {
                                const card = createQuestionCard(question);
                                questionsList.appendChild(card);
                            });
                        } else {
                            questionsList.innerHTML = `
                                <div class="alert alert-info">
                                    No questions match your filter criteria. Try adjusting your filters.
                                </div>
                            `;
                        }
                    } else {
                        questionsList.innerHTML = `
                            <div class="alert alert-danger">
                                Error: ${data.message || 'Failed to filter questions'}
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    questionsList.innerHTML = `
                        <div class="alert alert-danger">
                            An unexpected error occurred. Please try again.
                        </div>
                    `;
                });
            }
            
            // Helper function to create question card
            function createQuestionCard(question) {
                const div = document.createElement('div');
                div.className = 'question-card';
                div.setAttribute('data-id', question.questionid);
                div.setAttribute('data-topicid', question.topicid);
                
                div.innerHTML = `
                    <div class="question-header">
                        <div class="d-flex justify-content-between align-items-center w-100">
                            <div class="question-meta d-flex align-items-center gap-2 flex-wrap">
                                ${question.topic_name ? `
                                    <span class="badge bg-secondary">
                                        <i class="bi bi-tag-fill me-1"></i> 
                                        ${question.topic_name}
                                    </span>
                                ` : ''}
                                <span class="badge bg-info">
                                    <i class="bi bi-star-fill me-1"></i> 
                                    ${question.points || '1'} ${(question.points == 1) ? 'point' : 'points'}
                                </span>
                            </div>
                            
                            <div class="question-actions">
                                <button class="edit-btn" title="Edit question" onclick="editQuestion(${question.questionid})">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <button class="delete-btn" title="Delete question" onclick="deleteQuestion(${question.questionid})">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="question-text">
                        ${question.question}
                        ${question.question2 ? `
                            <div class="question-image mt-2">
                                <img src="Questionbank_module/get_question_image.php?id=${question.questionid}&type=question2" 
                                     alt="Question Image" class="img-fluid" style="max-height: 300px;">
                            </div>
                        ` : ''}
                    </div>
                    
                    <div class="question-options">
                        <div class="option ${question.correct_ans === 'a' ? 'correct-option' : ''}">
                            <div class="option-letter">A.</div>
                            <div class="option-content">
                                <div>${question.a}</div>
                                ${question.a2 ? `
                                    <div class="option-image">
                                        <img src="Questionbank_module/get_question_image.php?id=${question.questionid}&type=a2" 
                                             alt="Option A Image" class="img-fluid" style="max-height: 150px;">
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                        <div class="option ${question.correct_ans === 'b' ? 'correct-option' : ''}">
                            <div class="option-letter">B.</div>
                            <div class="option-content">
                                <div>${question.b}</div>
                                ${question.b2 ? `
                                    <div class="option-image">
                                        <img src="Questionbank_module/get_question_image.php?id=${question.questionid}&type=b2" 
                                             alt="Option B Image" class="img-fluid" style="max-height: 150px;">
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                        <div class="option ${question.correct_ans === 'c' ? 'correct-option' : ''}">
                            <div class="option-letter">C.</div>
                            <div class="option-content">
                                <div>${question.c}</div>
                                ${question.c2 ? `
                                    <div class="option-image">
                                        <img src="Questionbank_module/get_question_image.php?id=${question.questionid}&type=c2" 
                                             alt="Option C Image" class="img-fluid" style="max-height: 150px;">
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                        <div class="option ${question.correct_ans === 'd' ? 'correct-option' : ''}">
                            <div class="option-letter">D.</div>
                            <div class="option-content">
                                <div>${question.d}</div>
                                ${question.d2 ? `
                                    <div class="option-image">
                                        <img src="Questionbank_module/get_question_image.php?id=${question.questionid}&type=d2" 
                                             alt="Option D Image" class="img-fluid" style="max-height: 150px;">
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                    
                    <div class="correct-answer mt-3">
                        <span class="badge bg-success">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            Correct Answer: ${question.correct_ans.toUpperCase()}
                        </span>
                    </div>
                    
                    ${question.explanation ? `
                        <div class="explanation mt-3">
                            <div class="explanation-header">
                                <i class="bi bi-lightbulb-fill me-2"></i>
                                <strong>Explanation:</strong>
                            </div>
                            <div class="explanation-content mt-2">
                                ${question.explanation}
                            </div>
                        </div>
                    ` : ''}
                `;
                
                // Render math formulas in the newly created card
                setTimeout(() => {
                    const questionText = div.querySelector('.question-text');
                    if (questionText) renderMathInElement(questionText);
                    
                    div.querySelectorAll('.option > div:not(.option-letter)').forEach(el => {
                        renderMathInElement(el);
                    });
                }, 100);
                
                return div;
            }
        });
        
        // Handle PDF upload
        function handlePdfUpload() {
            const fileInput = document.getElementById('pdfFileInput');
            if (fileInput.files.length > 0) {
                // Navigate to OCR extraction page
                window.location.href = 'Admin_uploadExam.php';
            }
        }
        
        // Function to edit a question
        function editQuestion(questionId) {
            fetch(`Questionbank_module/get_question.php?id=${questionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Populate modal form with all fields
                        document.getElementById('editQuestionId').value = data.question.questionid;
                        document.getElementById('editUserCourseId').value = data.question.usercourseid || '';
                        document.getElementById('editTopicId').value = data.question.topicid || '';
                        document.getElementById('editPoints').value = data.question.points || '1';
                        document.getElementById('editQuestionText').value = data.question.question || '';
                        document.getElementById('editExplanation').value = data.question.explanation || '';
                        // Show image preview if available
                        if (data.question.question2) {
                            document.getElementById('editQuestionImagePreview').innerHTML = `<img src="data:image/*;base64,${data.question.question2}" class="img-thumbnail" style="max-height:120px;">`;
                            document.getElementById('editQuestionImageActions').style.display = 'block';
                        } else {
                            document.getElementById('editQuestionImagePreview').innerHTML = '';
                            document.getElementById('editQuestionImageActions').style.display = 'none';
                        }
                        document.getElementById('editOptionA').value = data.question.a || '';
                        if (data.question.a2) {
                            document.getElementById('editOptionAImagePreview').innerHTML = `<img src="data:image/*;base64,${data.question.a2}" class="img-thumbnail" style="max-height:80px;">`;
                            document.getElementById('editOptionAImageActions').style.display = 'block';
                        } else {
                            document.getElementById('editOptionAImagePreview').innerHTML = '';
                            document.getElementById('editOptionAImageActions').style.display = 'none';
                        }
                        document.getElementById('editOptionB').value = data.question.b || '';
                        if (data.question.b2) {
                            document.getElementById('editOptionBImagePreview').innerHTML = `<img src="data:image/*;base64,${data.question.b2}" class="img-thumbnail" style="max-height:80px;">`;
                            document.getElementById('editOptionBImageActions').style.display = 'block';
                        } else {
                            document.getElementById('editOptionBImagePreview').innerHTML = '';
                            document.getElementById('editOptionBImageActions').style.display = 'none';
                        }
                        document.getElementById('editOptionC').value = data.question.c || '';
                        if (data.question.c2) {
                            document.getElementById('editOptionCImagePreview').innerHTML = `<img src="data:image/*;base64,${data.question.c2}" class="img-thumbnail" style="max-height:80px;">`;
                            document.getElementById('editOptionCImageActions').style.display = 'block';
                        } else {
                            document.getElementById('editOptionCImagePreview').innerHTML = '';
                            document.getElementById('editOptionCImageActions').style.display = 'none';
                        }
                        document.getElementById('editOptionD').value = data.question.d || '';
                        if (data.question.d2) {
                            document.getElementById('editOptionDImagePreview').innerHTML = `<img src="data:image/*;base64,${data.question.d2}" class="img-thumbnail" style="max-height:80px;">`;
                            document.getElementById('editOptionDImageActions').style.display = 'block';
                        } else {
                            document.getElementById('editOptionDImagePreview').innerHTML = '';
                            document.getElementById('editOptionDImageActions').style.display = 'none';
                        }
                        // Set correct answer (ensure only one is checked)
                        const correct = data.question.correct_ans;
                        ["a", "b", "c", "d"].forEach(opt => {
                            document.getElementById('editCorrect' + opt.toUpperCase()).checked = false;
                        });
                        if (correct) {
                            const radio = document.getElementById('editCorrect' + correct.toUpperCase());
                            if (radio) radio.checked = true;
                        }
                        // Show modal
                        const modal = new bootstrap.Modal(document.getElementById('editQuestionModal'));
                        modal.show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to load question details',
                            confirmButtonColor: '#d33'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred',
                        confirmButtonColor: '#d33'
                    });
                });
            // Remove previous submit event listeners to avoid duplicates
            const editForm = document.getElementById('editQuestionForm');
            const newHandler = function(e) {
                e.preventDefault();
                const formData = new FormData(editForm);
                formData.append('action', 'update');
                // Ensure correct_ans is set from checked radio
                const correctAns = editForm.querySelector('input[name="correct_ans"]:checked');
                if (correctAns) {
                    formData.set('correct_ans', correctAns.value);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Please select a correct answer.',
                        confirmButtonColor: '#d33'
                    });
                    return;
                }
                fetch('Questionbank_module/update_question.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(text => {
                    console.log('Raw response:', text); // Debug: log raw response
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Server returned invalid JSON. See console for details.',
                            confirmButtonColor: '#d33'
                        });
                        console.error('JSON parse error:', err, 'Raw response:', text);
                        return;
                    }
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Updated!',
                            text: data.message,
                            confirmButtonColor: '#03324a'
                        }).then(() => {
                            // Hide modal
                            const modalEl = document.getElementById('editQuestionModal');
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            modal.hide();
                            // Reload page or update question card
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to update question',
                            confirmButtonColor: '#d33'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred',
                        confirmButtonColor: '#d33'
                    });
                });
            };
            // Remove previous listeners
            editForm.removeEventListener('submit', newHandler);
            editForm.onsubmit = newHandler;
        }
        
        // Function to delete a question
        function deleteQuestion(questionId) {
            Swal.fire({
                title: 'Delete Question?',
                text: `Are you sure you want to delete this question? This cannot be undone.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('questionId', questionId);
                    formData.append('action', 'delete');

                    fetch('Questionbank_module/save_question.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Deleted!',
                                text: data.message,
                                confirmButtonColor: '#03324a'
                            }).then(() => {
                                // Remove the question card from the DOM without reloading
                                const questionCard = document.querySelector(`.question-card[data-id="${questionId}"]`);
                                if (questionCard) {
                                    questionCard.remove();

                                    // If no more questions, show a message
                                    const questionsList = document.getElementById('questionsList');
                                    if (questionsList.children.length === 0) {
                                        questionsList.innerHTML = `
                                            <div class="alert alert-info">
                                                No questions have been added yet. Use the form to add your first question.
                                            </div>
                                        `;
                                    }
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Failed to delete question',
                                confirmButtonColor: '#d33'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An unexpected error occurred',
                            confirmButtonColor: '#d33'
                        });
                    });
                }
            });
        }
        
        // Function to reset the form
        function resetForm() {
            document.getElementById('submitBtn').textContent = 'Save Question';
            document.getElementById('questionId').value = '';
            document.getElementById('topicSelect').value = '';
            document.getElementById('examSelect').value = '';
            document.getElementById('questionText').value = '';
            document.getElementById('optionA').value = '';
            document.getElementById('optionB').value = '';
            document.getElementById('optionC').value = '';
            document.getElementById('optionD').value = '';
            // Fix: avoid optional chaining on left side of assignment
            var checkedRadio = document.querySelector('input[name="correctAnswer"]:checked');
            if (checkedRadio) checkedRadio.checked = false;
            document.getElementById('formTitle').textContent = 'Add New Question';
            document.getElementById('cancelBtn').classList.add('d-none');
        }
        
        // Function to delete an image from the edit modal
        function deleteImage(imageType) {
            Swal.fire({
                title: 'Delete Image?',
                text: 'Are you sure you want to remove this image?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Clear the preview
                    const previewId = `edit${imageType === 'question2' ? 'Question' : 'Option' + imageType.charAt(0).toUpperCase()}ImagePreview`;
                    const actionsId = `edit${imageType === 'question2' ? 'Question' : 'Option' + imageType.charAt(0).toUpperCase()}ImageActions`;
                    
                    document.getElementById(previewId).innerHTML = '';
                    document.getElementById(actionsId).style.display = 'none';
                    
                    // Add a hidden input to mark this image for deletion
                    const form = document.getElementById('editQuestionForm');
                    const existingDeleteInput = form.querySelector(`input[name="delete_${imageType}"]`);
                    if (existingDeleteInput) {
                        existingDeleteInput.remove();
                    }
                    
                    const deleteInput = document.createElement('input');
                    deleteInput.type = 'hidden';
                    deleteInput.name = `delete_${imageType}`;
                    deleteInput.value = '1';
                    form.appendChild(deleteInput);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Image Removed',
                        text: 'The image will be deleted when you save the question.',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            });
        }
        
        // Scroll to top of questions list when in mobile view
        function scrollToQuestionsList() {
            if (window.innerWidth < 992) {
                document.querySelector('.questions-list').scrollIntoView({
                    behavior: 'smooth'
                });
            }
        }
    </script>
</body>
</html>