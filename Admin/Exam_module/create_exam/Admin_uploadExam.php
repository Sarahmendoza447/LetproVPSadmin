<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
    
    // Import database connection
    require_once '../../../db_connect.php'; // Update path if needed
    
    $message = '';
    $messageType = '';
    $consoleLogData = [];
    
    // Log the session data
    $consoleLogData['session'] = [
        'admin_id' => $_SESSION['admin_id'],
        'session_data' => $_SESSION
    ];
    
    // Get user information from the database
    $userId = $_SESSION['admin_id'];
    $courseId = null;
    $programId = null;
    $specializationId = null;
    
    if ($conn) {
        // Get first available user course (admin can create for any course)
        $query = "SELECT uc.courseid, s.programid, uc.specializationid
                  FROM user_course uc
                  LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $row = $result->fetch_assoc()) {
            $courseId = $row['courseid'];
            $programId = $row['programid'];
            $specializationId = $row['specializationid'];
            
            $consoleLogData['user'] = [
                'userId' => $userId,
                'courseId' => $courseId,
                'programId' => $programId,
                'specializationId' => $specializationId
            ];
        }
        $stmt->close();
    }
    
    // Check for error messages from previous upload attempts
    if (isset($_SESSION['upload_message'])) {
        $message = $_SESSION['upload_message'];
        $messageType = $_SESSION['upload_message_type'];
        unset($_SESSION['upload_message']);
        unset($_SESSION['upload_message_type']);
    }
    
    // Fetch all topics for dropdown
    $topics = [];
    if ($conn) {
        // Update this query to match your new topic table/columns
        $topicQuery = "SELECT topicid, topic_name FROM topic";
        $topicResult = $conn->query($topicQuery);
        if ($topicResult) {
            while ($topicRow = $topicResult->fetch_assoc()) {
                $topics[] = $topicRow;
            }
        }
    }

    // Get courseid and specializationid from GET (if present)
    $courseId = isset($_GET['courseid']) ? intval($_GET['courseid']) : null;
    $specializationId = isset($_GET['specializationid']) ? intval($_GET['specializationid']) : null;
    $userCourseId = isset($_GET['ucid']) ? intval($_GET['ucid']) : null;

    // If ucid is not in URL, look it up from user_course table using courseid and specializationid
    if (!$userCourseId && $courseId && $specializationId && $conn) {
        $query = "SELECT usercourseid FROM user_course WHERE courseid = ? AND specializationid = ? LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ii", $courseId, $specializationId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $row = $result->fetch_assoc()) {
            $userCourseId = $row['usercourseid'];
            error_log("Looked up usercourseid: $userCourseId for courseid: $courseId, specializationid: $specializationId");
        }
        $stmt->close();
    }

    // Convert console log data to JSON for client-side use
    $consoleLogDataJson = json_encode($consoleLogData);

    // Function to get settings from database
    function get_setting($key) {
        global $conn;
        $stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->bind_param('s', $key);
        $stmt->execute();
        $stmt->bind_result($value);
        $stmt->fetch();
        $stmt->close();
        return $value;
    }

    // Get Azure and OpenAI status from database
    $azureStatus = get_setting('azure_status');
    $openaiStatus = get_setting('openai_enabled');
    
    // Convert to boolean (enabled/disabled to true/false)
    $azureEnabled = ($azureStatus === 'enabled');
    $openaiEnabled = ($openaiStatus === 'enabled');

    // Console log for debugging
    echo "<script>console.log('Course ID: " . ($courseId ?? 'not set') . "', 'Specialization ID: " . ($specializationId ?? 'not set') . "', 'UserCourse ID: " . ($userCourseId ?? 'not set') . "');</script>";
    
    // Make PHP values available to JavaScript
    echo "<script>
        window.courseId = " . ($courseId ? $courseId : 'null') . ";
        window.specializationId = " . ($specializationId ? $specializationId : 'null') . ";
        window.userCourseId = " . ($userCourseId ? $userCourseId : 'null') . ";
        window.azureEnabled = " . ($azureEnabled ? 'true' : 'false') . ";
        window.openaiEnabled = " . ($openaiEnabled ? 'true' : 'false') . ";
        console.log('🔧 JavaScript globals set:', { courseId: window.courseId, specializationId: window.specializationId, userCourseId: window.userCourseId, azureEnabled: window.azureEnabled, openaiEnabled: window.openaiEnabled });
    </script>";
    
    // Console log topics fetched from database
    $topicsJson = json_encode($topics);
    echo "<script>
        console.log('%c📚 Topics Fetched from Database', 'color: #198754; font-weight: bold; font-size: 14px;');
        console.log('Total Topics: " . count($topics) . "');
        console.table(" . $topicsJson . ");
        console.log('%cTopics Array:', 'color: #0dcaf0; font-weight: bold;', " . $topicsJson . ");
    </script>";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload Exam - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="Admin_uploadExam.css">
    <link rel="stylesheet" href="../../../assets/css/admin_materials.css?v=2.1">
    
    <!-- MathLive for Math Formula Rendering -->
    <link rel="stylesheet" href="https://unpkg.com/mathlive/dist/mathlive-static.css">
    <script defer src="https://unpkg.com/mathlive"></script>
    
    <style>
        /* BSU Color Palette */
        :root {
            --bsu-blue: #003366;      /* Primary Blue */
            --bsu-red: #CC0000;       /* Primary Red */
            --bsu-yellow: #FFD700;    /* Primary Yellow */
            --bsu-light-blue: #E6F3FF;
            --bsu-light-red: #FFE6E6;
            --bsu-light-yellow: #FFF9E6;
            --white: #FFFFFF;
            --light-gray: #F8F9FA;
            --border-gray: #E9ECEF;
            --text-gray: #6C757D;
            --shadow: 0 2px 10px rgba(0, 51, 102, 0.1);
            --shadow-hover: 0 4px 20px rgba(0, 51, 102, 0.15);
        }

        /* Modal Content */
        .modal-content {
            border: 1px solid var(--border-gray);
            box-shadow: var(--shadow-hover);
            border-radius: 8px;
        }
        
        /* Cards and Containers */
        .card {
            border: 1px solid var(--border-gray);
            box-shadow: var(--shadow);
            border-radius: 8px;
            transition: box-shadow 0.3s ease;
        }
        
        .card:hover {
            box-shadow: var(--shadow-hover);
        }
        
        .topic-card {
            border: 1px solid var(--border-gray);
            box-shadow: var(--shadow);
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .topic-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
            border-color: var(--bsu-blue);
        }
        
        /* Question Items */
        .question-item {
            border-bottom: 1px solid var(--border-gray);
            transition: background-color 0.3s ease;
        }
        
        .question-item:hover {
            background-color: var(--bsu-light-blue);
        }
        
        /* Button Styling */
        .btn-primary {
            background-color: var(--bsu-blue);
            border-color: var(--bsu-blue);
            box-shadow: var(--shadow);
        }
        
        .btn-primary:hover {
            background-color: #002244;
            border-color: #002244;
            box-shadow: var(--shadow-hover);
            transform: translateY(-1px);
        }
        
        /* Math Editable Input - Word-like inline math rendering */
        .math-editable-input {
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 0.375rem 0.75rem;
            min-height: 38px;
            background: white;
            cursor: text;
            outline: none;
            line-height: 1.5;
            font-size: 1rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            white-space: pre-wrap;
            word-wrap: break-word;
            width: 100%;
        }
        
        .math-editable-input:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        
        /* Make textarea-like inputs taller */
        .question-text.math-editable-input {
            min-height: 80px;
            resize: vertical;
            overflow-y: auto;
        }
        
        /* Style MathJax rendered content inside editable */
        .math-editable-input mjx-container {
            display: inline-block !important;
            margin: 0 2px;
            vertical-align: middle;
        }
        
        .math-editable-input mjx-container svg {
            vertical-align: middle;
        }
        
        /* Hide original input that is replaced */
        input[data-math-enabled="true"],
        textarea[data-math-enabled="true"] {
            display: none !important;
        }
        
        .math-input-wrapper.has-math.editing .math-edit-btn {
            background: #198754;
        }
        
        .math-input-wrapper.has-math.editing .math-edit-btn::before {
            content: '✓ ';
        }
        
        .btn-danger {
            background-color: var(--bsu-red);
            border-color: var(--bsu-red);
            box-shadow: var(--shadow);
        }
        
        .btn-danger:hover {
            background-color: #AA0000;
            border-color: #AA0000;
            box-shadow: var(--shadow-hover);
            transform: translateY(-1px);
        }
        
        .btn-warning {
            background-color: var(--bsu-yellow);
            border-color: var(--bsu-yellow);
            color: var(--bsu-blue);
            box-shadow: var(--shadow);
        }
        
        .btn-warning:hover {
            background-color: #E6C200;
            border-color: #E6C200;
            color: var(--bsu-blue);
            box-shadow: var(--shadow-hover);
            transform: translateY(-1px);
        }
        
        
        
        .section-divider {
            border-top: 2px solid var(--bsu-blue);
            margin: 2rem 0;
        }
        
        /* Badge Styling */
        .badge {
            font-weight: 500;
            letter-spacing: 0.025em;
            box-shadow: var(--shadow);
        }
        
        .bg-primary {
            background-color: var(--bsu-blue) !important;
        }
        
        .bg-danger {
            background-color: var(--bsu-red) !important;
        }
        
        .bg-warning {
            background-color: var(--bsu-yellow) !important;
            color: var(--bsu-blue) !important;
        }
        
        /* Alert Styling */
        .alert {
            border: none;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }
        
        .alert-info {
            background-color: var(--bsu-light-blue);
            color: var(--bsu-blue);
            border-left: 4px solid var(--bsu-blue);
        }
        
        .alert-danger {
            background-color: var(--bsu-light-red);
            color: var(--bsu-red);
            border-left: 4px solid var(--bsu-red);
        }
        
        .alert-warning {
            background-color: var(--bsu-light-yellow);
            color: var(--bsu-blue);
            border-left: 4px solid var(--bsu-yellow);
        }
        
        /* Form Elements */
        .form-control:focus {
            border-color: var(--bsu-blue);
            box-shadow: 0 0 0 0.2rem rgba(0, 51, 102, 0.25);
        }
        
        .form-select:focus {
            border-color: var(--bsu-blue);
            box-shadow: 0 0 0 0.2rem rgba(0, 51, 102, 0.25);
        }
        
        /* Text Colors */
        .text-bsu-blue {
            color: var(--bsu-blue) !important;
        }
        
        .text-bsu-red {
            color: var(--bsu-red) !important;
        }
        
        /* Background Colors */
        .bg-bsu-blue {
            background-color: var(--bsu-blue) !important;
            color: white !important;
        }
        
        .bg-bsu-light-blue {
            background-color: var(--bsu-light-blue) !important;
            color: var(--bsu-blue) !important;
        }
        
        /* Scrollbar */
        .modal-body::-webkit-scrollbar {
            width: 6px;
        }
        
        .modal-body::-webkit-scrollbar-track {
            background: var(--light-gray);
            border-radius: 3px;
        }
        
        .modal-body::-webkit-scrollbar-thumb {
            background: var(--bsu-blue);
            border-radius: 3px;
        }
        
        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #002244;
        }
        
        /* Smooth Transitions */
        .btn, .card, .topic-card, .question-item {
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../../../assets/images/letpro.png" alt="LET PRO Logo">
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
                <a class="nav-link" href="../../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link active" href="../../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="../../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                            <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownDashboard" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-gear"></i>
                                <span class="ms-2">Settings</span>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="settingsDropdownDashboard" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="../../backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="../../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="../../terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="../../policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>

    <div class="main-content">
        <div class="exam-header" class="col-12">
            <div class="exam-title-card" style="border-color:#03324a;">
                <a href="../view_exam/Admin_Exams.php?courseid=<?php echo urlencode($courseId ?? ''); ?>&specializationid=<?php echo urlencode($specializationId ?? ''); ?>" class="back-arrow" style="color:#03324a;">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="exams-title" style="color:#03324a;">Create New Exam</div>
            </div>
        </div>

        <!-- PDF Upload & Extraction Modal -->
        <div class="modal fade" id="pdfExtractModal" tabindex="-1" aria-labelledby="pdfExtractModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-bsu-blue" style="padding: 1.5rem; border-bottom: 2px solid var(--bsu-yellow);">
                        <div>
                            <h5 class="modal-title mb-1" id="pdfExtractModalLabel" style="font-weight: 600;">
                                <i class="bi bi-file-earmark-pdf-fill me-2"></i>Upload PDF Document
                            </h5>
                            <small style="opacity: 0.9;">Extract questions automatically using AI</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 2rem;">
                        <form id="pdfUploadForm">
                            <div class="mb-4">
                                <label for="pdfFileInput" class="form-label fw-semibold" style="color: #03324a; font-size: 14px;">
                                    <i class="bi bi-cloud-upload me-2" style="color: #198754;"></i>Select PDF File
                                </label>
                                <div class="position-relative">
                                    <input type="file" 
                                           class="form-control" 
                                           id="pdfFileInput" 
                                           accept="application/pdf" 
                                           required
                                           style="border: 2px dashed #03324a; 
                                                  border-radius: 8px; 
                                                  padding: 20px; 
                                                  font-size: 14px;
                                                  background: white;
                                                  transition: all 0.3s ease;">
                                </div>
                                <small class="text-muted mt-2 d-block">
                                    <i class="bi bi-info-circle me-1"></i>Supported format: PDF only
                                </small>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" 
                                        class="btn btn-lg" 
                                        style="background: #198754; 
                                               border: none; 
                                               color: white; 
                                               font-weight: 600; 
                                               border-radius: 8px;
                                               padding: 14px;
                                               box-shadow: 0 4px 12px rgba(25, 135, 84, 0.3);
                                               transition: all 0.3s ease;">
                                    <i class="bi bi-stars me-2"></i>Extract Questions with AI
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Loading Progress Modal -->
        <div class="modal fade" id="loadingProgressModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
                    <div class="modal-body p-0">
                        <div id="loadingProgressContent" style="background: #ffffff; padding: 48px 40px;">
                            <!-- Progress content will be injected here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Topic Identification Review Modal -->
        <div class="modal fade" id="topicReviewModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header bg-bsu-blue" style="padding: 1.5rem; border-bottom: 2px solid var(--bsu-yellow);">
                        <div>
                            <h5 class="modal-title mb-1">
                                <i class="bi bi-robot me-2"></i>AI Topic Identification Results
                            </h5>
                            <small style="opacity: 0.9;">Powered by ChatGPT-4 for LET Examinations</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 2rem;"
                        

                        <!-- Topic Review Content -->
                        <div id="topicReviewContent">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer" style="padding: 1.5rem; background: var(--light-gray); border-top: 1px solid var(--border-gray);">
                        <div class="d-flex justify-content-between w-100 align-items-center">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-lg me-2"></i>Cancel
                            </button>
                            <div class="d-flex gap-3">
                                <button type="button" class="btn btn-outline-secondary" id="skipNewTopicsFooterBtn">
                                    <i class="bi bi-skip-forward me-2"></i>Skip New Topics
                                </button>
                                <button type="button" class="btn btn-primary" id="applyTopicsBtn">
                                    <i class="bi bi-check-circle-fill me-2"></i>Apply Topics
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Explanation Generation Modal -->
        <div class="modal fade" id="explanationGenerationModal" tabindex="-1" aria-labelledby="explanationGenerationModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-bsu-blue" style="padding: 1.5rem; border-bottom: 2px solid var(--bsu-yellow);">
                        <div>
                            <h4 class="modal-title mb-0" id="explanationGenerationModalLabel" style="font-weight: 600;">
                                <i class="bi bi-robot me-2"></i>AI Explanation Generation
                            </h4>
                            <small style="opacity: 0.9;">Generate and review explanations for correct answers</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 2rem;">
                        <div class="alert alert-info">
                            <div class="d-flex align-items-start">
                                <i class="bi bi-info-circle me-2 mt-1"></i>
                                <div>
                                    <strong>What happens next:</strong>
                                    <ul class="mb-0 mt-1 ps-3" style="font-size: 13px;">
                                        <li>AI will generate explanations for why each correct answer is right</li>
                                        <li>You can review and edit any explanations before saving</li>
                                        <li>Explanations help students understand the reasoning behind correct answers</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Explanation Generation Content -->
                        <div id="explanationGenerationContent">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer border-0" style="background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); padding: 24px;">
                        <div class="d-flex justify-content-between w-100 align-items-center">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px; padding: 10px 20px; font-weight: 500;">
                                <i class="bi bi-x-lg me-2" style="font-size: 12px;"></i>Cancel
                            </button>
                            <div class="d-flex gap-3">
                                <button type="button" class="btn btn-outline-secondary" id="skipExplanationsBtn" style="border-radius: 10px; padding: 10px 20px; font-weight: 500;">
                                    <i class="bi bi-skip-forward me-2" style="font-size: 12px;"></i>Skip Explanations
                                </button>
                                <button type="button" class="btn btn-primary" id="generateExplanationsBtn" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; border-radius: 10px; padding: 10px 24px; font-weight: 500;">
                                    <i class="bi bi-robot me-2"></i>Generate Explanations
                                </button>
                                <button type="button" class="btn btn-success" id="proceedToSaveBtn" style="display: none; border-radius: 10px; padding: 10px 24px; font-weight: 500;">
                                    <i class="bi bi-check-circle-fill me-2"></i>Proceed to Save Exam
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Explanation Review Modal -->
        <div class="modal fade" id="explanationReviewModal" tabindex="-1" aria-labelledby="explanationReviewModalLabel" aria-hidden="true" data-bs-backdrop="static">
            <div class="modal-dialog modal-xl">
                <div class="modal-content" style="background: white; z-index: 1060;">
                    <div class="modal-header bg-bsu-blue" style="padding: 1.5rem; border-bottom: 2px solid var(--bsu-yellow);">
                        <div>
                            <h4 class="modal-title mb-0" id="explanationReviewModalLabel" style="font-weight: 600;">
                                <i class="bi bi-check2-square me-2"></i>Review Questions & Explanations
                            </h4>
                            <small style="opacity: 0.9;">Review and edit explanations before saving the exam</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 30px; max-height: 70vh; overflow-y: auto;">
                        <div class="alert alert-success border-0 mb-4" style="background: linear-gradient(135deg, #e8f5e8 0%, #f0fff0 100%);">
                            <div class="d-flex align-items-start">
                                <i class="bi bi-check-circle me-2 mt-1" style="color: #28a745;"></i>
                                <div style="color: #155724;">
                                    <strong>Final Review:</strong>
                                    <ul class="mb-0 mt-1 ps-3" style="font-size: 13px;">
                                        <li>Review all questions and their explanations below</li>
                                        <li>Click "Edit" to modify any explanation</li>
                                        <li>Click "Save Exam" when you're ready to finalize</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Questions Review Content -->
                        <div id="questionsReviewContent">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer border-0" style="background: linear-gradient(135deg, #f8fafc 0%, #ffffff 100%); padding: 24px;">
                        <div class="d-flex justify-content-between w-100 align-items-center">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal" style="border-radius: 10px; padding: 10px 20px; font-weight: 500;">
                                <i class="bi bi-arrow-left me-2" style="font-size: 12px;"></i>Back to Edit
                            </button>
                            <button type="button" class="btn btn-success" id="finalSaveExamBtn" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; border-radius: 10px; padding: 12px 30px; font-weight: 600;">
                                <i class="bi bi-save me-2"></i>Save Exam
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Duplicate Questions Comparison Modal -->
        <div class="modal fade" id="duplicateComparisonModal" tabindex="-1" aria-labelledby="duplicateComparisonModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header" style="background: var(--bsu-blue); color: white; padding: 1.5rem; border-bottom: 2px solid var(--bsu-yellow);">
                        <div>
                            <h4 class="modal-title mb-0" id="duplicateComparisonModalLabel" style="font-weight: 600;">
                                <i class="bi bi-exclamation-triangle me-2"></i>Duplicate Question Detected
                            </h4>
                            <small style="opacity: 0.9;">The following question already exists</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" style="padding: 2rem; background: #f8f9fa;">
                        <div id="duplicateQuestionDetails">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="modal-footer" style="padding: 1.5rem; background: white; border-top: 1px solid #dee2e6;">
                        <div class="d-flex justify-content-between w-100 align-items-center">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="padding: 0.75rem 1.5rem; font-weight: 600;">
                                <i class="bi bi-x me-2"></i>Close
                            </button>
                            <button type="button" class="btn btn-primary" id="proceedWithDuplicatesBtn" style="padding: 0.75rem 1.5rem; font-weight: 600; background: var(--bsu-blue); border-color: var(--bsu-blue);">
                                <i class="bi bi-check-circle me-2"></i>Proceed Anyway
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Layout: Manual Entry -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header" style="background:#03324a; color:#fff; display: flex; align-items: center; justify-content: space-between;">
                <span><i class="bi bi-pencil-square me-2"></i>Manual Entry</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn" id="uploadPdfBtn" style="background:#03324a; color:#fff; border:1px solid #fff;">
                        <i class="bi bi-file-earmark-pdf" style="color:#fff;"></i> <span style="color:#fff;">Upload PDF & Extract</span>
                    </button>
                    <button type="button" class="btn" id="identifyTopicsBtn" style="background:#03324a; color:#fff; border:1px solid #fff;">
                        <i class="bi bi-lightbulb" style="color:#fff;"></i> <span style="color:#fff;">Identify Topics</span>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form id="manualExamForm" method="POST" action="save_manual_exam.php">
                    <!-- Pass usercourseid if present -->
                    <?php if ($userCourseId): ?>
                        <input type="hidden" name="usercourseid" value="<?php echo htmlspecialchars($userCourseId); ?>">
                    <?php endif; ?>
                    
                    <!-- Pass exam_type if it's mock -->
                    <?php 
                    $examType = isset($_GET['type']) && strtolower($_GET['type']) === 'mock' ? 'mock' : '';
                    if ($examType === 'mock'): 
                    ?>
                        <input type="hidden" name="exam_type" value="mock">
                    <?php endif; ?>

                    
                    <!-- Exam Details Section -->
                    <div class="form-section">
                        <h5 style="color:#198754;">Exam Details</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="examTitle" class="form-label">Exam Title</label>
                                <input type="text" class="form-control" id="examTitle" name="exam_id" required>
                                
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="examStatus" class="form-label">Status</label>
                                <select class="form-select" id="examStatus" name="status" required>
                                    <option value="active">Active</option>
                                    <option value="draft" selected>Draft</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="scheduled">Scheduled</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="examDuration" class="form-label">Exam Duration</label>
                                <div class="d-flex gap-3">
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="examDurationHours" name="duration_hours" min="0" max="12" value="2">
                                        <span class="input-group-text bg-light" style="color: #6c757d; font-size: 0.9rem;">hrs</span>
                                    </div>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="examDurationMinutes" name="duration_minutes" min="0" max="59" value="0">
                                        <span class="input-group-text bg-light" style="color: #6c757d; font-size: 0.9rem;">mins</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Set exam time limit</small>
                            </div>
                        </div>

                        <!-- Exam Duration and Select Classes in same row -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label d-block">Allow Duplicate Questions on Retake</label>
                                <div class="form-check form-switch" style="padding-left: 2.5em;">
                                    <input class="form-check-input" type="checkbox" role="switch" id="repeatQuestionSwitch" name="repeat_question" value="1" style="width: 3em; height: 1.5em; cursor: pointer;">
                                    <label class="form-check-label ms-2" for="repeatQuestionSwitch" id="repeatQuestionLabel" style="cursor: pointer; font-weight: 500; color: #6c757d;">
                                        Off
                                    </label>
                                </div>
                                <small class="form-text text-muted">Allow same questions when retaking exam</small>
                            </div>
                            
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Select Classes</label>
                                <div class="dropdown" id="visibleToDropdown" style="width:100%;">
                                    <button class="btn btn-secondary dropdown-toggle w-100" type="button" id="visibleToDropdownBtn" data-bs-toggle="dropdown" aria-expanded="false" style="background:#7c858e;color:#fff;border-radius:8px;">
                                        Select Classes
                                    </button>
                                    <ul class="dropdown-menu w-100" aria-labelledby="visibleToDropdownBtn" id="visibleToDropdownMenu" style="max-height:250px;overflow-y:auto;border-radius:0 0 8px 8px;padding:0;background:#fff;border:1px solid #d1d5db;">
                                        <!-- Options will be populated by JS -->
                                    </ul>
                                </div>
                                <input type="hidden" name="visibleto" id="visibleToHidden">
                            </div>
                        </div>
                    </div>

                    <!-- Schedule Details Card (Hidden by default) -->
                    <div class="card mb-4 shadow-sm" id="scheduleDetailsCard" style="display: none;">
                        <div class="card-body" style="padding: 2rem;">
                            <h5 style="color:#198754; margin-bottom: 1.5rem; font-weight: 600;">Schedule Details</h5>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label for="scheduleStartDate" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">Start Date</label>
                                    <input type="date" class="form-control" id="scheduleStartDate" name="schedule_start_date" placeholder="dd/mm/yyyy" style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleStartTime" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">Start Time</label>
                                    <input type="text" class="form-control time-picker-24" id="scheduleStartTime" name="schedule_start_time" placeholder="HH:MM" readonly style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; cursor: pointer;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleEndDate" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">End Date</label>
                                    <input type="date" class="form-control" id="scheduleEndDate" name="schedule_end_date" placeholder="dd/mm/yyyy" style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleEndTime" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">End Time</label>
                                    <input type="text" class="form-control time-picker-24" id="scheduleEndTime" name="schedule_end_time" placeholder="HH:MM" readonly style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Questions Container -->
                    <div id="questionsContainer">
                    <!-- Initial question block will be added by JavaScript -->
                </div>

                    <!-- Pagination Controls -->
                    <div id="paginationContainer" class="mb-4" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <div>
                                <span class="text-muted" style="font-weight: 500;">
                                    <i class="bi bi-list-ol me-1" style="color: #03324a;"></i>
                                    Showing <strong style="color: #03324a;"><span id="questionRange"></span></strong> of <strong style="color: #03324a;"><span id="totalQuestions"></span></strong> questions
                                </span>
                            </div>
                            <nav aria-label="Question pagination">
                                <ul class="pagination mb-0" id="paginationButtons" style="flex-wrap: wrap; gap: 5px;">
                                    <!-- Page buttons will be dynamically generated here -->
                                </ul>
                            </nav>
                        </div>
                        <style>
                            #paginationButtons .page-link {
                                transition: all 0.3s ease;
                                font-weight: 500;
                                min-width: 40px;
                                text-align: center;
                                border-radius: 8px !important;
                                margin: 0 2px;
                            }
                            #paginationButtons .page-item:not(.disabled) .page-link:hover {
                                background-color: #03324a;
                                color: white;
                                transform: translateY(-2px);
                                box-shadow: 0 4px 8px rgba(3, 50, 74, 0.2);
                            }
                            #paginationButtons .page-item.active .page-link {
                                box-shadow: 0 4px 12px rgba(3, 50, 74, 0.3);
                                font-weight: 600;
                            }
                            #paginationButtons .page-item.disabled .page-link {
                                opacity: 0.5;
                                cursor: not-allowed;
                            }
                            #paginationButtons .page-item {
                                margin: 0;
                            }
                        </style>
                    </div>

                    <!-- Add Question Button moved below questions list -->
                    <div class="mb-3 d-flex align-items-center gap-3">
                        <label class="form-label mb-0">Add Question:</label>
                        <button type="button" class="btn btn-primary btn-sm" id="addNewBtn" style="background:#03324a; border-color:#03324a;">
                            <i class="bi bi-plus-circle"></i> New
                        </button>
                    </div>

                    <div class="d-flex justify-content-end mb-4">
                        <button type="button" id="nextBtn" class="save-btn" style="background:#198754;">
                            Next
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
    </div>

    <!-- Templates for dynamic content -->
    <template id="questionBlockTemplate">
        <div class="question-block">
            <span class="question-number">1</span>
            <button type="button" class="remove-question" title="Remove question">
                <i class="bi bi-trash"></i>
            </button>
            <div class="mb-3">
                <label class="form-label">Question</label>
                <div class="input-with-button" style="position: relative;">
                    <textarea class="form-control question-text" name="questions[0][question]" rows="3" placeholder="Enter question text" style="padding-right: 50px;"></textarea>
                    <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 5px; z-index: 10;">
                        <i class="bi bi-calculator"></i>
                    </button>
                </div>
                <div class="mt-2">
                    <label class="form-label">Question Image (optional)</label>
                    <input type="file" accept="image/*" name="questions[0][question_img]" class="form-control form-control-sm">
                </div>
                
            </div>
            
            <div class="mb-2">
                <label class="form-label">Options</label>
                
                <div class="option-row">
                    <span class="option-letter">A</span>
                    <div class="option-input">
                        <div class="position-relative">
                            <input type="text" class="form-control choice-a" name="questions[0][a]" placeholder="Option A text" style="padding-right: 40px;">
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                <i class="bi bi-calculator"></i>
                            </button>
                        </div>
                        <input type="file" accept="image/*" name="questions[0][a_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                    </div>
                </div>

                <div class="option-row">
                    <span class="option-letter">B</span>
                    <div class="option-input">
                        <div class="position-relative">
                            <input type="text" class="form-control choice-b" name="questions[0][b]" placeholder="Option B text" style="padding-right: 40px;">
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                <i class="bi bi-calculator"></i>
                            </button>
                        </div>
                        <input type="file" accept="image/*" name="questions[0][b_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                    </div>
                </div>

                <div class="option-row">
                    <span class="option-letter">C</span>
                    <div class="option-input">
                        <div class="position-relative">
                            <input type="text" class="form-control choice-c" name="questions[0][c]" placeholder="Option C text" style="padding-right: 40px;">
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                <i class="bi bi-calculator"></i>
                            </button>
                        </div>
                        <input type="file" accept="image/*" name="questions[0][c_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                    </div>
                </div>

                <div class="option-row">
                    <span class="option-letter">D</span>
                    <div class="option-input">
                        <div class="position-relative">
                            <input type="text" class="form-control choice-d" name="questions[0][d]" placeholder="Option D text" style="padding-right: 40px;">
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                <i class="bi bi-calculator"></i>
                            </button>
                        </div>
                        <input type="file" accept="image/*" name="questions[0][d_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                    </div>
                </div>
            </div>
            
            <div class="correct-answer-group">
                <label class="form-label">Correct Answer</label>
                <div class="d-flex">
                    <div class="form-check correct-answer-option">
                        <input class="form-check-input" type="radio" name="questions[0][correct_ans]" value="a" required>
                        <label class="form-check-label correct-answer-label">A</label>
                    </div>
                    <div class="form-check correct-answer-option">
                        <input class="form-check-input" type="radio" name="questions[0][correct_ans]" value="b">
                        <label class="form-check-label correct-answer-label">B</label>
                    </div>
                    <div class="form-check correct-answer-option">
                        <input class="form-check-input" type="radio" name="questions[0][correct_ans]" value="c">
                        <label class="form-check-label correct-answer-label">C</label>
                    </div>
                    <div class="form-check correct-answer-option">
                        <input class="form-check-input" type="radio" name="questions[0][correct_ans]" value="d">
                        <label class="form-check-label correct-answer-label">D</label>
                    </div>
                </div>
            </div>
            
            <!-- Topic and Points in same row -->
            <div class="row mt-3">
                <div class="col-md-8">
                    <label for="questionTopic" class="form-label">Topic <span style="color:red">*</span></label>
                    <select class="form-select" name="questions[0][topic]" required>
                        <option value="">-- Select Topic --</option>
                        <?php foreach ($topics as $topic): ?>
                        <option value="<?php echo $topic['topicid']; ?>"><?php echo htmlspecialchars($topic['topic_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="questionPoints" class="form-label">Points <span style="color:red">*</span></label>
                    <input type="number" class="form-control question-points" name="questions[0][points]" value="1" min="0.5" max="100" step="0.5" required>
                    <small class="form-text text-muted">Points for this question</small>
                </div>
            </div>
            
            <!-- Explanation field - optional manual entry -->
            <div class="mt-3">
                <label class="form-label">
                    Explanation (Optional)
                    <small class="text-muted">- Leave blank to auto-generate with AI</small>
                </label>
                <textarea class="form-control question-explanation" name="questions[0][explanation]" rows="3" placeholder="Type your explanation here, or leave blank to generate automatically with AI..."></textarea>
                <small class="form-text text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    If provided, this explanation will be used instead of AI-generated one
                </small>
            </div>
        </div>
    </template>

    <!-- Math Helper Modal -->
    <div class="modal fade" id="mathHelperModal" tabindex="-1" aria-labelledby="mathHelperModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 700px; z-index: 1061;">
            <div class="modal-content" style="z-index: 1062; position: relative; background: white;">
                <div class="modal-header" style="background: var(--bsu-blue); color: white; padding: 1rem 1.5rem;">
                    <h5 class="modal-title" id="mathHelperModalLabel">
                        <i class="bi bi-calculator-fill me-2"></i>Insert Math Formula
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 1.5rem; max-height: calc(100vh - 350px); overflow-y: auto;">
                    <div class="alert alert-info mb-3" style="padding: 0.75rem;">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <strong>Instructions:</strong> Type your formula and click Insert.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Math Formula Editor</label>
                        <div id="mathFieldContainer"></div>
                        <small class="text-muted d-block mt-2">
                            <strong>Examples:</strong> \frac{a}{b}, x^2, \sqrt{x}, \alpha, \beta, \begin{pmatrix}a & b\\c & d\end{pmatrix}
                        </small>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 1rem 1.5rem; border-top: 1px solid #dee2e6;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="insertMathBtn" style="background: var(--bsu-blue); border: none;">
                        <i class="bi bi-check-circle me-1"></i>Insert Formula
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        /* Virtual keyboard styling - Force to bottom */
        .ML__keyboard,
        .MLK__keyboard,
        [class*="keyboard"] {
            position: fixed !important;
            bottom: 0 !important;
            top: auto !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            z-index: 1070 !important;
            max-height: 280px !important;
            margin: 0 !important;
            transform: none !important;
        }
        
        /* Ensure keyboard container is also fixed */
        .ML__keyboard-container,
        div[class*="keyboard-container"] {
            position: fixed !important;
            bottom: 0 !important;
            top: auto !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 1070 !important;
        }
        
        /* Override any inline styles that might set top positioning */
        body .ML__keyboard[style*="top"],
        body .MLK__keyboard[style*="top"] {
            top: auto !important;
            bottom: 0 !important;
        }
        
        /* Modal backdrop */
        .modal-backdrop {
            z-index: 1055 !important;
            opacity: 0.5 !important;
        }
        
        /* Prevent multiple backdrops */
        .modal-backdrop.show ~ .modal-backdrop {
            display: none !important;
        }
        
        /* Math Helper Modal */
        #mathHelperModal {
            z-index: 1060 !important;
        }
        
        #mathHelperModal .modal-dialog {
            z-index: 1061 !important;
            position: relative;
        }
        
        #mathHelperModal .modal-content {
            z-index: 1062 !important;
            position: relative;
            background: white !important;
        }
        
        /* PDF Extract Modal */
        #pdfExtractModal {
            z-index: 1060 !important;
        }
        
        #pdfExtractModal .modal-dialog {
            z-index: 1061 !important;
            position: relative;
        }
        
        #pdfExtractModal .modal-content {
            z-index: 1062 !important;
            position: relative;
            background: white !important;
        }
        
        /* Loading Progress Modal */
        #loadingProgressModal {
            z-index: 1065 !important;
        }
        
        #loadingProgressModal .modal-dialog {
            z-index: 1066 !important;
            position: relative;
        }
        
        #loadingProgressModal .modal-content {
            z-index: 1067 !important;
            position: relative;
            background: white !important;
        }
        
        /* Topic Review Modal */
        #topicReviewModal {
            z-index: 1065 !important;
        }
        
        #topicReviewModal .modal-dialog {
            z-index: 1066 !important;
            position: relative;
        }
        
        #topicReviewModal .modal-content {
            z-index: 1067 !important;
            position: relative;
            background: white !important;
        }
        
        /* Explanation Review Modal */
        #explanationReviewModal {
            z-index: 1056 !important;
        }
        
        #explanationReviewModal .modal-backdrop {
            opacity: 0.5 !important;
        }
        
        #explanationReviewModal .modal-content {
            background: white !important;
            position: relative;
            z-index: 1056 !important;
        }
        
        #mathHelperModal .modal-dialog {
            margin: 1.75rem auto;
            margin-bottom: 300px !important;
        }
        
        /* Math field styling */
        #mathFieldContainer math-field {
            width: 100%;
            min-height: 60px;
            font-size: 1.2em;
            padding: 10px;
            border: 2px solid #ced4da;
            border-radius: 6px;
            display: block;
        }
        
        #mathFieldContainer math-field:focus {
            border-color: var(--bsu-blue);
            outline: none;
        }
        
        /* Prevent body scroll when modal open */
        body.modal-open {
            overflow: hidden;
        }
        
        /* Custom 24-hour time picker styles */
        .time-picker-dropdown {
            position: absolute;
            background: white;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            z-index: 1070;
            display: none;
            min-width: 200px;
        }
        
        .time-picker-dropdown.show {
            display: block;
        }
        
        .time-picker-header {
            padding: 10px;
            background: #03324a;
            color: white;
            font-weight: 600;
            text-align: center;
            border-radius: 0.375rem 0.375rem 0 0;
        }
        
        .time-picker-body {
            display: flex;
            padding: 10px;
        }
        
        .time-picker-column {
            flex: 1;
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
            margin: 0 5px;
        }
        
        .time-picker-column:first-child {
            margin-left: 0;
        }
        
        .time-picker-column:last-child {
            margin-right: 0;
        }
        
        .time-picker-item {
            padding: 8px 12px;
            cursor: pointer;
            text-align: center;
            transition: background-color 0.2s;
        }
        
        .time-picker-item:hover {
            background-color: #E6F3FF;
        }
        
        .time-picker-item.selected {
            background-color: #03324a;
            color: white;
            font-weight: 600;
        }
        
        .time-picker-item.disabled {
            color: #ccc;
            cursor: not-allowed;
            pointer-events: none;
        }
        
        .time-picker-column::-webkit-scrollbar {
            width: 6px;
        }
        
        .time-picker-column::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .time-picker-column::-webkit-scrollbar-thumb {
            background: #03324a;
            border-radius: 3px;
        }
        
        .time-picker-24 {
            cursor: pointer;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    
    <!-- Custom Modules -->
    <script src="math-helper-mathlive.js"></script>
    <script src="pagination.js"></script>
    <script src="question-manager.js"></script>
    <script src="dropdown-manager.js"></script>
    <script src="topic-identifier.js"></script>
    <script src="duplicate-checker.js"></script>
    <script src="explanation-generator.js"></script>
    
    <script>
        // =====================================================
        // MAIN INITIALIZATION
        // =====================================================
        document.addEventListener('DOMContentLoaded', function() {
            
            // =====================================================
            // VARIABLE DECLARATIONS
            // =====================================================
            
            // DOM Elements
            var uploadPdfBtn = document.getElementById('uploadPdfBtn');2
            var pdfExtractModal = new bootstrap.Modal(document.getElementById('pdfExtractModal'));
            var loadingProgressModal = new bootstrap.Modal(document.getElementById('loadingProgressModal'));
            var topicReviewModal = new bootstrap.Modal(document.getElementById('topicReviewModal'));
            var explanationGenerationModal = new bootstrap.Modal(document.getElementById('explanationGenerationModal'));
            var explanationReviewModal = new bootstrap.Modal(document.getElementById('explanationReviewModal'));
            var pdfUploadForm = document.getElementById('pdfUploadForm');
            var pdfFileInput = document.getElementById('pdfFileInput');
            var loadingProgressContent = document.getElementById('loadingProgressContent');
            var questionTemplate = document.getElementById('questionBlockTemplate');
            var questionsContainer = document.getElementById('questionsContainer');
            var manualExamForm = document.getElementById('manualExamForm');
            var addNewBtn = document.getElementById('addNewBtn');
            
            // Question Management
            var questionCounter = 0;
            
            // Topic Identification Storage
            var extractedQuestionsData = [];
            var topicIdentificationData = null;
            
            // Pagination Configuration
            const questionsPerPage = 10;
            let currentPage = 1;
            let allQuestions = [];
            
            // =====================================================
            // MODULE INITIALIZATION
            // =====================================================
            
            // Math helper initializes automatically via DOMContentLoaded

            // Initialize dropdown manager (auto-populates on DOMContentLoaded)
            // DropdownManager handles class list fetching and checkbox logic
            
            // Initialize pagination (10 questions per page)
            if (typeof Pagination !== 'undefined') {
                Pagination.init(questionsContainer, questionsPerPage);
            }
            
            // Initialize question manager
            if (typeof QuestionManager !== 'undefined') {
                QuestionManager.init(questionsContainer, questionTemplate, addNewBtn);
            }
            
            // Initialize topic identifier
            if (typeof TopicIdentifier !== 'undefined') {
                TopicIdentifier.init(questionsContainer, questionTemplate, topicReviewModal);
            }
            
            // Initialize explanation generator
            if (typeof ExplanationGenerator !== 'undefined') {
                ExplanationGenerator.init(explanationGenerationModal);
            }

            // =====================================================
            // EXAM STATUS CHANGE HANDLER (SHOW/HIDE SCHEDULE CARD)
            // =====================================================
            const examStatusSelect = document.getElementById('examStatus');
            const scheduleDetailsCard = document.getElementById('scheduleDetailsCard');
            const scheduleStartDate = document.getElementById('scheduleStartDate');
            const scheduleStartTime = document.getElementById('scheduleStartTime');
            const scheduleEndDate = document.getElementById('scheduleEndDate');
            const scheduleEndTime = document.getElementById('scheduleEndTime');
            
            // =====================================================
            // CUSTOM 24-HOUR TIME PICKER
            // =====================================================
            
            function create24HourTimePicker(inputElement) {
                let dropdown = null;
                let selectedHour = null;
                let selectedMinute = null;
                let minTime = null;
                
                function createDropdown() {
                    dropdown = document.createElement('div');
                    dropdown.className = 'time-picker-dropdown';
                    
                    const header = document.createElement('div');
                    header.className = 'time-picker-header';
                    header.textContent = 'Select Time (24-hour)';
                    
                    const body = document.createElement('div');
                    body.className = 'time-picker-body';
                    
                    // Hours column (00-23)
                    const hoursCol = document.createElement('div');
                    hoursCol.className = 'time-picker-column';
                    const hoursHeader = document.createElement('div');
                    hoursHeader.className = 'time-picker-item';
                    hoursHeader.style.fontWeight = 'bold';
                    hoursHeader.style.position = 'sticky';
                    hoursHeader.style.top = '0';
                    hoursHeader.style.background = 'white';
                    hoursHeader.style.borderBottom = '2px solid #dee2e6';
                    hoursHeader.textContent = 'Hour';
                    hoursCol.appendChild(hoursHeader);
                    
                    for (let i = 0; i < 24; i++) {
                        const item = document.createElement('div');
                        item.className = 'time-picker-item';
                        item.textContent = String(i).padStart(2, '0');
                        item.dataset.value = i;
                        item.dataset.column = 'hour';
                        item.addEventListener('click', function() {
                            if (!this.classList.contains('disabled')) {
                                selectedHour = parseInt(this.dataset.value);
                                updateSelection();
                                updateInputValue();
                            }
                        });
                        hoursCol.appendChild(item);
                    }
                    
                    // Minutes column (00-59)
                    const minutesCol = document.createElement('div');
                    minutesCol.className = 'time-picker-column';
                    const minutesHeader = document.createElement('div');
                    minutesHeader.className = 'time-picker-item';
                    minutesHeader.style.fontWeight = 'bold';
                    minutesHeader.style.position = 'sticky';
                    minutesHeader.style.top = '0';
                    minutesHeader.style.background = 'white';
                    minutesHeader.style.borderBottom = '2px solid #dee2e6';
                    minutesHeader.textContent = 'Minute';
                    minutesCol.appendChild(minutesHeader);
                    
                    for (let i = 0; i < 60; i++) {
                        const item = document.createElement('div');
                        item.className = 'time-picker-item';
                        item.textContent = String(i).padStart(2, '0');
                        item.dataset.value = i;
                        item.dataset.column = 'minute';
                        item.addEventListener('click', function() {
                            if (!this.classList.contains('disabled')) {
                                selectedMinute = parseInt(this.dataset.value);
                                updateSelection();
                                updateInputValue();
                            }
                        });
                        minutesCol.appendChild(item);
                    }
                    
                    body.appendChild(hoursCol);
                    body.appendChild(minutesCol);
                    dropdown.appendChild(header);
                    dropdown.appendChild(body);
                    document.body.appendChild(dropdown);
                }
                
                function updateSelection() {
                    if (!dropdown) return;
                    
                    const items = dropdown.querySelectorAll('.time-picker-item[data-column]');
                    items.forEach(item => {
                        item.classList.remove('selected');
                        const value = parseInt(item.dataset.value);
                        const column = item.dataset.column;
                        
                        if (column === 'hour' && value === selectedHour) {
                            item.classList.add('selected');
                            item.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        } else if (column === 'minute' && value === selectedMinute) {
                            item.classList.add('selected');
                            item.scrollIntoView({ block: 'center', behavior: 'smooth' });
                        }
                    });
                    
                    applyTimeRestrictions();
                }
                
                function applyTimeRestrictions() {
                    if (!dropdown || !minTime) return;
                    
                    const [minHour, minMinute] = minTime.split(':').map(Number);
                    const items = dropdown.querySelectorAll('.time-picker-item[data-column]');
                    
                    items.forEach(item => {
                        const value = parseInt(item.dataset.value);
                        const column = item.dataset.column;
                        
                        if (column === 'hour') {
                            // Disable hours before minimum hour
                            if (value < minHour) {
                                item.classList.add('disabled');
                            } else {
                                item.classList.remove('disabled');
                            }
                        } else if (column === 'minute') {
                            // If selected hour equals minimum hour, disable minutes before minimum minute
                            if (selectedHour === minHour && value < minMinute) {
                                item.classList.add('disabled');
                            } else {
                                item.classList.remove('disabled');
                            }
                        }
                    });
                }
                
                function updateInputValue() {
                    if (selectedHour !== null && selectedMinute !== null) {
                        const timeString = String(selectedHour).padStart(2, '0') + ':' + String(selectedMinute).padStart(2, '0');
                        inputElement.value = timeString;
                        
                        // Trigger change event
                        const event = new Event('change', { bubbles: true });
                        inputElement.dispatchEvent(event);
                    }
                }
                
                function positionDropdown() {
                    if (!dropdown) return;
                    
                    const rect = inputElement.getBoundingClientRect();
                    dropdown.style.left = rect.left + 'px';
                    dropdown.style.top = (rect.bottom + 5) + 'px';
                    dropdown.style.width = rect.width + 'px';
                }
                
                function showDropdown() {
                    if (!dropdown) {
                        createDropdown();
                    }
                    
                    // Parse current value if exists
                    if (inputElement.value) {
                        const [hour, minute] = inputElement.value.split(':').map(Number);
                        selectedHour = hour;
                        selectedMinute = minute;
                    } else {
                        // Default to current time
                        const now = new Date();
                        selectedHour = now.getHours();
                        selectedMinute = now.getMinutes();
                    }
                    
                    updateSelection();
                    positionDropdown();
                    dropdown.classList.add('show');
                }
                
                function hideDropdown() {
                    if (dropdown) {
                        dropdown.classList.remove('show');
                    }
                }
                
                // Set minimum time
                function setMinTime(time) {
                    minTime = time;
                    if (dropdown && dropdown.classList.contains('show')) {
                        applyTimeRestrictions();
                    }
                }
                
                // Event listeners
                inputElement.addEventListener('click', function(e) {
                    e.stopPropagation();
                    showDropdown();
                });
                
                document.addEventListener('click', function(e) {
                    if (dropdown && !dropdown.contains(e.target) && e.target !== inputElement) {
                        hideDropdown();
                    }
                });
                
                window.addEventListener('resize', function() {
                    if (dropdown && dropdown.classList.contains('show')) {
                        positionDropdown();
                    }
                });
                
                return {
                    setMinTime: setMinTime,
                    hide: hideDropdown
                };
            }
            
            // Initialize time pickers
            let startTimePicker = null;
            let endTimePicker = null;
            
            if (scheduleStartTime) {
                startTimePicker = create24HourTimePicker(scheduleStartTime);
            }
            
            if (scheduleEndTime) {
                endTimePicker = create24HourTimePicker(scheduleEndTime);
            }
            
            // =====================================================
            // END OF CUSTOM 24-HOUR TIME PICKER
            // =====================================================

            // Set minimum date/time for start date to today
            if (scheduleStartDate) {
                var today = new Date();
                var todayString = today.toISOString().split('T')[0];
                scheduleStartDate.setAttribute('min', todayString);
            }

            // Initialize schedule UI state based on status dropdown
            if (examStatusSelect && scheduleDetailsCard) {
                examStatusSelect.addEventListener('change', function() {
                    if (this.value === 'scheduled') {
                        scheduleDetailsCard.style.display = 'block';
                        // Make schedule fields required when scheduled is selected
                        if (scheduleStartDate) scheduleStartDate.setAttribute('required', 'required');
                        if (scheduleStartTime) scheduleStartTime.setAttribute('required', 'required');
                        if (scheduleEndDate) scheduleEndDate.setAttribute('required', 'required');
                        if (scheduleEndTime) scheduleEndTime.setAttribute('required', 'required');
                    } else {
                        scheduleDetailsCard.style.display = 'none';
                        // Remove required attribute when not scheduled
                        if (scheduleStartDate) scheduleStartDate.removeAttribute('required');
                        if (scheduleStartTime) scheduleStartTime.removeAttribute('required');
                        if (scheduleEndDate) scheduleEndDate.removeAttribute('required');
                        if (scheduleEndTime) scheduleEndTime.removeAttribute('required');
                    }
                });
                
                // Set initial visibility
                scheduleDetailsCard.style.display = examStatusSelect.value === 'scheduled' ? 'block' : 'none';
            }

            // Date/Time validation: Start date cannot be in the past
            if (scheduleStartDate && scheduleStartTime && startTimePicker) {
                // Set minimum time for start time when today is selected
                function updateStartTimeMin() {
                    var selectedDate = scheduleStartDate.value;
                    if (selectedDate) {
                        var today = new Date();
                        var todayString = today.toISOString().split('T')[0];
                        
                        // If selected date is today, set min time to current time
                        if (selectedDate === todayString) {
                            var hours = String(today.getHours()).padStart(2, '0');
                            var minutes = String(today.getMinutes()).padStart(2, '0');
                            var currentTime = hours + ':' + minutes;
                            startTimePicker.setMinTime(currentTime);
                        } else {
                            // If date is in the future, remove time restriction
                            startTimePicker.setMinTime(null);
                        }
                    }
                }
                
                function validateStartDateTime() {
                    var startDate = scheduleStartDate.value;
                    var startTime = scheduleStartTime.value;
                    
                    if (startDate && startTime) {
                        var selectedDateTime = new Date(startDate + 'T' + startTime);
                        var now = new Date();
                        
                        if (selectedDateTime < now) {
                            scheduleStartDate.setCustomValidity('Start date and time cannot be in the past');
                            scheduleStartTime.setCustomValidity('Start date and time cannot be in the past');
                        } else {
                            scheduleStartDate.setCustomValidity('');
                            scheduleStartTime.setCustomValidity('');
                            // Update end date minimum
                            if (scheduleEndDate) {
                                scheduleEndDate.setAttribute('min', startDate);
                            }
                        }
                    }
                }
                
                scheduleStartDate.addEventListener('change', function() {
                    updateStartTimeMin();
                    validateStartDateTime();
                });
                scheduleStartTime.addEventListener('change', validateStartDateTime);
            }

            // Date/Time validation: End date cannot be before start date
            if (scheduleEndDate && scheduleEndTime && endTimePicker) {
                // Set minimum date for end date to match start date
                scheduleStartDate.addEventListener('change', function() {
                    if (scheduleEndDate) {
                        scheduleEndDate.setAttribute('min', this.value);
                        // If current end date is before new start date, clear it
                        if (scheduleEndDate.value && scheduleEndDate.value < this.value) {
                            scheduleEndDate.value = '';
                            scheduleEndTime.value = '';
                        }
                    }
                });
                
                // Validate end date is not before start date
                scheduleEndDate.addEventListener('change', function() {
                    if (scheduleStartDate.value && this.value < scheduleStartDate.value) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Invalid Date',
                            text: 'End date cannot be before start date.'
                        });
                        this.value = '';
                        scheduleEndTime.value = '';
                    }
                });
                
                // Set minimum time for end time based on start date/time
                function updateEndTimeMin() {
                    var startDate = scheduleStartDate.value;
                    var startTime = scheduleStartTime.value;
                    var endDate = scheduleEndDate.value;
                    
                    if (startDate && endDate && startDate === endDate && startTime) {
                        endTimePicker.setMinTime(startTime);
                    } else {
                        endTimePicker.setMinTime(null);
                    }
                }
                
                function validateEndDateTime() {
                    var startDate = scheduleStartDate.value;
                    var startTime = scheduleStartTime.value;
                    var endDate = scheduleEndDate.value;
                    var endTime = scheduleEndTime.value;
                    
                    if (startDate && startTime && endDate && endTime) {
                        var startDateTime = new Date(startDate + 'T' + startTime);
                        var endDateTime = new Date(endDate + 'T' + endTime);
                        
                        if (endDateTime <= startDateTime) {
                            scheduleEndDate.setCustomValidity('End date and time must be after start date and time');
                            scheduleEndTime.setCustomValidity('End date and time must be after start date and time');
                        } else {
                            scheduleEndDate.setCustomValidity('');
                            scheduleEndTime.setCustomValidity('');
                        }
                    }
                }
                
                scheduleEndDate.addEventListener('change', function() {
                    updateEndTimeMin();
                    validateEndDateTime();
                });
                scheduleEndTime.addEventListener('change', validateEndDateTime);
                
                // Also revalidate end date when start date changes
                if (scheduleStartDate && scheduleStartTime) {
                    scheduleStartDate.addEventListener('change', function() {
                        updateEndTimeMin();
                        validateEndDateTime();
                    });
                    scheduleStartTime.addEventListener('change', function() {
                        updateEndTimeMin();
                        validateEndDateTime();
                    });
                }
            }

            // =====================================================
            // REPEAT QUESTION TOGGLE HANDLER
            // =====================================================
            const repeatQuestionSwitch = document.getElementById('repeatQuestionSwitch');
            const repeatQuestionLabel = document.getElementById('repeatQuestionLabel');
            
            if (repeatQuestionSwitch && repeatQuestionLabel) {
                repeatQuestionSwitch.addEventListener('change', function() {
                    if (this.checked) {
                        repeatQuestionLabel.textContent = 'On';
                        repeatQuestionLabel.style.color = '#198754';
                        repeatQuestionLabel.style.fontWeight = '600';
                    } else {
                        repeatQuestionLabel.textContent = 'Off';
                        repeatQuestionLabel.style.color = '#6c757d';
                        repeatQuestionLabel.style.fontWeight = '500';
                    }
                });
            }

            // =====================================================
            // PDF UPLOAD & EXTRACTION FUNCTIONALITY
            // =====================================================
            
            /**
             * Opens PDF upload modal when button is clicked
             */
            /**
             * Opens PDF upload modal when button is clicked
             */
            uploadPdfBtn.addEventListener('click', function() {
                // Check if Azure is enabled
                if (!window.azureEnabled) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Feature Not Available',
                        text: 'PDF extraction feature is currently disabled. Please enable Azure Document Intelligence in Advanced Settings.',
                        confirmButtonColor: '#0d6efd'
                    });
                    return;
                }
                
                pdfExtractModal.show();
                pdfFileInput.value = '';
            });

            /**
             * Identify Topics button handler
             * Collects manually entered questions and performs topic identification
             */
            document.getElementById('identifyTopicsBtn').addEventListener('click', async function() {
                console.log('[Identify Topics] Button clicked');
                
                // Check if OpenAI is enabled
                if (!window.openaiEnabled) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Feature Not Available',
                        text: 'Topic identification feature is currently disabled. Please enable OpenAI in Advanced Settings.',
                        confirmButtonColor: '#0d6efd'
                    });
                    return;
                }
                
                // Get all question blocks
                const questionBlocks = document.querySelectorAll('.question-block');
                
                if (questionBlocks.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Questions Found',
                        text: 'Please add some questions first before identifying topics.',
                        confirmButtonColor: '#0d6efd'
                    });
                    return;
                }
                
                // Collect questions data
                const questionsData = [];
                questionBlocks.forEach((block, index) => {
                    const questionText = block.querySelector('.question-text')?.textContent?.trim() || 
                                       block.querySelector('textarea[name*="[question]"]')?.value?.trim() || '';
                    
                    const choiceA = block.querySelector('input[name*="[a]"]')?.value?.trim() || '';
                    const choiceB = block.querySelector('input[name*="[b]"]')?.value?.trim() || '';
                    const choiceC = block.querySelector('input[name*="[c]"]')?.value?.trim() || '';
                    const choiceD = block.querySelector('input[name*="[d]"]')?.value?.trim() || '';
                    
                    // Only include questions that have content
                    if (questionText || choiceA || choiceB || choiceC || choiceD) {
                        questionsData.push({
                            question: questionText,
                            a: choiceA,
                            b: choiceB,
                            c: choiceC,
                            d: choiceD
                        });
                    }
                });
                
                if (questionsData.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'No Valid Questions',
                        text: 'Please enter question content before identifying topics.',
                        confirmButtonColor: '#0d6efd'
                    });
                    return;
                }
                
                console.log('[Identify Topics] Collected ' + questionsData.length + ' questions');
                
                // Store questions data globally for use in topic review
                extractedQuestionsData = questionsData;
                
                // Perform topic identification
                await performTopicIdentification();
            });

            /**
             * Handles PDF upload form submission
             * - Validates file selection
             * - Shows loading modal with progress tracking
             * - Sends file to backend via XMLHttpRequest
             * - Tracks upload progress (1-50%) and processing progress (50-100%)
             * - Populates extracted questions into the form
             */
            pdfUploadForm.addEventListener('submit', function(e) {
                e.preventDefault();
                console.log('[PDF Extract] Submit triggered');
                
                // Validate file selection
                const file = pdfFileInput.files[0];
                if (!file) {
                    console.log('[PDF Extract] No file selected');
                    Swal.fire({ 
                        icon: 'error', 
                        title: 'No file selected', 
                        text: 'Please select a PDF file.' 
                    });
                    return;
                }
                console.log('[PDF Extract] File selected:', file.name, 'size:', file.size, 'type:', file.type);
                
                // Close upload modal and show loading modal
                pdfExtractModal.hide();
                setTimeout(() => {
                    loadingProgressModal.show();
                }, 300);
                
                // =====================================================
                // PROGRESS BAR UI GENERATION
                // =====================================================
                loadingProgressContent.innerHTML = `
                    <div class="text-center mb-4">
                        <div class="d-inline-block position-relative mb-3">
                            <div class="spinner-border" role="status" style="width: 60px; height: 60px; border-width: 4px; color: #03324a; opacity: 0.15;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <div class="position-absolute top-50 start-50 translate-middle">
                                <i class="bi bi-file-earmark-text-fill" style="font-size: 28px; color: #198754;"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold mb-2 text-bsu-blue">Processing Your Document</h4>
                        <p class="text-muted mb-0" style="font-size: 14px;">Powered by Azure Document Intelligence AI</p>
                    </div>
                    
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-semibold text-bsu-blue" style="font-size: 15px;" id="pdfProgressText">Initializing...</span>
                            <span class="badge rounded-pill px-3 py-2 bg-bsu-blue" style="font-size: 14px; font-weight: 600;" id="pdfProgressPercent">1%</span>
                        </div>
                        
                        <div class="position-relative" style="height: 10px; background: #e9ecef; border-radius: 10px; overflow: hidden;">
                            <div id="pdfProgressBar" 
                                 class="position-absolute h-100" 
                                 style="width: 1%; 
                                        background: var(--bsu-blue); 
                                        transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                                        box-shadow: 0 0 15px rgba(25, 135, 84, 0.4);
                                        border-radius: 10px;">
                            </div>
                            <div class="position-absolute w-100 h-100" style="background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent); animation: shimmer 2s infinite;"></div>
                        </div>
                        <div class="mt-2 text-center">
                            <small class="text-muted" style="font-size: 12px;">
                                <i class="bi bi-hourglass-split me-1"></i><span id="pdfStageText">Preparing upload...</span>
                            </small>
                        </div>
                    </div>
                    
                    <div class="row g-3 text-center">
                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background: #f8f9fa; border: 2px solid #e9ecef;">
                                <div id="statusIcon1" class="mb-2">
                                    <div class="spinner-border spinner-border-sm" role="status" style="width: 20px; height: 20px; color: #03324a;"></div>
                                </div>
                                <small class="fw-semibold d-block" style="font-size: 12px; color: #03324a;">Upload</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background: #f8f9fa; border: 2px solid #e9ecef;">
                                <div id="statusIcon2" class="mb-2">
                                    <i class="bi bi-hourglass-split text-muted" style="font-size: 20px;"></i>
                                </div>
                                <small class="fw-semibold d-block" style="font-size: 12px; color: #6c757d;">Process</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 rounded-3" style="background: #f8f9fa; border: 2px solid #e9ecef;">
                                <div id="statusIcon3" class="mb-2">
                                    <i class="bi bi-hourglass-split text-muted" style="font-size: 20px;"></i>
                                </div>
                                <small class="fw-semibold d-block" style="font-size: 12px; color: #6c757d;">Extract</small>
                            </div>
                        </div>
                    </div>
                    
                    <style>
                        @keyframes shimmer {
                            0% { transform: translateX(-100%); }
                            100% { transform: translateX(100%); }
                        }
                    </style>
                `;

                // Get progress bar DOM elements
                const pdfProgressBar = document.getElementById('pdfProgressBar');
                const pdfProgressPercent = document.getElementById('pdfProgressPercent');
                const pdfProgressText = document.getElementById('pdfProgressText');
                const pdfStageText = document.getElementById('pdfStageText');
                const statusIcon1 = document.getElementById('statusIcon1');
                const statusIcon2 = document.getElementById('statusIcon2');
                const statusIcon3 = document.getElementById('statusIcon3');

                // =====================================================
                // XMLHTTPREQUEST SETUP FOR FILE UPLOAD WITH PROGRESS
                // =====================================================
                const formData = new FormData();
                formData.append('pdf_file', file);
                
                // IMPORTANT: Pass usercourseid for topic identification
                let usercourseidValue = null;
                const userCourseInput = document.querySelector('input[name="usercourseid"]');
                if (userCourseInput && userCourseInput.value) {
                    usercourseidValue = userCourseInput.value;
                    formData.append('usercourseid', usercourseidValue);
                    console.log('[PDF Extract] Including usercourseid from hidden input:', usercourseidValue);
                } else {
                    const urlParams = new URLSearchParams(window.location.search);
                    const ucid = urlParams.get('ucid');
                    if (ucid) {
                        usercourseidValue = ucid;
                        formData.append('usercourseid', usercourseidValue);
                        console.log('[PDF Extract] Including usercourseid from URL:', usercourseidValue);
                    } else {
                        console.warn('⚠️ No usercourseid found! Topic identification will be skipped.');
                    }
                }
                
                console.log('%c📤 FormData being sent:', 'color: #0dcaf0; font-weight: bold;');
                console.log('- PDF File:', file.name, file.size, 'bytes');
                console.log('- usercourseid:', usercourseidValue);
                
                // Debug: Log all FormData entries
                for (let pair of formData.entries()) {
                    console.log('  FormData entry:', pair[0], '=', pair[1]);
                }
                
                const xhr = new XMLHttpRequest();
                
                /**
                 * Track upload progress (1% to 50%)
                 * Maps actual upload progress to first half of progress bar
                 */
                /**
                 * Track upload progress (1% to 50%)
                 * Maps actual upload progress to first half of progress bar
                 */
                xhr.upload.addEventListener('progress', (e) => {
                    if (e.lengthComputable) {
                        // Map upload progress to 1-50%
                        const uploadPercent = Math.round((e.loaded / e.total) * 49) + 1;
                        pdfProgressBar.style.width = uploadPercent + '%';
                        pdfProgressPercent.textContent = uploadPercent + '%';
                        
                        // Update status text based on progress
                        if (uploadPercent < 50) {
                            pdfProgressText.textContent = 'Uploading file to server...';
                            pdfStageText.textContent = 'Transferring data...';
                        } else {
                            pdfProgressText.textContent = 'Upload complete, initializing AI...';
                            pdfStageText.textContent = 'Preparing analysis...';
                            statusIcon1.innerHTML = '<i class="bi bi-check-circle-fill text-success" style="font-size: 20px;"></i>';
                        }
                    }
                });
                
                /**
                 * Handle upload completion and start processing (50% to 100%)
                 * Processes server response and populates questions
                 */
                xhr.addEventListener('load', () => {
                    console.log('[PDF Extract] Response received from backend. Status:', xhr.status, 'StatusText:', xhr.statusText);
                    
                    if (xhr.status === 200) {
                        // =====================================================
                        // SUCCESS: Initialize processing phase (50%)
                        // =====================================================
                        pdfProgressBar.style.width = '50%';
                        pdfProgressPercent.textContent = '50%';
                        pdfProgressText.textContent = 'Analyzing document with Azure AI...';
                        pdfStageText.textContent = 'AI processing in progress...';
                        statusIcon1.innerHTML = '<i class="bi bi-check-circle-fill text-success" style="font-size: 20px;"></i>';
                        statusIcon2.innerHTML = '<div class="spinner-border spinner-border-sm" role="status" style="width: 20px; height: 20px; color: #03324a;"></div>';
                        
                        // Parse JSON response from backend
                        let data;
                        try {
                            console.log('%c📥 Backend Response:', 'color: #198754; font-weight: bold;');
                            console.log('Response length:', xhr.responseText.length, 'bytes');
                            console.log('Raw response preview:', xhr.responseText.substring(0, 500));
                            
                            data = JSON.parse(xhr.responseText);
                            console.log('[PDF Extract] Parsed backend JSON:', data);
                            console.log('Response structure:', Object.keys(data));
                            
                            // Check what we got
                            if (data.success) {
                                console.log('✅ Success:', data.success);
                                console.log('📝 Questions:', data.questions?.length || 0);
                                console.log('📋 Exam Title:', data.exam_title || 'Not provided');
                                console.log('🤖 Topic Identification:', data.topicIdentification !== null ? 'Present' : 'NULL');
                                
                                if (data.topicIdentification === null) {
                                    console.warn('⚠️ Backend returned topicIdentification as NULL');
                                    console.log('This could mean:');
                                    console.log('  1. No usercourseid was received by backend');
                                    console.log('  2. ChatGPT API call failed');
                                    console.log('  3. Internal API call to identify_topics_chatgpt.php failed');
                                    console.log('Check PHP error log for details!');
                                }
                            }
                        } catch (err) {
                            console.error('[PDF Extract] Failed to parse backend response as JSON. Raw text:', xhr.responseText);
                            loadingProgressModal.hide();
                            Swal.fire({
                                icon: 'error',
                                title: 'Extraction Failed',
                                text: 'Invalid response from server. Please try again.'
                            });
                            return;
                        }

                        // =====================================================
                        // PROCESSING ANIMATION (50% to 100%)
                        // =====================================================
                        let processingPercent = 50;
                        const processingInterval = setInterval(() => {
                            processingPercent += 3;
                            if (processingPercent >= 100) {
                                processingPercent = 100;
                                clearInterval(processingInterval);
                            }
                            pdfProgressBar.style.width = processingPercent + '%';
                            pdfProgressPercent.textContent = processingPercent + '%';
                            
                            // Update status icons at 75% threshold
                            if (processingPercent >= 75) {
                                statusIcon2.innerHTML = '<i class="bi bi-check-circle-fill text-success" style="font-size: 20px;"></i>';
                                statusIcon3.innerHTML = '<div class="spinner-border spinner-border-sm" role="status" style="width: 20px; height: 20px; color: #03324a;"></div>';
                                pdfProgressText.textContent = 'Extracting questions and answers...';
                                pdfStageText.textContent = 'Parsing content...';
                            }
                            
                            // Completion styling at 100%
                            if (processingPercent === 100) {
                                pdfProgressText.innerHTML = '<i class="bi bi-check-circle-fill text-success me-2"></i>Extraction complete!';
                                pdfStageText.textContent = 'Processing finished!';
                                pdfProgressBar.style.background = '#198754';
                                pdfProgressBar.style.boxShadow = '0 0 15px rgba(25, 135, 84, 0.5)';
                                statusIcon3.innerHTML = '<i class="bi bi-check-circle-fill text-success" style="font-size: 20px;"></i>';
                            }
                        }, 150);

                        // =====================================================
                        // HANDLE EXTRACTION RESULTS & TOPIC IDENTIFICATION
                        // =====================================================
                        setTimeout(() => {
                            // Check if questions were extracted
                            if (Array.isArray(data.questions) && data.questions.length > 0) {
                                console.log('[PDF Extract] Questions extracted:', data.questions.length);
                                
                                // Store extracted questions for later use
                                extractedQuestionsData = data.questions;
                                topicIdentificationData = null; // Will be populated if user requests it
                                
                                console.log('[PDF Extract] Questions extracted successfully:', extractedQuestionsData.length);
                                
                                // Close loading modal
                                loadingProgressModal.hide();
                                
                                // STEP 1: Populate exam title if available
                                if (data.exam_title) {
                                    const examTitleInput = document.querySelector('input[name="exam_id"]');
                                    if (examTitleInput) {
                                        examTitleInput.value = data.exam_title;
                                        console.log('[PDF Extract] Exam title populated:', data.exam_title);
                                    } else {
                                        console.warn('[PDF Extract] Exam title input not found');
                                    }
                                }
                                
                                // STEP 2: Populate the questions immediately
                                console.log('[PDF Extract] Populating extracted questions into form...');
                                populateExtractedQuestions();
                                
                                // STEP 2: Ask if user wants automatic topic detection
                                Swal.fire({
                                    icon: 'question',
                                    title: 'Questions Populated!',
                                    html: `
                                        
                                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                                            <i class="bi bi-robot" style="font-size: 24px; color: #0d6efd;"></i>
                                            <p style="margin-top: 10px; font-size: 14px;">
                                                Would you like to use <strong>AI-powered automatic topic detection</strong> to assign topics to your questions?
                                            </p>
                                        </div>
                                        
                                    `,
                                    showCancelButton: true,
                                    confirmButtonText: '<i class="bi bi-check-circle me-2"></i>Yes, Use AI Detection',
                                    cancelButtonText: '<i class="bi bi-x-circle me-2"></i>No, I\'ll Set Manually',
                                    confirmButtonColor: '#198754',
                                    cancelButtonColor: '#6c757d',
                                    allowOutsideClick: false
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        // User wants automatic topic detection
                                        console.log('[Topic ID] User chose to enable automatic topic detection');
                                        performTopicIdentification();
                                    } else {
                                        // User will set topics manually
                                        console.log('[Topic ID] User chose to set topics manually');
                                        Swal.fire({
                                            icon: 'info',
                                            title: 'Manual Topic Assignment',
                                            text: 'You can now manually assign topics to each question using the dropdown menus.',
                                            confirmButtonText: 'Got it!',
                                            confirmButtonColor: '#0d6efd'
                                        });
                                    }
                                });
                            } else {
                                // No questions found
                                loadingProgressModal.hide();
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'No Questions Found',
                                    text: 'No questions were extracted from the PDF. Please check the file format.',
                                });
                            }
                        }, 1500); // Wait for progress animation to complete
                        
                    } else {
                        // =====================================================
                        // ERROR: Upload failed
                        // =====================================================
                        pdfProgressBar.style.background = 'linear-gradient(90deg, #ef4444 0%, #dc2626 100%)';
                        pdfProgressBar.style.boxShadow = '0 0 20px rgba(239, 68, 68, 0.5)';
                        pdfProgressText.innerHTML = '<i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Upload failed';
                        statusIcon1.innerHTML = '<i class="bi bi-x-circle-fill text-danger" style="font-size: 20px;"></i>';
                        
                        setTimeout(() => {
                            loadingProgressModal.hide();
                            Swal.fire({
                                icon: 'error',
                                title: 'Upload Failed',
                                text: `Server returned status ${xhr.status}. Please try again.`,
                            });
                        }, 1500);
                    }
                });
                
                // Handle upload errors
                xhr.addEventListener('error', () => {
                    console.error('[PDF Extract] Network error');
                    pdfProgressBar.style.background = 'linear-gradient(90deg, #ef4444 0%, #dc2626 100%)';
                    pdfProgressBar.style.boxShadow = '0 0 20px rgba(239, 68, 68, 0.5)';
                    pdfProgressText.innerHTML = '<i class="bi bi-wifi-off text-danger me-2"></i>Network error';
                    statusIcon1.innerHTML = '<i class="bi bi-x-circle-fill text-danger" style="font-size: 20px;"></i>';
                    
                    setTimeout(() => {
                        loadingProgressModal.hide();
                        Swal.fire({
                            icon: 'error',
                            title: 'Network Error',
                            text: 'Failed to connect to the server. Please check your internet connection.',
                        });
                    }, 1500);
                });
                
                // Start the XMLHttpRequest upload
                xhr.open('POST', '../icr_module/save_pdf_questions.php');
                xhr.send(formData);
            });

            // =====================================================
            // MANUAL EXAM FORM SUBMISSION
            // =====================================================
            
            /**
             * Note: Form submission is now handled by the Next button workflow
             * The actual form submission happens in the explanation review modal
             */
            
            // =====================================================
            // TOPIC IDENTIFICATION FUNCTIONS
            // =====================================================
            
            /**
             * Performs topic identification on the extracted questions
             * This is called when user chooses "Yes" for automatic topic detection
             */
            async function performTopicIdentification() {
                console.log('[Topic ID] Starting manual topic identification...');
                
                // Show loading indicator
                Swal.fire({
                    title: 'Analyzing Questions...',
                    html: `
                        <div class="d-flex justify-content-center mb-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                        <p class="text-muted">AI is analyzing questions to identify topics...</p>
                        <small class="text-muted">This may take a moment...</small>
                    `,
                    showConfirmButton: false,
                    allowOutsideClick: false
                });
                
                try {
                    // Get usercourseid from global variable (set by PHP)
                    const usercourseid = window.userCourseId;
                    
                    if (!usercourseid) {
                        throw new Error('Course ID not found. Please refresh the page and try again.');
                    }
                    
                    console.log('[Topic ID] Using userCourseId:', usercourseid);
                    
                    // Prepare questions for API
                    const questionsForAPI = extractedQuestionsData.map(q => ({
                        question: q.question || '',
                        choices: q.choices || {
                            A: q.A || q.a || '',
                            B: q.B || q.b || '',
                            C: q.C || q.c || '',
                            D: q.D || q.d || ''
                        }
                    }));
                    
                    console.log('[Topic ID] Sending request to API...');
                    console.log('[Topic ID] Questions count:', questionsForAPI.length);
                    console.log('[Topic ID] User course ID:', usercourseid);
                    
                    // Call the existing topic identification endpoint
                    const response = await fetch('../AI_topic/identify_topics_chatgpt.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            questions: questionsForAPI,
                            usercourseid: parseInt(usercourseid)
                        })
                    });
                    
                    if (!response.ok) {
                        throw new Error(`Server returned status ${response.status}`);
                    }
                    
                    const result = await response.json();
                    console.log('[Topic ID] API Response:', result);
                    
                    if (result.success) {
                        // Store the topic identification data
                        topicIdentificationData = result;
                        
                        console.log('[Topic ID] Topic identification completed successfully');
                        console.log('[Topic ID] Existing topics:', result.existingTopics?.length || 0);
                        console.log('[Topic ID] New topics:', result.newTopics?.length || 0);
                        console.log('[Topic ID] Mappings:', result.questionTopicMapping?.length || 0);
                        
                        // Close loading dialog
                        Swal.close();
                        
                        // Show the topic review modal
                        showTopicReviewModal();
                        
                    } else {
                        throw new Error(result.message || 'Topic identification failed');
                    }
                    
                } catch (error) {
                    console.error('[Topic ID] Error:', error);
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'Topic Identification Failed',
                        html: `
                            <p>${error.message}</p>
                            <p class="text-muted mt-3">
                                You can still manually assign topics to each question using the dropdown menus.
                            </p>
                        `,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0d6efd'
                    });
                }
            }
            
            /**
             * Shows the topic review modal with AI-identified topics
             */
            function showTopicReviewModal() {
                const reviewContent = document.getElementById('topicReviewContent');
                const mapping = topicIdentificationData.questionTopicMapping || [];
                const newTopics = topicIdentificationData.newTopics || [];
                const hasNewTopics = topicIdentificationData.hasNewTopics || false;
                
                // =====================================================
                // COUNT VALID QUESTIONS THAT WILL BE DISPLAYED
                // =====================================================
                let validQuestionsCount = 0;
                extractedQuestionsData.forEach((q) => {
                    let cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '').trim() : '';
                    let a = q.A || q.a || (q.choices ? q.choices.A || q.choices.a : '') || '';
                    let b = q.B || q.b || (q.choices ? q.choices.B || q.choices.b : '') || '';
                    let c = q.C || q.c || (q.choices ? q.choices.C || q.choices.c : '') || '';
                    let d = q.D || q.d || (q.choices ? q.choices.D || q.choices.d : '') || '';
                    
                    const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
                    const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
                    
                    if (!(isQuestionEmpty && isChoicesEmpty)) {
                        validQuestionsCount++;
                    }
                });
                
                
                if (newTopics.length > 0) {
                    console.log('\n🆕 NEW TOPICS IDENTIFIED:');
                    newTopics.forEach((topic, index) => {
                        console.log(`${index + 1}. ${topic}`);
                    });
                }
                console.log('═══════════════════════════════════════════════════');
                
                let html = '';
                

                
                // New Topics Section - Simplified List Layout
                if (hasNewTopics && newTopics.length > 0) {
                    
                    
                    newTopics.forEach((topic, index) => {
                        html += `
                                <div class="topic-item d-flex align-items-center justify-content-between p-2 mb-2" style="background: var(--bsu-light-blue); border: 1px solid var(--bsu-blue); border-radius: 6px;">
                                    <div class="d-flex align-items-center">
                                        <span class="badge me-3" style="background: var(--bsu-blue); color: white;">${index + 1}</span>
                                        <div>
                                            <div class="fw-semibold text-bsu-blue">${topic.name}</div>
                                            <small class="text-muted">${topic.questionCount} question${topic.questionCount > 1 ? 's' : ''} • AI-suggested</small>
                                        </div>
                                    </div>
                                    <i class="bi bi-check-circle text-bsu-blue"></i>
                                </div>
                        `;
                    });
                    
                    
                }
                
                // Question Assignments - Table-like Layout
                html += `
                    <div class="question-assignments">
                        
                        
                        <div class="table-responsive" style="border: 1px solid #dee2e6; border-radius: 8px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                            <table class="table table-hover mb-0" style="border-collapse: separate; border-spacing: 0;">
                                <thead style="background: var(--bsu-blue); color: white; border-bottom: 2px solid var(--bsu-blue);">
                                    <tr>
                                        <th width="8%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Q#</th>
                                        <th width="50%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Question Preview</th>
                                        <th width="25%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Assigned Topic</th>
                                        <th width="12%" style="padding: 1rem; border-right: 1px solid rgba(255,255,255,0.2); text-align: center;">Status</th>
                                        </tr>
                                </thead>
                                <tbody>
                `;
                
                if (mapping.length > 0) {
                    mapping.forEach((item, index) => {
                        const question = extractedQuestionsData[item.questionIndex];
                        const questionPreview = question.question.length > 120 ? 
                            question.question.substring(0, 120) + '...' : question.question;
                        const isNewTopic = item.isNewTopic;
                        
                       
                        html += `
                                    <tr style="border-bottom: 1px solid #f1f3f4;">
                                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top; text-align: center;">
                                            <span class="badge ${isNewTopic ? 'bg-warning' : 'bg-primary'} rounded-pill" style="background: ${isNewTopic ? 'var(--bsu-yellow)' : 'var(--bsu-blue)'} !important;">
                                                ${item.questionIndex + 1}
                                            </span>
                                        </td>
                                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; line-height: 1.6;">
                                            <div class="question-preview">
                                                ${questionPreview}
                                            </div>
                                        </td>
                                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top;">
                                            <div class="fw-semibold text-bsu-blue">${item.topicName}</div>
                                        </td>
                                        <td style="padding: 1.5rem 1rem; border-right: 1px solid #f1f3f4; vertical-align: top; text-align: center;">
                                            <span class="badge ${isNewTopic ? 'bg-warning' : 'bg-success'}" style="background: ${isNewTopic ? 'var(--bsu-yellow)' : 'var(--bsu-blue)'} !important; color: ${isNewTopic ? 'var(--bsu-blue)' : 'white'} !important;">
                                                ${isNewTopic ? 'New' : 'Existing'}
                                            </span>
                                        </td>
                                        
                                    </tr>
                        `;
                    });
                } else {
                    html += `
                                    <tr>
                                        <td colspan="5" style="padding: 2rem; text-align: center;" class="text-muted">
                                            <i class="bi bi-question-circle me-2"></i>No topic mappings available
                                        </td>
                                    </tr>
                    `;
                }
                
                html += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
                
                reviewContent.innerHTML = html;
                
                // =====================================================
                // CONTROL FOOTER SKIP BUTTON VISIBILITY
                // =====================================================
                const footerSkipBtn = document.getElementById('skipNewTopicsFooterBtn');
                if (footerSkipBtn) {
                    if (hasNewTopics && newTopics.length > 0) {
                        footerSkipBtn.style.display = 'inline-block';
                        console.log('✅ Footer skip button shown - New topics detected');
                    } else {
                        footerSkipBtn.style.display = 'none';
                        console.log('ℹ️ Footer skip button hidden - No new topics');
                    }
                }
                
                topicReviewModal.show();
            }
            
            /**
             * Populates extracted questions with topic assignments
             * @param {Object} topicMappingOverride - Optional override for topic mappings
             */
            function populateExtractedQuestions(topicMappingOverride) {
                console.log('[Populate] Starting question population');
                console.log('[Populate] Total questions to process:', extractedQuestionsData.length);
                
                // Clear existing questions
                questionsContainer.innerHTML = '';
                questionCounter = 0;
                
                const topicMapping = topicMappingOverride || (topicIdentificationData ? topicIdentificationData.questionTopicMapping : null);
                console.log('[Populate] Topic mapping available:', topicMapping ? topicMapping.length : 0);
                
                // Process each extracted question
                extractedQuestionsData.forEach((q, originalIdx) => {
                    // =====================================================
                    // EXTRACT AND CLEAN QUESTION DATA
                    // =====================================================
                    
                    // Robustly map choices from all possible sources
                    let a = '';
                    let b = '';
                    let c = '';
                    let d = '';
                    if (q.choices && typeof q.choices === 'object') {
                        a = q.choices.A || q.choices.a || '';
                        b = q.choices.B || q.choices.b || '';
                        c = q.choices.C || q.choices.c || '';
                        d = q.choices.D || q.choices.d || '';
                    }
                    a = q.A || q.a || a;
                    b = q.B || q.b || b;
                    c = q.C || q.c || c;
                    d = q.D || q.d || d;

                    // Strip question numbers (e.g., "1.", "2)")
                    const cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '') : '';

                    // Strip choice letters (e.g., "A)", "a.")
                    a = a.replace(/^\s*[aA][\)\.]\s*/, '');
                    b = b.replace(/^\s*[bB][\)\.]\s*/, '');
                    c = c.replace(/^\s*[cC][\)\.]\s*/, '');
                    d = d.replace(/^\s*[dD][\)\.]\s*/, '');

                    // Skip if both question and all choices are empty
                    const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
                    const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
                    if (isQuestionEmpty && isChoicesEmpty) {
                        console.log(`⚠️ Skipping empty question at original index ${originalIdx + 1}`);
                        return; // Skip this iteration but continue the loop
                    }

                    // =====================================================
                    // CREATE QUESTION BLOCK FROM TEMPLATE
                    // =====================================================
                    const template = questionTemplate.content.cloneNode(true);
                    const newQuestionBlock = template.querySelector('.question-block');
                    
                    // Set question number
                    newQuestionBlock.querySelector('.question-number').textContent = questionCounter + 1;
                    
                    // Update all input names with the current index
                    const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
                    inputs.forEach(input => {
                        if (input.name) {
                            input.name = input.name.replace(/\[\d+\]/, `[${questionCounter}]`);
                        }
                    });
                    
                    // Update radio group name for correct answer selection
                    const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
                    radioInputs.forEach(radio => {
                        radio.name = `questions[${questionCounter}][correct_ans]`;
                    });

                    // Fill question text
                    newQuestionBlock.querySelector('.question-text').value = cleanQuestion;

                    // Fill choice inputs
                    const choiceAInput = newQuestionBlock.querySelector('.choice-a');
                    const choiceBInput = newQuestionBlock.querySelector('.choice-b');
                    const choiceCInput = newQuestionBlock.querySelector('.choice-c');
                    const choiceDInput = newQuestionBlock.querySelector('.choice-d');

                    if (choiceAInput) {
                        choiceAInput.name = `questions[${questionCounter}][a]`;
                        choiceAInput.value = a;
                    }
                    if (choiceBInput) {
                        choiceBInput.name = `questions[${questionCounter}][b]`;
                        choiceBInput.value = b;
                    }
                    if (choiceCInput) {
                        choiceCInput.name = `questions[${questionCounter}][c]`;
                        choiceCInput.value = c;
                    }
                    if (choiceDInput) {
                        choiceDInput.name = `questions[${questionCounter}][d]`;
                        choiceDInput.value = d;
                    }

                    // Set correct answer if available
                    if (q.correct_answer || q.correctAnswer) {
                        const correctAns = (q.correct_answer || q.correctAnswer).toLowerCase();
                        const correctRadio = newQuestionBlock.querySelector(`input[name*="[correct_ans]"][value="${correctAns}"]`);
                        if (correctRadio) {
                            correctRadio.checked = true;
                            console.log(`✅ Set correct answer for Question ${questionCounter + 1}: ${correctAns.toUpperCase()}`);
                        }
                    }

                    // Set default points to 1
                    const pointsInput = newQuestionBlock.querySelector('.question-points');
                    if (pointsInput) {
                        pointsInput.name = `questions[${questionCounter}][points]`;
                        pointsInput.value = '1.0';
                    }

                    // =====================================================
                    // ASSIGN TOPIC FROM AI IDENTIFICATION
                    // =====================================================
                    if (topicMapping && topicMapping[originalIdx]) {
                        const topicSelect = newQuestionBlock.querySelector('select[name$="[topic]"]');
                        if (topicSelect && topicMapping[originalIdx].topicId) {
                            topicSelect.value = topicMapping[originalIdx].topicId;
                            console.log(`🎯 TOPIC ASSIGNMENT - Question ${questionCounter + 1} (Original Index ${originalIdx + 1}):`);
                            console.log(`   Displayed Position: ${questionCounter + 1}`);
                            console.log(`   Original Array Index: ${originalIdx + 1}`);
                            console.log(`   Topic Name: ${topicMapping[originalIdx].topicName}`);
                            console.log(`   Topic ID: ${topicMapping[originalIdx].topicId}`);
                            console.log(`   Confidence: ${topicMapping[originalIdx].confidence || 'N/A'}`);
                            console.log(`   Is New Topic: ${topicMapping[originalIdx].isNewTopic || false}`);
                            console.log(`   Match Reason: ${topicMapping[originalIdx].matchReason || 'N/A'}`);
                            console.log('   ─────────────────────────────────────');
                        } else {
                            console.warn(`⚠️ No topic assigned to Question ${questionCounter + 1} (Original Index ${originalIdx + 1}) - Missing topic mapping or ID`);
                        }
                    } else {
                        console.warn(`⚠️ No topic mapping found for Question ${questionCounter + 1} (Original Index ${originalIdx + 1})`);
                    }

                    // Add event listener for remove button
                    const removeBtn = newQuestionBlock.querySelector('.remove-question');
                    removeBtn.addEventListener('click', function() {
                        if (typeof QuestionManager !== 'undefined') {
                            QuestionManager.removeQuestion(newQuestionBlock);
                        }
                    });

                    // Append to container
                    questionsContainer.appendChild(newQuestionBlock);
                    questionCounter++;
                });
        
                // Update pagination and show success
                if (typeof Pagination !== 'undefined') {
                    Pagination.goToPage(1);
                    Pagination.update();
                }
                
                console.log(`✅ POPULATION COMPLETE: ${questionCounter} questions created from ${extractedQuestionsData.length} total extracted`);
                
                Swal.fire({
                    icon: 'success',
                    title: 'Questions Populated!',
                    html: `Successfully populated <strong>${questionCounter}</strong> question${questionCounter !== 1 ? 's' : ''} with AI-identified topics.`,
                    timer: 3000,
                    showConfirmButton: false
                });
            }
            
            /**
             * Populates extracted questions with just questions and choices, no topic assignments
             * Used when user chooses manual topic selection
             */
            function populateExtractedQuestionsWithoutTopics() {
                console.log('[Populate] Starting question population WITHOUT topics');
                console.log('[Populate] Total questions to process:', extractedQuestionsData.length);
                
                // Clear existing questions
                questionsContainer.innerHTML = '';
                questionCounter = 0;
                
                // Process each extracted question
                extractedQuestionsData.forEach((q, originalIdx) => {
                    // =====================================================
                    // EXTRACT AND CLEAN QUESTION DATA
                    // =====================================================
                    
                    // Robustly map choices from all possible sources
                    let a = '';
                    let b = '';
                    let c = '';
                    let d = '';
                    if (q.choices && typeof q.choices === 'object') {
                        a = q.choices.A || q.choices.a || '';
                        b = q.choices.B || q.choices.b || '';
                        c = q.choices.C || q.choices.c || '';
                        d = q.choices.D || q.choices.d || '';
                    }
                    a = q.A || q.a || a;
                    b = q.B || q.b || b;
                    c = q.C || q.c || c;
                    d = q.D || q.d || d;

                    // Strip question numbers (e.g., "1.", "2)")
                    const cleanQuestion = q.question ? q.question.replace(/^\s*\d+[\.\)]\s*/, '') : '';

                    // Strip choice letters (e.g., "A)", "a.")
                    a = a.replace(/^\s*[aA][\)\.]\s*/, '');
                    b = b.replace(/^\s*[bB][\)\.]\s*/, '');
                    c = c.replace(/^\s*[cC][\)\.]\s*/, '');
                    d = d.replace(/^\s*[dD][\)\.]\s*/, '');

                    // Skip if both question and all choices are empty
                    const isQuestionEmpty = !cleanQuestion || cleanQuestion.trim() === '';
                    const isChoicesEmpty = (!a || a.trim() === '') && (!b || b.trim() === '') && (!c || c.trim() === '') && (!d || d.trim() === '');
                    if (isQuestionEmpty && isChoicesEmpty) {
                        console.log(`[Populate] Skipping empty question ${originalIdx + 1}`);
                        return;
                    }

                    // =====================================================
                    // CREATE QUESTION BLOCK FROM TEMPLATE
                    // =====================================================
                    const template = questionTemplate.content.cloneNode(true);
                    const newQuestionBlock = template.querySelector('.question-block');
                    
                    // Set question number
                    newQuestionBlock.querySelector('.question-number').textContent = questionCounter + 1;
                    
                    // Update all input names with the current index
                    const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
                    inputs.forEach(input => {
                        if (input.name) {
                            input.name = input.name.replace(/\[\d+\]/, `[${questionCounter}]`);
                        }
                    });
                    
                    // Update radio group name for correct answer selection
                    const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
                    radioInputs.forEach(radio => {
                        radio.name = `questions[${questionCounter}][correct_ans]`;
                    });

                    // Fill question text
                    newQuestionBlock.querySelector('.question-text').value = cleanQuestion;

                    // Fill choice inputs
                    const choiceAInput = newQuestionBlock.querySelector('.choice-a');
                    const choiceBInput = newQuestionBlock.querySelector('.choice-b');
                    const choiceCInput = newQuestionBlock.querySelector('.choice-c');
                    const choiceDInput = newQuestionBlock.querySelector('.choice-d');

                    if (choiceAInput) choiceAInput.value = a;
                    if (choiceBInput) choiceBInput.value = b;
                    if (choiceCInput) choiceCInput.value = c;
                    if (choiceDInput) choiceDInput.value = d;

                    // Set correct answer if available
                    if (q.correct_answer || q.correctAnswer) {
                        const correctLetter = (q.correct_answer || q.correctAnswer).toString().toLowerCase();
                        const correctRadio = newQuestionBlock.querySelector(`input[name*="[correct_ans]"][value="${correctLetter}"]`);
                        if (correctRadio) correctRadio.checked = true;
                    }

                    // Set default points to 1.0
                    const pointsInput = newQuestionBlock.querySelector('.question-points');
                    if (pointsInput) {
                        pointsInput.name = `questions[${questionCounter}][points]`;
                        pointsInput.value = '1.0';
                    }

                    // NOTE: Deliberately NOT setting topic - user will select manually

                    // Add event listener for remove button
                    const removeBtn = newQuestionBlock.querySelector('.remove-question');
                    removeBtn.addEventListener('click', function() {
                        if (typeof QuestionManager !== 'undefined') {
                            QuestionManager.removeQuestion(newQuestionBlock);
                        }
                    });

                    // Append to container
                    questionsContainer.appendChild(newQuestionBlock);
                    questionCounter++;
                });
        
                // Update pagination and show success
                if (typeof Pagination !== 'undefined') {
                    Pagination.goToPage(1);
                    Pagination.update();
                }
                
                console.log(`✅ POPULATION COMPLETE: ${questionCounter} questions created from ${extractedQuestionsData.length} total extracted (WITHOUT topics)`);
                
                Swal.fire({
                    icon: 'success',
                    title: 'Questions Populated!',
                    html: `Successfully populated <strong>${questionCounter}</strong> question${questionCounter !== 1 ? 's' : ''} for manual topic assignment.`,
                    timer: 3000,
                    showConfirmButton: false
                });
            }
            
            // =====================================================
            // TOPIC REVIEW MODAL: Apply Button Handler
            // =====================================================
            document.getElementById('applyTopicsBtn').addEventListener('click', function() {
                const newTopics = topicIdentificationData?.newTopics || [];
                
                if (newTopics.length > 0) {
                    // Apply new topics directly without confirmation
                    handleApplyTopics(newTopics);
                } else {
                    // No new topics, apply directly
                    topicReviewModal.hide();
                    setTimeout(() => {
                        populateExtractedQuestions(null);
                    }, 300);
                }
            });
            
            // =====================================================
            // TOPIC REVIEW MODAL: Skip New Topics Button Handler  
            // =====================================================
            document.addEventListener('click', function(e) {
                if (e.target && e.target.id === 'skipNewTopicsBtn') {
                    Swal.fire({
                        icon: 'question',
                        title: 'Skip New Topic Recommendations?',
                        html: `
                            <div class="text-start" style="color: #374151;">
                                <p class="mb-3">You will proceed without adding the recommended topics to your database.</p>
                                <div class="alert alert-warning border-0 p-3 rounded" style="background: #fef3c7;">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-exclamation-triangle-fill me-2 mt-1" style="color: #d97706;"></i>
                                        <div style="color: #92400e; font-size: 13px;">
                                            <strong>What this means:</strong>
                                            <ul class="mb-0 mt-1 ps-3">
                                                <li>Questions with new topics will need manual topic assignment</li>
                                                <li>Recommended topics won't be added to your course database</li>
                                                <li>Only existing topic assignments will be applied</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted mb-0" style="font-size: 13px;">You can always add these topics manually later if needed.</p>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-skip-forward me-1"></i>Skip and Proceed',
                        cancelButtonText: 'Go Back',
                        confirmButtonColor: '#f59e0b',
                        cancelButtonColor: '#6b7280',
                        customClass: {
                            popup: 'rounded-3',
                            confirmButton: 'rounded-2',
                            cancelButton: 'rounded-2'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Filter out new topic mappings and proceed
                            const existingMappingsOnly = topicIdentificationData.questionTopicMapping?.filter(m => !m.isNewTopic) || [];
                            topicReviewModal.hide();
                            setTimeout(() => {
                                populateExtractedQuestions(existingMappingsOnly);
                            }, 300);
                        }
                    });
                }
                
                // =====================================================
                // TOPIC REVIEW MODAL: Footer Skip Button Handler  
                // =====================================================
                if (e.target && e.target.id === 'skipNewTopicsFooterBtn') {
                    Swal.fire({
                        icon: 'question',
                        title: 'Skip New Topic Recommendations?',
                        html: `
                            <div class="text-start" style="color: #374151;">
                                <p class="mb-3">You will proceed without adding the recommended topics to your database.</p>
                                <div class="alert alert-warning border-0 p-3 rounded" style="background: #fef3c7;">
                                    <div class="d-flex align-items-start">
                                        <i class="bi bi-exclamation-triangle-fill me-2 mt-1" style="color: #d97706;"></i>
                                        <div style="color: #92400e; font-size: 13px;">
                                            <strong>What this means:</strong>
                                            <ul class="mb-0 mt-1 ps-3">
                                                <li>Questions with new topics will need manual topic assignment</li>
                                                <li>Recommended topics won't be added to your course database</li>
                                                <li>Only existing topic assignments will be applied</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted mb-0" style="font-size: 13px;">You can always add these topics manually later if needed.</p>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: '<i class="bi bi-skip-forward me-1"></i>Skip and Proceed',
                        cancelButtonText: 'Go Back',
                        confirmButtonColor: '#f59e0b',
                        cancelButtonColor: '#6b7280',
                        customClass: {
                            popup: 'rounded-3',
                            confirmButton: 'rounded-2',
                            cancelButton: 'rounded-2'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Filter out new topic mappings and proceed
                            const existingMappingsOnly = topicIdentificationData.questionTopicMapping?.filter(m => !m.isNewTopic) || [];
                            topicReviewModal.hide();
                            setTimeout(() => {
                                populateExtractedQuestions(existingMappingsOnly);
                            }, 300);
                        }
                    });
                }
            });
            
            // =====================================================
            // HELPER FUNCTION: Handle Apply Topics Process
            // =====================================================
            async function handleApplyTopics(newTopics) {
                try {
                    // Show loading
                    Swal.fire({
                        icon: 'info',
                        title: 'Applying Topics...',
                        html: 'Adding new topics to database and setting up questions...',
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Actual API call to approve and insert new topics
                    const usercourseid = userCourseId; // Use the global variable
                    
                    const response = await fetch('../AI_topic/approve_new_topics.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            approvedTopics: newTopics,
                            usercourseid: usercourseid
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (!result.success) {
                        throw new Error(result.message || 'Failed to apply topics');
                    }
                    
                    // Refresh topic dropdowns after successful insertion
                    const refreshResponse = await fetch('../AI_topic/refresh_topics.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            usercourseid: usercourseid
                        })
                    });
                    
                    const refreshResult = await refreshResponse.json();
                    
                    if (refreshResult.success && refreshResult.optionsHtml) {
                        // Update all topic dropdowns in the question forms
                        const topicSelects = document.querySelectorAll('select[name*="[topic]"]');
                        topicSelects.forEach(select => {
                            const currentValue = select.value;
                            select.innerHTML = refreshResult.optionsHtml;
                            // Try to restore the previous value if it still exists
                            if (currentValue && select.querySelector(`option[value="${currentValue}"]`)) {
                                select.value = currentValue;
                            }
                        });
                        console.log('✅ Topic dropdowns refreshed with new topics');
                    }
                    
                    topicReviewModal.hide();
                    setTimeout(() => {
                        populateExtractedQuestions(null);
                    }, 300);
                    
                    // Show success
                    Swal.fire({
                        icon: 'success',
                        title: 'Topics Applied Successfully!',
                        html: `<div class="text-start" style="color: #374151;">
                            <p><strong>${newTopics.length} new topic${newTopics.length > 1 ? 's' : ''}</strong> have been added to your course.</p>
                            <p class="text-muted mb-0" style="font-size: 13px;">Questions have been assigned to their identified topics.</p>
                        </div>`,
                        confirmButtonText: 'Great!',
                        confirmButtonColor: '#10b981',
                        customClass: {
                            popup: 'rounded-3',
                            confirmButton: 'rounded-2'
                        }
                    });
                    
                } catch (error) {
                    console.error('Error applying topics:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error Applying Topics',
                        text: 'There was an error adding the topics. Please try again.',
                        confirmButtonColor: '#ef4444'
                    });
                }
            }
            
            // =====================================================
            // EXPLANATION GENERATION FUNCTIONS
            // =====================================================
            
            /**
             * Shows the explanation generation modal and populates it with questions
             */
            function showExplanationGenerationModal() {
                const questionBlocks = document.querySelectorAll('.question-block');
                const explanationContent = document.getElementById('explanationGenerationContent');
                
                let html = `
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card border-0" style="background: linear-gradient(135deg, #e8f5e8 0%, #f0f9ff 100%); border-radius: 16px;">
                                <div class="card-body text-center p-4">
                                    <div class="d-flex align-items-center justify-content-center mb-3">
                                        <div class="rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; background: linear-gradient(135deg, #10b981 0%, #3b82f6 100%);">
                                            <i class="bi bi-list-check text-white" style="font-size: 24px;"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fw-bold" style="color: #065f46;">Ready to Generate Explanations</h5>
                                            <p class="mb-0 text-muted">Found \${questionBlocks.length} questions ready for explanation generation</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div id="explanationQuestionsContainer">
                        <!-- Questions will be populated here after generation -->
                    </div>
                `;
                
                explanationContent.innerHTML = html;
                explanationGenerationModal.show();
            }
            
            /**
             * Generates explanations for all questions using ChatGPT
             */
            async function generateExplanationsForQuestions() {
                // Check if OpenAI is enabled
                if (!window.openaiEnabled) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Feature Not Available',
                        text: 'Explanation generation feature is currently disabled. Please enable OpenAI in Advanced Settings.',
                        confirmButtonColor: '#0d6efd'
                    });
                    return;
                }
                
                const questionBlocks = document.querySelectorAll('.question-block');
                const questionsData = [];
                
                // Collect all questions data
                questionBlocks.forEach((block, index) => {
                    const questionText = block.querySelector('.question-text').value;
                    const choiceA = block.querySelector('.choice-a').value;
                    const choiceB = block.querySelector('.choice-b').value;
                    const choiceC = block.querySelector('.choice-c').value;
                    const choiceD = block.querySelector('.choice-d').value;
                    
                    const correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
                    const correctAnswer = correctAnswerRadio ? correctAnswerRadio.value.toUpperCase() : null;
                    
                    questionsData.push({
                        questionNumber: index + 1,
                        question: questionText,
                        choices: {
                            A: choiceA,
                            B: choiceB,
                            C: choiceC,
                            D: choiceD
                        },
                        correctAnswer: correctAnswer
                    });
                });
                
                try {
                    // Show loading
                    Swal.fire({
                        icon: 'info',
                        title: 'Generating Explanations...',
                        html: 'AI is analyzing questions and generating explanations for correct answers...',
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Call the explanation generation API
                    const response = await fetch('../AI_topic/generate_explanations.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            questions: questionsData
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        Swal.close();
                        displayGeneratedExplanations(result.explanations);
                    } else {
                        throw new Error(result.message || 'Failed to generate explanations');
                    }
                    
                } catch (error) {
                    console.error('Error generating explanations:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error Generating Explanations',
                        text: 'There was an error generating explanations. You can proceed without explanations or try again.',
                        confirmButtonColor: '#ef4444'
                    });
                }
            }
            
            /**
             * Displays generated explanations in editable format
             */
            function displayGeneratedExplanations(explanations) {
                const container = document.getElementById('explanationQuestionsContainer');
                
                let html = `
                    <div class="alert alert-success border-0 mb-4" style="background: linear-gradient(135deg, #d1fae5 0%, #ecfdf5 100%);">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill me-2" style="color: #10b981;"></i>
                            <div style="color: #065f46;">
                                <strong>Explanations Generated Successfully!</strong>
                                <p class="mb-0 mt-1" style="font-size: 13px;">Review and edit the explanations below before saving your exam.</p>
                            </div>
                        </div>
                    </div>
                `;
                
                explanations.forEach((explanation, index) => {
                    html += `
                        <div class="card mb-3" style="border-radius: 12px; border: 1px solid #e5e7eb;">
                            <div class="card-header border-0 pb-2" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
                                <h6 class="mb-0 fw-semibold" style="color: #374151;">Question \${index + 1}</h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <p class="text-muted mb-2" style="font-size: 14px;">\${explanation.question}</p>
                                    <div class="small text-muted">
                                        <strong>Correct Answer:</strong> \${explanation.correctAnswer}. \${explanation.correctChoice}
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label fw-medium">AI Generated Explanation:</label>
                                    <textarea class="form-control explanation-text" data-question-index="\${index}" rows="4" style="border-radius: 8px;">\${explanation.explanation}</textarea>
                                    <div class="form-text">You can edit this explanation before saving the exam.</div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                container.innerHTML = html;
                
                // Show the proceed button
                document.getElementById('generateExplanationsBtn').style.display = 'none';
                document.getElementById('proceedToSaveBtn').style.display = 'inline-block';
            }
            
            /**
             * Applies generated explanations to the form and saves the exam
             */
            function applyExplanationsAndSaveExam() {
                console.log('[Debug] applyExplanationsAndSaveExam called');
                
                // Get all explanation texts
                const explanationTexts = document.querySelectorAll('.explanation-text');
                const questionBlocks = document.querySelectorAll('.question-block');
                
                // Apply explanations to the form fields
                explanationTexts.forEach((textarea, index) => {
                    if (questionBlocks[index]) {
                        const explanationField = questionBlocks[index].querySelector('.question-explanation');
                        if (explanationField) {
                            explanationField.value = textarea.value;
                        }
                    }
                });
                
                // Hide the modal
                explanationGenerationModal.hide();
                
                // Note: We'll handle duplicate question removal in the backend instead of DOM manipulation
                // This prevents breaking the form structure
                
                // Now submit the form
                submitExamForm();
            }
            
            // =====================================================
            // DUPLICATE HANDLING IMPLEMENTATION
            // =====================================================
            
            async function handleDuplicateDecisions() {
                const examTitle = document.getElementById('examTitle').value.trim();
                
                if (!window.duplicateHandlingDecisions || window.duplicateHandlingDecisions.size === 0) {
                    return;
                }
                
                try {
                    // Get all the original duplicate data
                    const duplicateCheckResult = window.originalDuplicateData;
                    
                    for (let [questionIndex, decision] of window.duplicateHandlingDecisions) {
                        const duplicateInfo = duplicateCheckResult.duplicates.find(d => d.index === questionIndex);
                        
                        if (!duplicateInfo) continue;
                        
                        const existingQuestions = duplicateInfo.existing_questions;
                        
                        if (decision === 'replace') {
                            // For replace decision, update existing questions with null examid
                            const nullExamIdQuestions = existingQuestions.filter(q => q.exam_id === null);
                            
                            if (nullExamIdQuestions.length > 0) {
                                const response = await fetch('handle_duplicate_questions.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json'
                                    },
                                    body: JSON.stringify({
                                        action: 'bulk_update_null_exam_id',
                                        question_ids: nullExamIdQuestions.map(q => q.id),
                                        exam_id: examTitle // Use exam title as exam_id
                                    })
                                });
                                
                                const result = await response.json();
                                
                                if (!result.success) {
                                    throw new Error(`Failed to update questions for duplicate ${questionIndex + 1}`);
                                }
                                
                                console.log(`Updated ${result.updated_count} existing questions for question ${questionIndex + 1}`);
                            }
                            
                            // Remove the duplicate question from current form since it's being replaced
                            const questionBlocks = document.querySelectorAll('.question-block');
                            if (questionBlocks[questionIndex]) {
                                questionBlocks[questionIndex].remove();
                            }
                            
                        } else if (decision === 'delete') {
                            // For delete decision, remove the current question from the form
                            // The existing questions in the database remain unchanged
                            const questionBlocks = document.querySelectorAll('.question-block');
                            if (questionBlocks[questionIndex]) {
                                questionBlocks[questionIndex].remove();
                            }
                            
                            console.log(`Deleted current question ${questionIndex + 1} due to existing assignments`);
                        }
                        // For any other decision, proceed with saving the new question as-is
                    }
                    
                    // Clear the decisions after handling
                    window.duplicateHandlingDecisions.clear();
                    
                } catch (error) {
                    console.error('Error handling duplicate decisions:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to handle duplicate questions. Please try again.'
                    });
                    throw error;
                }
            }

            /**
             * Submits the exam form with duplicate handling logic
             */
            async function submitExamForm() {
                console.log('[Debug] Starting submitExamForm...');
                
                // Handle duplicate decisions if they exist
                if (window.duplicateHandlingDecisions && window.duplicateHandlingDecisions.size > 0) {
                    console.log('[Debug] Handling duplicate decisions...');
                    await handleDuplicateDecisions();
                }
                
                console.log('[Debug] Getting form reference...');
                
                // Try to get form reference - use fallback if manualExamForm is undefined
                let formElement = manualExamForm;
                if (!formElement) {
                    console.log('[Debug] manualExamForm is undefined, trying getElementById...');
                    formElement = document.getElementById('manualExamForm');
                }
                
                if (!formElement) {
                    console.error('[Debug] Form element not found!');
                    Swal.fire({
                        icon: 'error',
                        title: 'Form Error',
                        text: 'Exam form not found. Please refresh the page and try again.'
                    });
                    return;
                }
                
                console.log('[Debug] Form element found:', formElement);
                
                // CRITICAL: Copy contenteditable values back to form inputs before submission
                // MathLive converts inputs to contenteditable divs, which don't submit with FormData
                const questionBlocks = formElement.querySelectorAll('.question-block');
                console.log('[Debug] Processing', questionBlocks.length, 'question blocks for contenteditable sync...');
                
                questionBlocks.forEach((block, index) => {
                    // Handle question text
                    const questionText = block.querySelector('.question-text');
                    if (questionText && questionText.getAttribute('contenteditable') === 'true') {
                        // Extract content from contenteditable div
                        let content = '';
                        questionText.childNodes.forEach(node => {
                            if (node.nodeType === 3) { // Text node
                                content += node.textContent;
                            } else if (node.tagName === 'MATH-FIELD') {
                                // Use data-latex which includes delimiters like $$...$$  or $...$
                                const latex = node.getAttribute('data-latex');
                                if (latex) {
                                    content += latex;
                                } else {
                                    // Fallback to raw value
                                    content += node.value || '';
                                }
                            } else if (node.textContent) {
                                content += node.textContent;
                            }
                        });
                        
                        // Create or update hidden input with the question text
                        let hiddenInput = block.querySelector('input[name*="[question]"]');
                        if (!hiddenInput) {
                            hiddenInput = document.createElement('input');
                            hiddenInput.type = 'hidden';
                            hiddenInput.name = `questions[${index}][question]`;
                            block.appendChild(hiddenInput);
                        }
                        hiddenInput.value = content.trim();
                        console.log(`[Debug] Q${index + 1} text synced:`, content.trim().substring(0, 50));
                    }
                    
                    // Handle choice inputs (A, B, C, D)
                    ['a', 'b', 'c', 'd'].forEach(letter => {
                        const choiceInput = block.querySelector('.choice-' + letter);
                        if (choiceInput && choiceInput.getAttribute('contenteditable') === 'true') {
                            let content = '';
                            choiceInput.childNodes.forEach(node => {
                                if (node.nodeType === 3) {
                                    content += node.textContent;
                                } else if (node.tagName === 'MATH-FIELD') {
                                    // Use data-latex which includes delimiters like $$...$$  or $...$
                                    const latex = node.getAttribute('data-latex');
                                    if (latex) {
                                        content += latex;
                                    } else {
                                        // Fallback to raw value
                                        content += node.value || '';
                                    }
                                } else if (node.textContent) {
                                    content += node.textContent;
                                }
                            });
                            
                            // Create or update hidden input with the choice text
                            let hiddenInput = block.querySelector(`input[name*="[${letter}]"][type="hidden"]`);
                            if (!hiddenInput) {
                                hiddenInput = document.createElement('input');
                                hiddenInput.type = 'hidden';
                                hiddenInput.name = `questions[${index}][${letter}]`;
                                block.appendChild(hiddenInput);
                            }
                            hiddenInput.value = content.trim();
                            console.log(`[Debug] Q${index + 1} choice ${letter.toUpperCase()} synced:`, content.trim().substring(0, 30));
                        }
                    });
                });
                
                console.log('[Debug] Contenteditable sync complete. Creating FormData...');
                var formData = new FormData(formElement);
                
                // Log form data for debugging
                let formLog = {};
                for (let pair of formData.entries()) {
                    formLog[pair[0]] = pair[1];
                }
                console.log('[Exam Form Submission] Data sent:', formLog);
                
                console.log('[Debug] Sending to backend...');
                // Send to backend
                fetch('save_manual_exam.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    console.log('[Debug] Response received:', response);
                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                    }
                    return response.text(); // Get as text first to see what we're receiving
                })
                .then(text => {
                    console.log('[Debug] Raw response text:', text);
                    try {
                        const data = JSON.parse(text);
                        console.log('[Debug] Parsed JSON data:', data);
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: data.message
                            }).then(() => {
                                window.location.href = data.redirect || '../view_exam/Admin_Exams.php';
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    } catch (jsonError) {
                        console.error('[Debug] JSON Parse Error:', jsonError);
                        console.error('[Debug] Response was not JSON:', text.substring(0, 500));
                        Swal.fire({
                            icon: 'error',
                            title: 'Server Error',
                            text: 'Server returned an error. Check console for details.',
                            footer: 'Response: ' + text.substring(0, 200) + '...'
                        });
                    }
                })
                .catch(err => {
                    console.error('[Debug] Fetch Error:', err);
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Failed to connect to server: ' + err.message
                    });
                });
            }

            /**
             * Generates explanations and shows the review modal
             */
            // =====================================================
            // DUPLICATE QUESTION CHECK FUNCTIONS
            // =====================================================
            
            async function checkForDuplicateQuestions() {
                console.log('🔍 checkForDuplicateQuestions() called');
                
                const questionBlocks = document.querySelectorAll('.question-block');
                console.log('📝 Found question blocks:', questionBlocks.length);
                
                const questions = [];
                
                questionBlocks.forEach((block, index) => {
                    const questionText = block.querySelector('textarea[name*="[question]"]')?.value?.trim();
                    const optionA = block.querySelector('input[name*="[a]"]')?.value?.trim();
                    const optionB = block.querySelector('input[name*="[b]"]')?.value?.trim();
                    const optionC = block.querySelector('input[name*="[c]"]')?.value?.trim();
                    const optionD = block.querySelector('input[name*="[d]"]')?.value?.trim();
                    const correctAnswer = block.querySelector('input[name*="[correct_ans]"]:checked')?.value;
                    
                    console.log(`Question ${index + 1}:`, {
                        questionText: questionText?.substring(0, 50) + '...',
                        hasOptions: !!(optionA && optionB && optionC && optionD),
                        correctAnswer
                    });
                    
                    if (questionText) {
                        questions.push({
                            question_text: questionText,
                            option_a: optionA || '',
                            option_b: optionB || '',
                            option_c: optionC || '',
                            option_d: optionD || '',
                            correct_answer: correctAnswer || ''
                        });
                    }
                });
                
                console.log('📋 Prepared questions for duplicate check:', questions.length);
                
                if (questions.length === 0) {
                    console.log('⚠️ No valid questions found, skipping duplicate check');
                    return { success: true, has_duplicates: false, duplicates: [] };
                }
                
                try {
                    console.log('🌐 Sending request to check_duplicate_questions.php');
                    
                    // Prepare payload with required parameters
                    const payload = {
                        questions: questions,
                        usercourseid: window.userCourseId
                    };
                    
                    console.log('📦 Payload:', payload);
                    
                    const response = await fetch('check_duplicate_questions.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });
                    
                    console.log('📡 Response status:', response.status);
                    console.log('📡 Response ok:', response.ok);
                    
                    if (!response.ok) {
                        const errorText = await response.text();
                        console.error('❌ HTTP Error Response:', errorText);
                        throw new Error(`HTTP ${response.status}: ${errorText}`);
                    }
                    
                    const result = await response.json();
                    
                    console.log('📥 Response data:', result);
                    
                    return result;
                } catch (error) {
                    console.error('❌ Error checking duplicates:', error);
                    console.error('❌ Error details:', {
                        name: error.name,
                        message: error.message,
                        stack: error.stack
                    });
                    
                    let errorMessage = 'Failed to check for duplicate questions. ';
                    if (error.message.includes('Failed to fetch')) {
                        errorMessage += 'Network error - please check your connection.';
                    } else if (error.message.includes('HTTP')) {
                        errorMessage += `Server error: ${error.message}`;
                    } else {
                        errorMessage += 'Please try again.';
                    }
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: errorMessage,
                        footer: `Technical details: ${error.message}`
                    });
                    return null;
                }
            }
            
            function showDuplicateComparisonModal(duplicates) {
                // Store the original duplicate data for later use
                window.originalDuplicateData = { duplicates: duplicates };
                
                const modal = new bootstrap.Modal(document.getElementById('duplicateComparisonModal'));
                const content = document.getElementById('duplicateQuestionDetails');
                
                // Compact and elegant question display
                let html = '';
                
                duplicates.forEach((duplicate, index) => {
                    const newQ = duplicate.new_question;
                    const topic = newQ.tags || 'General';
                    
                    html += `
                        <div class="alert alert-warning" style="border: none; border-radius: 10px; background: linear-gradient(145deg, #fff8e1 0%, #fffde7 100%); border-left: 5px solid var(--bsu-yellow); margin-bottom: ${index < duplicates.length - 1 ? '1.5rem' : '0'};">
                            <div class="d-flex align-items-start">
                                <div class="flex-shrink-0 me-3">
                                    <div class="badge" style="background: var(--bsu-blue); color: white; font-size: 12px; padding: 6px 10px; border-radius: 6px;">
                                        Q${index + 1}
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="mb-2">
                                        <small class="text-muted d-block mb-1" style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">
                                            Topic: ${topic}
                                        </small>
                                        <div class="question-text" style="font-size: 15px; line-height: 1.5; color: #333; font-weight: 500;">
                                            ${newQ.question_text}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                content.innerHTML = html;
                modal.show();
            }
            
            // =====================================================
            // DUPLICATE MODAL EVENT HANDLERS (CONDITIONAL)
            // =====================================================
            
            // Handle Proceed action (when some questions can be overridden)
            document.addEventListener('click', function(e) {
                if (e.target.id === 'overrideQuestionsBtn' || e.target.closest('#overrideQuestionsBtn')) {
                    Swal.fire({
                        title: 'Proceed with Questions?',
                        text: 'This will continue creating the exam with these questions.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0d6efd',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Proceed',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Handle all duplicates by proceeding with them
                            window.duplicateHandlingDecisions = new Map();
                            
                            const duplicates = window.originalDuplicateData.duplicates;
                            duplicates.forEach((duplicate) => {
                                const existingQuestions = duplicate.existing_questions;
                                const availableQuestions = existingQuestions.filter(q => !q.exam_id);
                                const assignedQuestions = existingQuestions.filter(q => q.exam_id);
                                
                                if (availableQuestions.length > 0) {
                                    // Can replace available questions
                                    window.duplicateHandlingDecisions.set(duplicate.index, 'replace');
                                } else if (assignedQuestions.length > 0) {
                                    // Skip questions that are already assigned
                                    window.duplicateHandlingDecisions.set(duplicate.index, 'delete');
                                }
                            });
                            
                            // Close modal and proceed
                            bootstrap.Modal.getInstance(document.getElementById('duplicateComparisonModal')).hide();
                            generateExplanationsAndShowReview();
                        }
                    });
                }
                
                // Handle Edit Questions action (when all questions are assigned)
                if (e.target.id === 'editQuestionsBtn' || e.target.closest('#editQuestionsBtn')) {
                    Swal.fire({
                        title: 'Edit Your Questions?',
                        text: 'This will close the dialog so you can modify your questions to make them unique.',
                        icon: 'info',
                        showCancelButton: true,
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Edit Questions',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            bootstrap.Modal.getInstance(document.getElementById('duplicateComparisonModal')).hide();
                            
                            // Highlight the duplicate questions in the form
                            const duplicateIndexes = window.originalDuplicateData.duplicates.map(d => d.index);
                            duplicateIndexes.forEach(index => {
                                const questionBlocks = document.querySelectorAll('.question-block');
                                if (questionBlocks[index]) {
                                    questionBlocks[index].style.border = '2px solid #ffc107';
                                    questionBlocks[index].style.borderRadius = '8px';
                                    questionBlocks[index].scrollIntoView({ behavior: 'smooth', block: 'center' });
                                }
                            });
                            
                            Swal.fire({
                                icon: 'info',
                                title: 'Questions Highlighted',
                                text: 'The duplicate questions have been highlighted in yellow. Please modify them to make them unique.',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
                
                // Handle Proceed action (when all questions are assigned)
                if (e.target.id === 'proceedBtn' || e.target.closest('#proceedBtn')) {
                    Swal.fire({
                        title: 'Proceed with Duplicate Questions?',
                        text: 'This will continue creating the exam with these duplicate questions.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#0d6efd',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Yes, Proceed',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Set all duplicates to be kept (not deleted)
                            window.duplicateHandlingDecisions = new Map();
                            const duplicates = window.originalDuplicateData.duplicates;
                            duplicates.forEach((duplicate) => {
                                window.duplicateHandlingDecisions.set(duplicate.index, 'keep');
                            });
                            
                            // Close modal and proceed
                            bootstrap.Modal.getInstance(document.getElementById('duplicateComparisonModal')).hide();
                            generateExplanationsAndShowReview();
                        }
                    });
                }
                
                // Handle new simple modal Proceed button
                if (e.target.id === 'proceedWithDuplicatesBtn' || e.target.closest('#proceedWithDuplicatesBtn')) {
                    // Close modal and proceed with exam creation
                    bootstrap.Modal.getInstance(document.getElementById('duplicateComparisonModal')).hide();
                    generateExplanationsAndShowReview();
                }
            });

            // Helper function to convert file to base64
            function fileToBase64(file) {
                return new Promise((resolve, reject) => {
                    const reader = new FileReader();
                    reader.readAsDataURL(file);
                    reader.onload = () => resolve(reader.result);
                    reader.onerror = error => reject(error);
                });
            }

            // Helper function to extract text from contenteditable or input (GLOBAL)
            function extractTextContent(element) {
                if (!element) {
                    console.warn('extractTextContent: element is null');
                    return '';
                }
                
                if (element.getAttribute('contenteditable') === 'true') {
                    // Extract from contenteditable div - preserve LaTeX with delimiters
                    let content = '';
                    
                    element.childNodes.forEach((node) => {
                        if (node.nodeType === 3) { // Text node
                            content += node.textContent || '';
                        } else if (node.tagName === 'MATH-FIELD') {
                            // Get LaTeX from data-latex attribute (already has $ or \begin{}\end{} delimiters)
                            const latex = node.getAttribute('data-latex') || node.value || '';
                            content += latex;
                        } else if (node.nodeType === 1) {
                            // Other element nodes
                            content += node.textContent || '';
                        }
                    });
                    
                    return content.trim();
                } else if (element.tagName === 'TEXTAREA' || element.tagName === 'INPUT') {
                    // Regular input/textarea
                    return element.value || '';
                } else {
                    // Fallback: get text content
                    return (element.textContent || element.innerText || '').trim();
                }
            }

            async function generateExplanationsAndShowReview() {
                const questionBlocks = document.querySelectorAll('.question-block');
                const questionsData = [];
                
                // Collect questions data - all questions are now processed
                // Auto-updating of NULL examid questions happens when the exam is saved
                for (let index = 0; index < questionBlocks.length; index++) {
                    const block = questionBlocks[index];
                    
                    // Check if user already provided an explanation
                    const explanationField = block.querySelector('.question-explanation');
                    const manualExplanation = explanationField ? explanationField.value.trim() : '';
                    
                    if (manualExplanation) {
                        console.log(`[Explanation Gen - Q${index + 1}] Skipping - manual explanation provided`);
                        continue; // Skip this question, user already wrote explanation
                    }
                    
                    // All questions are now kept - no deletion logic needed
                    // The backend will handle duplicate questions appropriately
                    
                    const questionText = extractTextContent(block.querySelector('.question-text'));
                    const choiceA = extractTextContent(block.querySelector('.choice-a'));
                    const choiceB = extractTextContent(block.querySelector('.choice-b'));
                    const choiceC = extractTextContent(block.querySelector('.choice-c'));
                    const choiceD = extractTextContent(block.querySelector('.choice-d'));
                    
                    console.log(`[Explanation Gen - Q${index + 1}] Question:`, questionText);
                    console.log(`[Explanation Gen - Q${index + 1}] A:`, choiceA);
                    console.log(`[Explanation Gen - Q${index + 1}] B:`, choiceB);
                    console.log(`[Explanation Gen - Q${index + 1}] C:`, choiceC);
                    console.log(`[Explanation Gen - Q${index + 1}] D:`, choiceD);
                    
                    const correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
                    const correctAnswer = correctAnswerRadio ? correctAnswerRadio.value.toUpperCase() : null;
                    console.log(`[Explanation Gen - Q${index + 1}] Correct Answer:`, correctAnswer);
                    
                    // Get image file inputs for this question
                    const questionImgInput = block.querySelector('input[name*="[question_img]"]');
                    const aImgInput = block.querySelector('input[name*="[a_img]"]');
                    const bImgInput = block.querySelector('input[name*="[b_img]"]');
                    const cImgInput = block.querySelector('input[name*="[c_img]"]');
                    const dImgInput = block.querySelector('input[name*="[d_img]"]');
                    
                    // Convert images to base64 for API
                    console.log(`[Question ${index}] Processing images...`);
                    const images = {
                        question: null,
                        A: null,
                        B: null,
                        C: null,
                        D: null
                    };
                    
                    // Process question image
                    if (questionImgInput && questionImgInput.files[0]) {
                        console.log(`[Question ${index}] Found question image:`, questionImgInput.files[0].name);
                        images.question = await fileToBase64(questionImgInput.files[0]);
                        console.log(`[Question ${index}] Question image converted, size:`, images.question?.length);
                    }
                    
                    // Process choice images
                    const choiceInputs = { A: aImgInput, B: bImgInput, C: cImgInput, D: dImgInput };
                    for (const [choice, input] of Object.entries(choiceInputs)) {
                        if (input && input.files[0]) {
                            console.log(`[Question ${index}] Found ${choice} choice image:`, input.files[0].name);
                            images[choice] = await fileToBase64(input.files[0]);
                            console.log(`[Question ${index}] Choice ${choice} image converted, size:`, images[choice]?.length);
                        }
                    }
                    
                    // Log final images object
                    const hasAnyImage = Object.values(images).some(img => img !== null);
                    console.log(`[Question ${index}] Has any images:`, hasAnyImage);
                    if (hasAnyImage) {
                        console.log(`[Question ${index}] Images object:`, Object.keys(images).filter(k => images[k] !== null));
                    }
                    
                    questionsData.push({
                        questionNumber: questionsData.length + 1, // Renumber to account for deleted questions
                        originalIndex: index, // Keep track of original position
                        question: questionText,
                        choices: {
                            A: choiceA,
                            B: choiceB,
                            C: choiceC,
                            D: choiceD
                        },
                        images: images,
                        correctAnswer: correctAnswer
                    });
                }
                
                // If no questions need AI explanations, skip to review
                if (questionsData.length === 0) {
                    console.log('[Explanation Gen] All questions have manual explanations, skipping AI generation');
                    Swal.fire({
                        icon: 'info',
                        title: 'Ready to Submit',
                        text: 'All questions have manual explanations. You can proceed to submit.',
                        confirmButtonText: 'Review & Submit'
                    }).then(() => {
                        showManualExplanationReview();
                    });
                    return;
                }
                
                try {
                    // Show loading
                    Swal.fire({
                        icon: 'info',
                        title: 'Generating Explanations...',
                        html: 'AI is analyzing questions and generating explanations for correct answers...',
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Call the explanation generation API
                    const response = await fetch('../AI_topic/generate_explanations.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            questions: questionsData
                        })
                    });
                    
                    if (!response.ok) {
                        throw new Error('Failed to generate explanations');
                    }
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        Swal.close();
                        
                        // Apply explanations to form fields using original index
                        result.explanations.forEach((explanation, aiIndex) => {
                            const originalIndex = questionsData[aiIndex].originalIndex;
                            const questionBlock = questionBlocks[originalIndex];
                            if (questionBlock) {
                                const explanationField = questionBlock.querySelector('.question-explanation');
                                if (explanationField && !explanationField.value.trim()) {
                                    explanationField.value = explanation.explanation;
                                }
                            }
                        });
                        
                        // Show the review modal with ALL questions (including manual explanations)
                        showQuestionsReviewModal(questionBlocks, result.explanations, questionsData);
                    } else {
                        throw new Error(result.message || 'Failed to generate explanations');
                    }
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error Generating Explanations',
                        text: error.message || 'Failed to generate explanations. You can proceed without explanations or try again.',
                        showCancelButton: true,
                        confirmButtonText: 'Proceed Without Explanations',
                        cancelButtonText: 'Try Again'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show review modal with manual explanations only
                            showQuestionsReviewModal(questionBlocks, [], []);
                        }
                    });
                }
            }
            
            /**
             * Show review modal when all explanations are manual
             */
            function showManualExplanationReview() {
                const questionBlocks = document.querySelectorAll('.question-block');
                showQuestionsReviewModal(questionBlocks, [], []);
            }

            /**
             * Shows the questions review modal with explanations
             */
            function showQuestionsReviewModal(questionBlocks, aiExplanations, questionsDataSent) {
                const container = document.getElementById('questionsReviewContent');
                let html = '';
                
                // Build full questions data from all blocks
                const allQuestionsData = [];
                const allExplanations = [];
                
                questionBlocks.forEach((block, index) => {
                    const questionText = extractTextContent(block.querySelector('.question-text'));
                    const choiceA = extractTextContent(block.querySelector('.choice-a'));
                    const choiceB = extractTextContent(block.querySelector('.choice-b'));
                    const choiceC = extractTextContent(block.querySelector('.choice-c'));
                    const choiceD = extractTextContent(block.querySelector('.choice-d'));
                    const correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
                    const correctAnswer = correctAnswerRadio ? correctAnswerRadio.value.toUpperCase() : '';
                    const explanationField = block.querySelector('.question-explanation');
                    const explanation = explanationField ? explanationField.value : '';
                    
                    allQuestionsData.push({
                        question: questionText,
                        choices: { A: choiceA, B: choiceB, C: choiceC, D: choiceD },
                        correctAnswer: correctAnswer
                    });
                    
                    allExplanations.push({
                        explanation: explanation || 'No explanation provided.',
                        isManual: !!explanation.trim()
                    });
                });
                
                const questionsData = allQuestionsData;
                const explanations = allExplanations;
                
                // Function to format explanation with rendered LaTeX formulas
                function formatExplanationWithMath(text) {
                    if (!text) return '';
                    
                    // Convert newlines to HTML line breaks
                    let formatted = text.replace(/\n/g, '<br>');
                    
                    // Handle block-level LaTeX with \begin{} \end{} (like matrices)
                    formatted = formatted.replace(/(\\begin\{[^}]+\}[\s\S]*?\\end\{[^}]+\})/g, (match, latex) => {
                        return `<math-field read-only style="display: inline-block; font-size: 1em; margin: 0 2px;">${latex.trim()}</math-field>`;
                    });
                    
                    // Convert LaTeX wrapped in $$ back to rendered math-field
                    formatted = formatted.replace(/\$\$([^\$]+)\$\$/g, (match, latex) => {
                        return `<math-field read-only style="display: inline-block; font-size: 1em; margin: 0 2px;">${latex.trim()}</math-field>`;
                    });
                    
                    // Also handle single $ for inline math (do this last to avoid conflicts)
                    formatted = formatted.replace(/\$([^\$]+)\$/g, (match, latex) => {
                        return `<math-field read-only style="display: inline-block; font-size: 1em; margin: 0 2px;">${latex.trim()}</math-field>`;
                    });
                    
                    return formatted;
                }
                
                questionsData.forEach((question, index) => {
                    const explanation = explanations[index] || { explanation: 'No explanation generated.' };
                    const correctChoiceText = question.choices[question.correctAnswer] || '';
                    
                    // Format question, choices, and explanation with rendered math
                    const formattedQuestion = formatExplanationWithMath(question.question);
                    const formattedChoiceA = formatExplanationWithMath(question.choices.A);
                    const formattedChoiceB = formatExplanationWithMath(question.choices.B);
                    const formattedChoiceC = formatExplanationWithMath(question.choices.C);
                    const formattedChoiceD = formatExplanationWithMath(question.choices.D);
                    const formattedCorrectChoice = formatExplanationWithMath(correctChoiceText);
                    const formattedExplanation = formatExplanationWithMath(explanation.explanation);
                    
                    html += `
                        <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e5e7eb;">
                            <div class="card-header border-0 pb-2" style="background: #f8fafc; border-radius: 12px 12px 0 0;">
                                <h5 class="mb-0 fw-semibold" style="color: #374151;">Question ${index + 1}</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <h6 class="fw-semibold mb-2">Question:</h6>
                                    <div class="text-dark mb-3">${formattedQuestion}</div>
                                    ${question.images && question.images.question ? `
                                        <div class="mb-3">
                                            <img src="${question.images.question}" alt="Question Image" style="max-width: 100%; height: auto; border-radius: 8px; border: 1px solid #e5e7eb;">
                                        </div>
                                    ` : ''}
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <div class="small mb-2">
                                                <strong>A.</strong> <span>${formattedChoiceA}</span>
                                                ${question.images && question.images.A ? `
                                                    <div class="mt-1">
                                                        <img src="${question.images.A}" alt="Choice A Image" style="max-width: 150px; height: auto; border-radius: 4px; border: 1px solid #e5e7eb;">
                                                    </div>
                                                ` : ''}
                                            </div>
                                            <div class="small mb-2">
                                                <strong>B.</strong> <span>${formattedChoiceB}</span>
                                                ${question.images && question.images.B ? `
                                                    <div class="mt-1">
                                                        <img src="${question.images.B}" alt="Choice B Image" style="max-width: 150px; height: auto; border-radius: 4px; border: 1px solid #e5e7eb;">
                                                    </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="small mb-2">
                                                <strong>C.</strong> <span>${formattedChoiceC}</span>
                                                ${question.images && question.images.C ? `
                                                    <div class="mt-1">
                                                        <img src="${question.images.C}" alt="Choice C Image" style="max-width: 150px; height: auto; border-radius: 4px; border: 1px solid #e5e7eb;">
                                                    </div>
                                                ` : ''}
                                            </div>
                                            <div class="small mb-2">
                                                <strong>D.</strong> <span>${formattedChoiceD}</span>
                                                ${question.images && question.images.D ? `
                                                    <div class="mt-1">
                                                        <img src="${question.images.D}" alt="Choice D Image" style="max-width: 150px; height: auto; border-radius: 4px; border: 1px solid #e5e7eb;">
                                                    </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-success py-2 mb-3" style="background: #dcfce7; border: 1px solid #bbf7d0;">
                                        <strong>Correct Answer:</strong> ${question.correctAnswer}. <span>${formattedCorrectChoice}</span>
                                    </div>
                                </div>
                                
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <label class="form-label fw-semibold mb-0">Explanation:</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary edit-explanation-btn" data-question-index="${index}">
                                            <i class="bi bi-pencil me-1"></i>Edit
                                        </button>
                                    </div>
                                    <div class="explanation-display" id="explanationDisplay${index}" style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e5e7eb;">
                                        ${formattedExplanation}
                                    </div>
                                    <textarea class="form-control explanation-edit d-none" id="explanationEdit${index}" rows="4" style="border-radius: 8px;">${explanation.explanation}</textarea>
                                    <div class="d-none explanation-edit-buttons mt-2" id="explanationButtons${index}">
                                        <button type="button" class="btn btn-sm btn-success save-explanation-btn" data-question-index="${index}">Save</button>
                                        <button type="button" class="btn btn-sm btn-secondary cancel-explanation-btn" data-question-index="${index}">Cancel</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
                
                container.innerHTML = html;
                explanationReviewModal.show();
            }
            
            // =====================================================
            // NEXT BUTTON EVENT HANDLER
            // =====================================================
            
            // Next Button - Check duplicates first, then generate explanations
            document.getElementById('nextBtn').addEventListener('click', async function() {
                // =====================================================
                // EXTRACT AND LOG FORM DATA
                // =====================================================
                console.log('='.repeat(60));
                console.log('📋 FORM DATA EXTRACTION');
                console.log('='.repeat(60));
                
                var questionBlocks = document.querySelectorAll('.question-block');
                var formData = {
                    exam_title: document.querySelector('input[name="exam_title"]')?.value,
                    total_items: questionBlocks.length,
                    questions: []
                };
                
                questionBlocks.forEach(function(block, idx) {
                    var questionData = {
                        index: idx + 1,
                        question_text: '',
                        options: {},
                        correct_answer: '',
                        topic: ''
                    };
                    
                    // Extract question text (contenteditable div or textarea)
                    var questionInput = block.querySelector('.question-text');
                    if (questionInput) {
                        if (questionInput.getAttribute('contenteditable') === 'true') {
                            // Extract text and LaTeX from contenteditable
                            var content = '';
                            questionInput.childNodes.forEach(node => {
                                if (node.nodeType === 3) { // Text node
                                    content += node.textContent;
                                } else if (node.tagName === 'MATH-FIELD') {
                                    content += '[FORMULA: ' + node.getAttribute('data-latex') + ']';
                                }
                            });
                            questionData.question_text = content.trim();
                        } else {
                            questionData.question_text = questionInput.value;
                        }
                    }
                    
                    // Extract options
                    ['a', 'b', 'c', 'd'].forEach(letter => {
                        var optionInput = block.querySelector('.choice-' + letter);
                        if (optionInput) {
                            if (optionInput.getAttribute('contenteditable') === 'true') {
                                var content = '';
                                optionInput.childNodes.forEach(node => {
                                    if (node.nodeType === 3) {
                                        content += node.textContent;
                                    } else if (node.tagName === 'MATH-FIELD') {
                                        content += '[FORMULA: ' + node.getAttribute('data-latex') + ']';
                                    }
                                });
                                questionData.options[letter.toUpperCase()] = content.trim();
                            } else {
                                questionData.options[letter.toUpperCase()] = optionInput.value;
                            }
                        }
                    });
                    
                    // Extract correct answer
                    var correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
                    questionData.correct_answer = correctAnswerRadio?.value || 'NOT SET';
                    
                    // Extract topic
                    var topicSelect = block.querySelector('select[name^="questions"][name$="[topic]"]');
                    questionData.topic = topicSelect?.options[topicSelect.selectedIndex]?.text || 'NOT SET';
                    
                    formData.questions.push(questionData);
                });
                
                console.log('📝 Exam Title:', formData.exam_title);
                console.log('📊 Total Questions:', formData.total_items);
                console.log('\n' + '='.repeat(60));
                console.log('QUESTIONS DETAILS:');
                console.log('='.repeat(60));
                
                formData.questions.forEach(q => {
                    console.log(`\n🔹 Question ${q.index}:`);
                    console.log(`   Text: ${q.question_text}`);
                    console.log(`   Options:`);
                    Object.entries(q.options).forEach(([key, val]) => {
                        console.log(`      ${key}: ${val}`);
                    });
                    console.log(`   ✓ Correct Answer: ${q.correct_answer}`);
                    console.log(`   📚 Topic: ${q.topic}`);
                });
                
                console.log('\n' + '='.repeat(60));
                console.log('END OF FORM DATA');
                console.log('='.repeat(60) + '\n');
                
                // =====================================================
                // VALIDATION: Answer Selection
                // =====================================================
                var allAnswersValid = true;
                
                questionBlocks.forEach(function(block, idx) {
                    var correctAnswerRadio = block.querySelector('input[name*="[correct_ans]"]:checked');
                    if (!correctAnswerRadio || !correctAnswerRadio.value) {
                        allAnswersValid = false;
                    }
                });
                
                if (!allAnswersValid) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Correct Answers',
                        text: 'Please select the correct answer for all questions before proceeding.',
                        confirmButtonText: 'OK'
                    });
                    return;
                }
                
                // =====================================================
                // VALIDATION: Topic Selection
                // =====================================================
                var allTopicsValid = true;
                questionBlocks.forEach(function(block, idx) {
                    var topicSelect = block.querySelector('select[name^="questions"][name$="[topic]"]');
                    if (!topicSelect || !topicSelect.value) {
                        allTopicsValid = false;
                    }
                });
                
                if (!allTopicsValid) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Topic',
                        text: 'Please select a topic for every question before proceeding.'
                    });
                    return;
                }
                
                // =====================================================
                // VALIDATION: Class Selection
                // =====================================================
                var visibleToValue = document.getElementById('visibleToHidden').value.trim();
                if (!visibleToValue) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Class Selection',
                        text: 'Please select at least one class or "All Classes" before proceeding.'
                    });
                    return;
                }
                
                // =====================================================
                // DUPLICATE CHECK
                // =====================================================
                console.log('🔍 Starting duplicate check...');
                
                const duplicateResult = await checkForDuplicateQuestions();
                
                console.log('🔍 Duplicate check result:', duplicateResult);
                
                if (!duplicateResult) {
                    console.log('❌ Duplicate check failed or returned null');
                    return; // Error occurred during duplicate check
                }
                
                // Show notification if questions were auto-deleted
                if (duplicateResult.auto_deleted_count > 0) {
                    console.log(`🗑️ Auto-deleted ${duplicateResult.auto_deleted_count} unassigned duplicate questions`);
                    Swal.fire({
                        icon: 'info',
                        title: 'Duplicate Questions Cleaned',
                        text: `${duplicateResult.auto_deleted_count} duplicate question(s) that weren't assigned to any exam were automatically removed.`,
                        timer: 3000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                }
                
                if (duplicateResult.has_duplicates) {
                    console.log('⚠️ Duplicates found (assigned to exams), showing comparison modal');
                    // Show duplicate comparison modal only for questions assigned to exams
                    showDuplicateComparisonModal(duplicateResult.duplicates);
                    return; // User will decide what to do with duplicates
                }
                
                console.log('✅ No exam-assigned duplicates found, proceeding with explanation generation');
                // No duplicates found, proceed with explanation generation
                generateExplanationsAndShowReview();
            });
            
            // Final Save Exam Button in Review Modal
            document.getElementById('finalSaveExamBtn').addEventListener('click', function() {
                explanationReviewModal.hide();
                submitExamForm();
            });
            
            // =====================================================
            // EXPLANATION GENERATION EVENT HANDLERS
            // =====================================================
            
            // Generate Explanations Button
            document.getElementById('generateExplanationsBtn').addEventListener('click', generateExplanationsForQuestions);
            
            // Skip Explanations Button
            document.getElementById('skipExplanationsBtn').addEventListener('click', function() {
                explanationGenerationModal.hide();
                submitExamForm();
            });
            
            // Proceed to Save Button
            document.getElementById('proceedToSaveBtn').addEventListener('click', applyExplanationsAndSaveExam);
            
            // =====================================================
            // EXPLANATION REVIEW MODAL EVENT HANDLERS
            // =====================================================
            
            // Edit explanation button
            document.addEventListener('click', function(e) {
                if (e.target && e.target.closest('.edit-explanation-btn')) {
                    const btn = e.target.closest('.edit-explanation-btn');
                    const index = btn.dataset.questionIndex;
                    
                    // Hide display, show edit
                    document.getElementById(`explanationDisplay${index}`).classList.add('d-none');
                    document.getElementById(`explanationEdit${index}`).classList.remove('d-none');
                    document.getElementById(`explanationButtons${index}`).classList.remove('d-none');
                    btn.classList.add('d-none');
                }
            });
            
            // Save explanation button
            document.addEventListener('click', function(e) {
                if (e.target && e.target.closest('.save-explanation-btn')) {
                    const btn = e.target.closest('.save-explanation-btn');
                    const index = btn.dataset.questionIndex;
                    const newText = document.getElementById(`explanationEdit${index}`).value;
                    
                    // Update display (convert newlines to HTML breaks)
                    const formattedText = newText.replace(/\n/g, '<br>');
                    document.getElementById(`explanationDisplay${index}`).innerHTML = formattedText;
                    
                    // Update the form field
                    const questionBlocks = document.querySelectorAll('.question-block');
                    if (questionBlocks[index]) {
                        const explanationField = questionBlocks[index].querySelector('.question-explanation');
                        if (explanationField) {
                            explanationField.value = newText;
                        }
                    }
                    
                    // Hide edit, show display
                    document.getElementById(`explanationDisplay${index}`).classList.remove('d-none');
                    document.getElementById(`explanationEdit${index}`).classList.add('d-none');
                    document.getElementById(`explanationButtons${index}`).classList.add('d-none');
                    document.querySelector(`.edit-explanation-btn[data-question-index="${index}"]`).classList.remove('d-none');
                }
            });
            
            // Cancel explanation edit button
            document.addEventListener('click', function(e) {
                if (e.target && e.target.closest('.cancel-explanation-btn')) {
                    const btn = e.target.closest('.cancel-explanation-btn');
                    const index = btn.dataset.questionIndex;
                    
                    // Reset edit textarea (convert HTML breaks back to newlines)
                    const originalHtml = document.getElementById(`explanationDisplay${index}`).innerHTML;
                    const originalText = originalHtml.replace(/<br\s*\/?>/gi, '\n');
                    document.getElementById(`explanationEdit${index}`).value = originalText;
                    
                    // Hide edit, show display
                    document.getElementById(`explanationDisplay${index}`).classList.remove('d-none');
                    document.getElementById(`explanationEdit${index}`).classList.add('d-none');
                    document.getElementById(`explanationButtons${index}`).classList.add('d-none');
                    document.querySelector(`.edit-explanation-btn[data-question-index="${index}"]`).classList.remove('d-none');
                }
            });
            
            // =====================================================
            // END OF MAIN INITIALIZATION
            // =====================================================
        });
    </script>
</body>
</html>