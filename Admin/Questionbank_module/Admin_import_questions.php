<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../process_login.php');
        exit();
    }
    
    // Import database connection
    require_once '../../db_connect.php';
    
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Import Handwritten Questions (ICR) - LET-PRO</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <!-- MathLive for Math Formula Rendering -->
    <link rel="stylesheet" href="https://unpkg.com/mathlive/dist/mathlive-static.css">
    
    <script defer src="https://unpkg.com/mathlive"></script>
    
    <style>
        
        /* Sidebar Styles */
        .sidebar {
            background: transparent;
            color: #fff;
            height: calc(100vh - env(safe-area-inset-bottom));
            width: 250px;
            padding: 0;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 100;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .sidebar-upper {
            background: #fff;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-bottom: 0;
            border-bottom-left-radius: 0;
            border-bottom-right-radius: 0;
            box-shadow: none;
        }
        .sidebar-lower {
            background: var(--primary-color, #03324a);
            width: 100%;
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
            border-top-left-radius: 0;
            border-top-right-radius: 0;
            min-height: 0;
            position: relative;
            padding-top: 20px;
            padding-bottom: max(16px, env(safe-area-inset-bottom));
        }
        .logo {
            margin-top: 24px;
            margin-bottom: 16px;
            text-align: center;
            flex-shrink: 0;
        }
        .logo img {
            width: 150px;
            margin-bottom: 0.2rem;
        }
        .profile-section {
            display: flex;
            flex-direction: row;
            align-items: center;
            width: 100%;
            padding: 0 28px;
            margin-bottom: 6px;
            margin-top: 0;
            flex-shrink: 0;
        }
        .profile-pic {
            min-width: 35px;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            border: none;
        }
        .profile-pic i {
            font-size: 18px;
            color: var(--primary-color, #03324a);
        }
        .profile-name {
            text-align: left;
            width: 100%;
            font-size: 1.08rem;
            color: #fff;
            font-weight: normal;
            letter-spacing: 0.2px;
            flex: 1 1 auto;
            margin: 0;
            padding: 0;
            display: block;
        }
        .nav-divider {
            width: 80%;
            height: 1px;
            background: #e5e5e5;
            margin: 4px auto;
            border-radius: 2px;
            flex-shrink: 0;
        }
        .nav {
            width: 100%;
            flex: 1 1 auto;
            margin-top: 12px;
            overflow-y: auto;
        }
        .nav-link {
            color: #fff;
            font-size: 1.1rem;
            padding:8px 20px;
            border-radius: 30px;
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.2s, color 0.2s;
            width: 85%;
            margin-left: auto;
            margin-right: auto;
            text-decoration: none !important;
            flex-shrink: 0;
        }
        .nav-link.active, 
        .nav-link:hover {
            background: var(--secondary-color, #7c929f);
            color: #fff;
            border-radius: 30px;
        }
        .nav-link .bi {
            font-size: 1rem;
        }
        .logout {
            width: 100%;
            padding: 24px 32px;
            border-top: none;
            color: #fff;
            font-size: 1.05rem;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin-bottom: 10px;
            justify-content: center;
            text-align: center;
            text-decoration: none;
            flex-shrink: 0;
            margin-top: auto;
        }
        .logout:hover {
            color: var(--accent-color, #b36a2e);
        }
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            margin-top: 0;
            padding: 20px;
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px; /* Reduced from 20px */
            background: #fff;
            width: 60%; /* Reduced from 80% */
            max-width: 1000px; /* Reduced from 1200px */
            margin-left: auto;
            margin-right: auto;
        }

        .materials-title-card {
            background: #fff;
            border: 4px solid #03324a; /* Reduced from 5px */
            border-radius: 8px; /* Reduced from 10px */
            padding: 12px 24px; /* Reduced from 15px 30px */
            width: 800px; /* Reduced from 1000px */
            max-width: 100%; /* Ensure it doesn't exceed container width */
            margin: 0 auto;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            box-sizing: border-box; /* Include padding in width calculation */
            position: relative; /* Added to establish positioning context for back arrow */
        }

        .materials-title {
            font-size: 1.3rem; /* Reduced from 1.5rem */
            font-weight: 500;
            color: var(--primary-color);
            letter-spacing: 0.4px; /* Reduced from 0.5px */
            text-align: center;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        /* Update back arrow styling */
        .back-arrow {
            position: absolute;
            left: 16px; /* Reduced from 20px */
            top: 50%;
            transform: translateY(-50%);
            color: #03324a;
            font-size: 1.1rem; /* Reduced from 1.2rem */
            text-decoration: none;
            display: flex;
            align-items: center;
            z-index: 5; /* Added to ensure arrow appears above other elements */
        }
        
        /* Main Container */
        .import-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            padding: 28px;
            margin-bottom: 20px;
        }
        
        /* Section Titles */
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #03324a;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e9ecef;
        }
        
        /* Course Selection */
        .course-selection {
            margin-bottom: 28px;
        }
        
        .course-selection .form-select {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 12px;
            font-size: 1rem;
        }
        
        .course-selection .form-select:focus {
            border-color: #03324a;
            box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
        }
        
        /* Upload Section */
        .upload-section {
            background: #f8f9fa;
            border: 2px dashed #03324a;
            border-radius: 12px;
            padding: 32px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .upload-section:hover {
            border-color: #7c929f;
            background: #e9ecef;
        }
        
        .upload-icon {
            font-size: 3rem;
            color: #03324a;
            margin-bottom: 16px;
        }
        
        .upload-text {
            font-size: 1.2rem;
            font-weight: 600;
            color: #03324a;
            margin-bottom: 8px;
        }
        
        .upload-subtext {
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        /* Buttons */
        .btn-custom {
            background: #03324a;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-custom:hover {
            background: #7c929f;
            color: white;
            transform: translateY(-1px);
        }
        
        /* Pagination button styles */
        .btn-sidebar {
            background: #03324a;
            color: white;
            border: 1px solid #03324a;
            border-radius: 6px;
            padding: 6px 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-sidebar:hover {
            background: #7c929f;
            border-color: #7c929f;
            color: white;
        }
        
        .btn-outline-sidebar {
            background: transparent;
            color: #03324a;
            border: 1px solid #03324a;
            border-radius: 6px;
            padding: 6px 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-outline-sidebar:hover {
            background: #03324a;
            color: white;
        }
        
        .btn-outline-sidebar:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-outline-custom {
            background: transparent;
            color: #03324a;
            border: 2px solid #03324a;
            border-radius: 8px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-outline-custom:hover {
            background: #03324a;
            color: white;
        }
        
        /* Selected File Display */
        .selected-file {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
            display: none;
            align-items: center;
            gap: 12px;
        }
        
        .selected-file.show {
            display: flex;
        }
        
        .file-icon {
            font-size: 2rem;
            color: #155724;
        }
        
        .file-info h6 {
            margin: 0;
            color: #155724;
            font-weight: 600;
        }
        
        .file-info small {
            color: #155724;
            opacity: 0.8;
        }
        
        /* Loading */
        .loading-container {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 16px;
            margin: 16px 0;
            display: none;
            align-items: center;
            gap: 12px;
            justify-content: center;
        }
        
        .loading-container.show {
            display: flex;
        }
        
        .spinner-border {
            width: 1.5rem;
            height: 1.5rem;
        }
        
        /* Results Area */
        .results-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            margin-top: 20px;
            padding: 28px;
        }
        
        .results-container .card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            margin-bottom: 16px;
        }
        
        .results-container .form-control, 
        .results-container .form-select {
            border-radius: 6px;
            border: 1px solid #e9ecef;
        }
        
        .results-container .form-control:focus, 
        .results-container .form-select:focus {
            border-color: #03324a;
            box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
        }
        
        /* Navigation */
        .navigation-container {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            padding: 20px;
            text-align: center;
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
            .sidebar .profile-section {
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
                padding: 16px;
            }
            .import-header {
                padding: 20px;
            }
            .import-header h1 {
                font-size: 1.5rem;
            }
            .import-container {
                padding: 20px;
            }
        }
        @media (max-width: 767.98px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 12px;
            }
            .import-header {
                padding: 16px;
            }
            .import-header h1 {
                font-size: 1.3rem;
                flex-direction: column;
                gap: 8px;
            }
            .import-container {
                padding: 16px;
            }
            .upload-section {
                padding: 20px 16px;
            }
            .upload-icon {
                font-size: 2rem;
            }
        }
        .modal-lg {
            max-width: 800px;
        }

        /* Disabled dropdown styling */
        .form-select:disabled {
            background-color: #f8f9fa;
            opacity: 0.7;
            cursor: not-allowed;
        }

        .course-card-locked {
            background: linear-gradient(135deg, #e8f5e8 0%, #d4edda 100%);
            border: 2px solid #28a745;
            border-radius: 15px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.15);
        }

        .course-card-locked .course-icon {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .course-card-locked .course-details {
            flex: 1;
        }

        .course-card-locked .course-title {
            font-weight: 600;
            color: #155724;
            margin-bottom: 8px;
            font-size: 1.2rem;
        }

        .course-card-locked .course-program {
            color: #0d6348;
            margin-bottom: 4px;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .course-card-locked .course-specialization {
            color: #0c5460;
            font-size: 0.9rem;
            font-style: italic;
            margin: 0;
        }

        .lock-indicator {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 5px;
            color: #28a745;
            font-size: 1.5rem;
        }

        .lock-indicator span {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Animation for locked course */
        .course-card-locked {
            animation: lockSlideIn 0.5s ease-out;
        }

        @keyframes lockSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .course-card-locked {
                padding: 15px;
                gap: 12px;
            }
            
            .course-card-locked .course-icon {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }
            
            .lock-indicator {
                font-size: 1.2rem;
            }
        }
        
        /* Delete Icon Styles */
        .question-delete-icon {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 16px;
            z-index: 10;
            opacity: 0.8;
        }
        
        .question-delete-icon:hover {
            opacity: 1;
            background: #c82333;
            transform: scale(1.05);
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
        }
        
        .card {
            position: relative;
        }
        
        /* AI Button Styling */
        #generateTopicsAndExplanationsBtn {
            background: linear-gradient(135deg, #03324a 0%, #1565c0 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        #generateTopicsAndExplanationsBtn:hover {
            background: linear-gradient(135deg, #1565c0 0%, #03324a 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(3, 50, 74, 0.3);
        }
        
        #generateTopicsAndExplanationsBtn:disabled {
            opacity: 0.7;
            transform: none;
        }
        
        /* Math Helper Button Styles */
        .math-helper-btn {
            border-color: #03324a !important;
            color: #03324a !important;
            background: white !important;
            font-size: 14px;
            padding: 4px 8px !important;
            border-radius: 5px;
            transition: all 0.2s ease;
        }
        
        .math-helper-btn:hover {
            background: #03324a !important;
            color: white !important;
            border-color: #03324a !important;
        }
        
        /* Math Editable Input Styles */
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
        
        /* Style math-field elements inside contenteditable */
        .math-editable-input math-field {
            display: inline-block !important;
            margin: 0 2px;
            vertical-align: middle;
        }
        
        /* Hide original input that is replaced */
        input[data-math-enabled="true"],
        textarea[data-math-enabled="true"] {
            display: none !important;
        }
        
        /* Math Field Container Styles */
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
            border-color: #03324a;
            outline: none;
        }
        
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
        
        .ML__keyboard-container,
        div[class*="keyboard-container"] {
            position: fixed !important;
            bottom: 0 !important;
            top: auto !important;
            left: 0 !important;
            right: 0 !important;
            z-index: 1070 !important;
        }
        
        body .ML__keyboard[style*="top"],
        body .MLK__keyboard[style*="top"] {
            top: auto !important;
            bottom: 0 !important;
        }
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
                    if (!empty($adminInfo)) {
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
                <a class="nav-link" href="../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link active" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownDashboard" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownDashboard" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="../backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item" href="../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="../terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="../policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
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
            <div class="materials-title-card">
                <a href="../Admin_QuestionBank.php" class="back-arrow">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="materials-title">Import Questions From Pdf</div>
            </div>
        </div>
        <!-- Main Import Container -->
        <div class="import-container">
            <!-- Course Selection Section -->
            <div class="course-selection">
                <div class="section-title">
                    <i class="bi bi-book"></i>
                    Select Course
                </div>
                <!-- Hidden input to store the actual usercourseid -->
                <input type="hidden" id="selectedUserCourseId" name="usercourseid">
                
                <!-- Course Dropdown -->
                <select class="form-select" id="userCourseDropdown" name="usercourseid_temp">
                    <option value="">Loading...</option>
                </select>
                
                <small class="text-muted" id="courseHelpText">Choose the program, specialization, and course where you want to import the questions.</small>
            </div>

            <!-- File Upload Section -->
            <div class="section-title">
                <i class="bi bi-cloud-upload"></i>
                Upload Document
            </div>
            
            <form id="icrForm" action="icr_import_handler.php" method="POST" enctype="multipart/form-data">
                <input type="file" name="icrPdfFile" id="icrPdfFile" accept="application/pdf" style="display:none;" required>
                
                <div class="upload-section" id="uploadArea">
                    <i class="bi bi-file-earmark-arrow-up upload-icon"></i>
                    <div class="upload-text">Choose your PDF file</div>
                    <div class="upload-subtext">Supports PDF format only • Max size: 10MB</div>
                    <button type="button" class="btn-custom" id="icrSelectBtn">
                        <i class="bi bi-folder2-open"></i>
                        Browse Files
                    </button>
                </div>

                <div class="selected-file" id="selectedFile" style="cursor: pointer;" title="Click to change file">
                    <i class="bi bi-file-earmark-check file-icon"></i>
                    <div class="file-info">
                        <h6 id="fileName">Document selected</h6>
                        <small id="fileSize">Ready for processing • Click to change</small>
                    </div>
                </div>

                <div class="loading-container" id="icrLoading">
                    <div class="spinner-border text-warning" role="status"></div>
                    <span>Processing document with ICR technology, please wait...</span>
                </div>

                <div class="text-center mt-3">
                    <button type="submit" class="btn-custom" id="icrSubmitBtn" style="display:none;">
                        <i class="bi bi-cpu"></i>
                        Start ICR Processing
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Container -->
        <div class="results-container" id="icrQuestionsUI" style="display:none;"></div>

        <!-- AI Processing Loading Modal -->
        <div class="modal fade" id="aiProcessingModal" tabindex="-1" aria-labelledby="aiProcessingModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 15px; border: none;">
                    <div class="modal-body text-center p-5">
                        <div class="mb-4">
                            <div class="spinner-border text-primary" style="width: 4rem; height: 4rem;" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                        <h4 class="mb-3" style="color: #03324a;">AI Processing in Progress</h4>
                        <p class="mb-4 text-muted">ChatGPT is analyzing your questions and generating topics and explanations...</p>
                        <div class="progress mb-3" style="height: 10px; border-radius: 10px;">
                            <div class="progress-bar bg-primary progress-bar-striped progress-bar-animated" 
                                 id="aiProgressBar" role="progressbar" style="width: 0%" 
                                 aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div id="aiProgressText" class="text-muted">
                            <small>Initializing AI analysis...</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ICR Processing Loading Modal -->
        <div class="modal fade" id="icrProcessingModal" tabindex="-1" aria-labelledby="icrProcessingModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius: 15px; border: none;">
                    <div class="modal-body text-center p-5">
                        <div class="mb-4">
                            <div class="spinner-border text-success" style="width: 4rem; height: 4rem;" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                        <h4 class="mb-3" style="color: #28a745;">ICR Processing in Progress</h4>
                        <p class="mb-4 text-muted">Advanced OCR technology is extracting questions from your document...</p>
                        <div class="progress mb-3" style="height: 10px; border-radius: 10px;">
                            <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" 
                                 id="icrProgressBar" role="progressbar" style="width: 0%" 
                                 aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div id="icrProgressText" class="text-muted">
                            <small>Initializing document processing...</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="math-helper-import.js"></script>
    <script>
        // ICR UI logic only
        // --- UserCourse Dropdown Logic ---
        const userCourseDropdown = document.getElementById('userCourseDropdown');
        async function fetchUserCourses() {
            // Admin sees all courses (no facultyid needed)
            try {
                const resp = await fetch(`get_usercourses.php`);
                if (!resp.ok) return [];
                const data = await resp.json();
                return Array.isArray(data.usercourses) ? data.usercourses : [];
            } catch {
                return [];
            }
        }
        async function populateUserCourseDropdown() {
            const selectedUserCourseId = document.getElementById('selectedUserCourseId');
            const courseHelpText = document.getElementById('courseHelpText');
            
            userCourseDropdown.innerHTML = '<option value="">Loading...</option>';
            const usercourses = await fetchUserCourses();
            if (!usercourses.length) {
                userCourseDropdown.innerHTML = '<option value="">No courses found</option>';
                return;
            }
            
            // Check if usercourseid parameter is passed in URL
            const urlParams = new URLSearchParams(window.location.search);
            const preselectedCourseId = urlParams.get('usercourseid');
            
            // Populate dropdown with all courses
            userCourseDropdown.innerHTML = '<option value="">Select Program - Specialization - Course</option>';
            usercourses.forEach(uc => {
                const label = `${uc.program_name} - ${uc.course_name} - ${uc.specialization_name}`;
                const isSelected = preselectedCourseId && preselectedCourseId == uc.usercourseid ? ' selected' : '';
                userCourseDropdown.innerHTML += `<option value="${uc.usercourseid}"${isSelected}>${label}</option>`;
            });
            
            if (preselectedCourseId) {
                // Store the selected course ID in hidden input
                selectedUserCourseId.value = preselectedCourseId;
                
                // Simply disable the dropdown to make it non-changeable
                userCourseDropdown.disabled = true;
                
                // Also ensure the dropdown has the correct value for visual consistency
                userCourseDropdown.value = preselectedCourseId;
                
                // Update help text
                courseHelpText.innerHTML = `
                    <i class="bi bi-info-circle text-success"></i> 
                    Course has been selected and cannot be changed for this import session.
                `;
                courseHelpText.className = 'text-success fw-medium';
                
                console.log('Course preselected:', preselectedCourseId);
                console.log('Hidden input value set to:', selectedUserCourseId.value);
            } else {
                // Regular dropdown behavior if no course is preselected
                // Add event listener to update hidden input when selection changes
                userCourseDropdown.addEventListener('change', function() {
                    selectedUserCourseId.value = this.value;
                });
            }
        }
        populateUserCourseDropdown();
        const icrSelectBtn = document.getElementById('icrSelectBtn');
        const icrPdfFile = document.getElementById('icrPdfFile');
        const selectedFile = document.getElementById('selectedFile');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const icrSubmitBtn = document.getElementById('icrSubmitBtn');
        const icrForm = document.getElementById('icrForm');
        const icrLoading = document.getElementById('icrLoading');
        const uploadArea = document.getElementById('uploadArea');

        // File selection handler
        icrSelectBtn.addEventListener('click', function(e) {
            e.preventDefault();
            icrPdfFile.click();
        });

        // Also allow clicking on upload area
        uploadArea.addEventListener('click', function(e) {
            if (e.target === uploadArea || e.target.closest('.upload-section')) {
                icrPdfFile.click();
            }
        });

        // Allow clicking on selected file to change file
        selectedFile.addEventListener('click', function(e) {
            icrPdfFile.click();
        });

        // File change handler
        icrPdfFile.addEventListener('change', function() {
            if (icrPdfFile.files.length) {
                const file = icrPdfFile.files[0];
                const fileSizeKB = Math.round(file.size / 1024);
                const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                
                fileName.textContent = file.name;
                fileSize.textContent = fileSizeMB < 1 ? `${fileSizeKB} KB` : `${fileSizeMB} MB`;
                
                selectedFile.classList.add('show');
                icrSubmitBtn.style.display = "inline-flex";
                uploadArea.style.display = "none";
                
                // Clear previous results when new file is selected
                const mainUI = document.getElementById('icrQuestionsUI');
                if (mainUI) {
                    mainUI.innerHTML = '';
                    mainUI.style.display = 'none';
                }
            } else {
                selectedFile.classList.remove('show');
                icrSubmitBtn.style.display = "none";
                uploadArea.style.display = "block";
            }
        });

        // Form submission handler
        icrForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Clear previous results to reset pagination state
            const mainUI = document.getElementById('icrQuestionsUI');
            if (mainUI) {
                mainUI.innerHTML = '';
                mainUI.style.display = 'none';
            }
            
            // Show ICR processing modal instead of inline loading
            const icrModal = new bootstrap.Modal(document.getElementById('icrProcessingModal'));
            icrModal.show();
            icrSubmitBtn.disabled = true;

            // Initialize progress
            updateICRProgress(0, 'Initializing document processing...');

            // Use the correct field name for save_pdf_questions.php
            const formData = new FormData();
            if (icrPdfFile.files.length) {
                formData.append('pdf_file', icrPdfFile.files[0]);
                
                // Update progress
                updateICRProgress(20, 'Uploading document...');
            } else {
                icrModal.hide();
                icrSubmitBtn.disabled = false;
                alert('Please select a PDF file.');
                return;
            }

            // Update progress for processing
            setTimeout(() => {
                updateICRProgress(40, 'Analyzing document structure...');
            }, 500);

            setTimeout(() => {
                updateICRProgress(60, 'Extracting text with OCR technology...');
            }, 1000);

            fetch('icr_backend/save_pdf_questions.php', {
                method: 'POST',
                body: formData
            })
            .then(async resp => {
                updateICRProgress(80, 'Processing server response...');
                
                if (!resp.ok) {
                    throw new Error("Server error: " + resp.status);
                }
                const text = await resp.text();
                try {
                    return JSON.parse(text);
                } catch (err) {
                    console.error("Raw response from save_pdf_questions.php:", text);
                    throw new Error("Invalid JSON response from server. See console for details.");
                }
            })
            .then(data => {
                updateICRProgress(100, 'ICR processing complete!');
                
                setTimeout(() => {
                    icrModal.hide();
                    icrSubmitBtn.disabled = false;

                    if (!data.success) {
                        alert(data.error || "ICR import failed or no questions found.");
                        return;
                    }

                    // Display extracted questions
                    if (Array.isArray(data.questions) && data.questions.length > 0) {
                        showExtractedQuestionsModal(data.questions);
                    } else {
                        alert("No questions extracted.");
                    }
                }, 500);
            })
            .catch((err) => {
                icrModal.hide();
                icrSubmitBtn.disabled = false;
                alert("An error occurred during ICR import. " + (err && err.message ? err.message : ""));
            });
        });

        // Add a function to fetch topics from the backend
        async function fetchTopics(usercourseid) {
            console.log('Fetching topics for usercourseid:', usercourseid);
            
            if (!usercourseid) {
                console.error('No usercourseid provided to fetchTopics');
                return [];
            }
            
            try {
                const url = `get_topics_by_course.php?usercourseid=${usercourseid}`;
                console.log('Fetching from URL:', url);
                
                const resp = await fetch(url);
                console.log('Response status:', resp.status, resp.statusText);
                
                if (!resp.ok) {
                    console.error('Response not ok:', resp.status, resp.statusText);
                    const errorText = await resp.text();
                    console.error('Error response text:', errorText);
                    return [];
                }
                
                const responseText = await resp.text();
                console.log('Raw response text:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    console.error('Response was not valid JSON:', responseText);
                    return [];
                }
                
                console.log('Parsed response data:', data);
                
                if (data.success && Array.isArray(data.topics)) {
                    console.log('Successfully fetched', data.topics.length, 'topics');
                    return data.topics;
                } else {
                    console.error('Response indicates failure:', data.message || 'Unknown error');
                    return [];
                }
            } catch (error) {
                console.error('Error fetching topics:', error);
                return [];
            }
        }

        // Only display in main UI
        async function showExtractedQuestionsModal(questions) {
            const mainUI = document.getElementById('icrQuestionsUI');
            
            // CRITICAL: Completely clear and reset the UI first to remove old pagination state
            mainUI.innerHTML = '';
            mainUI.style.display = 'none';
            
            // Get the selected usercourseid from the hidden input (or dropdown if not locked)
            const selectedUserCourseId = document.getElementById('selectedUserCourseId').value || userCourseDropdown.value;
            console.log('Selected User Course ID for topic fetching:', selectedUserCourseId);
            
            if (!selectedUserCourseId) {
                alert('Please select a course before extracting questions.');
                return;
            }
            
            const topics = await fetchTopics(selectedUserCourseId);
            console.log('Fetched topics:', topics);
            console.log('Topics count:', topics.length);
            
            // Now show the results container with fresh content
            mainUI.style.display = 'block';
            
            // Helper to strip leading number/letter from question/choice
            function cleanText(text) {
                if (!text) return '';
                // Remove '1. ', '2. ', etc. and 'a) ', 'b) ', etc. at start
                return text.replace(/^\s*\d+\s*[\.|\)]\s*/i, '').replace(/^\s*[a-dA-D][\.|\)]\s*/i, '');
            }
            
            // CRITICAL FIX: Filter out empty questions BEFORE rendering
            // Only include questions that have actual content
            const validQuestions = questions.filter(q => {
                const cleanedQuestion = cleanText(q.question || q.question_text || '');
                return cleanedQuestion.trim().length > 0;
            });
            
            console.log('Original questions array length:', questions.length);
            console.log('Valid questions after filtering:', validQuestions.length);
            
            if (!validQuestions.length) {
                mainUI.innerHTML = `
                    <div class="section-title">
                        <i class="bi bi-exclamation-triangle"></i>
                        No Questions Found
                    </div>
                    <div class="alert alert-warning mb-0">No questions could be extracted from the document. Please check the document format and try again.</div>
                `;
            } else {
                let html = `
                    <div class="section-title">
                        <i class="bi bi-check-circle"></i>
                        Extracted Questions 
                    </div>
                    <p class="text-muted mb-4">Review and edit the questions below before saving them to your question bank.</p>
                    <form id="icrQuestionsForm"><div class="row" id="questionsContainer">`;
                validQuestions.forEach((q, idx) => {
                    const cleanedQuestion = cleanText(q.question || q.question_text || '');
                    html += `<div class="col-12 mb-4 question-item" data-question-index="${idx}" style="display: none;">
                        <div class="card shadow-lg" style="border-radius:18px;">
                            <button class="question-delete-icon" title="Delete question" onclick="deleteQuestion(${idx})" type="button">
                                <i class="bi bi-trash"></i>
                            </button>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Question ${idx + 1}</label>
                                    <div class="position-relative">
                                        <input type="text" class="form-control fw-bold" name="question_${idx}" value="${cleanedQuestion}" placeholder="Question text" style="padding-right: 45px;">
                                        <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10;">
                                            <i class="bi bi-calculator"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Question Image (optional)</label>
                                    <input type="file" class="form-control" name="question_img_${idx}" accept="image/*">
                                </div>
                                <div class="ms-3 mb-3">
                                    <label class="form-label">Answer Choices</label>`;
                    ['A','B','C','D'].forEach(letter => {
                        if (q.choices && q.choices[letter]) {
                            const cleanedChoice = cleanText(q.choices[letter]);
                            if (cleanedChoice) {
                                html += `<div class="mb-2">
                                    <span class="fw-bold me-2">${letter}.</span>
                                    <div class="position-relative d-inline-block w-75 mb-1">
                                        <input type="text" class="form-control" name="choice_${idx}_${letter}" value="${cleanedChoice}" placeholder="Choice ${letter}" style="padding-right: 45px;">
                                        <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; right: 5px; top: 50%; transform: translateY(-50%); z-index: 10;">
                                            <i class="bi bi-calculator"></i>
                                        </button>
                                    </div>
                                    <input type="file" class="form-control d-inline-block w-75 mt-1" name="choice_img_${idx}_${letter}" accept="image/*">
                                </div>`;
                            }
                        }
                    });
                    html += `</div><div class="row">`;
                    // Topic select
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Topic</label>
                        <select class="form-select" name="topic_${idx}">
                            <option value="">Select topic</option>`;
                    topics.forEach(t => {
                        // Use topicid as value, topic_name as display
                        if (typeof t === 'object' && t.topicid && t.topic_name) {
                            html += `<option value="${t.topicid}"${q.topic == t.topicid ? ' selected' : ''}>${t.topic_name}</option>`;
                        }
                    });
                    html += `</select>
                    </div>`;
                    // Correct answer select
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Correct Answer</label>
                        <select class="form-select" name="correct_${idx}">
                            <option value="">Select</option>
                            <option value="A"${q.correct_ans === 'A' ? ' selected' : ''}>A</option>
                            <option value="B"${q.correct_ans === 'B' ? ' selected' : ''}>B</option>
                            <option value="C"${q.correct_ans === 'C' ? ' selected' : ''}>C</option>
                            <option value="D"${q.correct_ans === 'D' ? ' selected' : ''}>D</option>
                        </select>
                    </div>`;
                    // Points input
                    html += `<div class="col-md-4 mb-2">
                        <label class="form-label">Points</label>
                        <input type="number" class="form-control" name="points_${idx}" value="${q.points || '1'}" min="0.5" max="10" step="0.5" placeholder="Points">
                    </div>`;
                    // Explanation input
                    html += `<div class="col-12 mb-3">
                        <label class="form-label">Explanation (optional)</label>
                        <textarea class="form-control" name="explanation_${idx}" rows="2" placeholder="Explain why this is the correct answer...">${q.explanation || ''}</textarea>
                    </div>`;
                    html += `</div></div></div></div>`;
                });
                html += '</div>';
                
                // Add pagination controls
                html += `
                    <div class="d-flex justify-content-center align-items-center mt-4 mb-4 flex-wrap">
                        <button type="button" class="btn btn-outline-sidebar me-2" id="prevPageBtn" disabled>
                            <i class="bi bi-chevron-left"></i> Previous
                        </button>
                        <div id="pageNumbersContainer" class="d-flex gap-1 mx-2"></div>
                        <button type="button" class="btn btn-outline-sidebar ms-2" id="nextPageBtn">
                            Next <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                `;
                
                // Add Save Questions button
                html += `<div class="text-center mt-4">
                    <button type="button" class="btn-custom me-3" id="generateTopicsAndExplanationsBtn">
                        <i class="bi bi-robot"></i> AI: Generate Topics & Explanations
                    </button>
                    <button type="button" class="btn-custom" id="saveQuestionsBtn">
                        <i class="bi bi-save"></i> Save Questions to Bank
                    </button>
                </div>`;
                html += '</form>';
                mainUI.innerHTML = html;
                
                // Check OpenAI status and disable button if not enabled
                checkOpenAIStatus();
                
                // Initialize pagination - use validQuestions.length not questions.length
                let currentPage = 1;
                const questionsPerPage = 10;
                const totalQuestions = validQuestions.length;
                const totalPages = Math.ceil(totalQuestions / questionsPerPage);
                
                console.log('=== PAGINATION INITIALIZED ===');
                console.log('Total Questions:', totalQuestions);
                console.log('Questions Per Page:', questionsPerPage);
                console.log('Total Pages:', totalPages);
                console.log('==============================');
                
                function renderPageNumbers() {
                    const pageNumbersContainer = document.getElementById('pageNumbersContainer');
                    pageNumbersContainer.innerHTML = '';
                    
                    // Calculate range of page numbers to show
                    let startPage = Math.max(1, currentPage - 2);
                    let endPage = Math.min(totalPages, currentPage + 2);
                    
                    // Adjust if we're near the start or end
                    if (currentPage <= 3) {
                        endPage = Math.min(5, totalPages);
                    }
                    if (currentPage >= totalPages - 2) {
                        startPage = Math.max(1, totalPages - 4);
                    }
                    
                    // Add first page and ellipsis if needed
                    if (startPage > 1) {
                        const firstBtn = document.createElement('button');
                        firstBtn.type = 'button';
                        firstBtn.className = 'btn btn-sm btn-outline-sidebar';
                        firstBtn.textContent = '1';
                        firstBtn.addEventListener('click', () => showPage(1));
                        pageNumbersContainer.appendChild(firstBtn);
                        
                        if (startPage > 2) {
                            const ellipsis = document.createElement('span');
                            ellipsis.className = 'px-2';
                            ellipsis.textContent = '...';
                            pageNumbersContainer.appendChild(ellipsis);
                        }
                    }
                    
                    // Add page numbers
                    for (let i = startPage; i <= endPage; i++) {
                        const pageBtn = document.createElement('button');
                        pageBtn.type = 'button';
                        pageBtn.className = i === currentPage ? 'btn btn-sm btn-sidebar' : 'btn btn-sm btn-outline-sidebar';
                        pageBtn.textContent = i;
                        pageBtn.addEventListener('click', () => showPage(i));
                        pageNumbersContainer.appendChild(pageBtn);
                    }
                    
                    // Add ellipsis and last page if needed
                    if (endPage < totalPages) {
                        if (endPage < totalPages - 1) {
                            const ellipsis = document.createElement('span');
                            ellipsis.className = 'px-2';
                            ellipsis.textContent = '...';
                            pageNumbersContainer.appendChild(ellipsis);
                        }
                        
                        const lastBtn = document.createElement('button');
                        lastBtn.type = 'button';
                        lastBtn.className = 'btn btn-sm btn-outline-sidebar';
                        lastBtn.textContent = totalPages;
                        lastBtn.addEventListener('click', () => showPage(totalPages));
                        pageNumbersContainer.appendChild(lastBtn);
                    }
                }
                
                function showPage(page) {
                    const questionItems = document.querySelectorAll('.question-item');
                    const start = (page - 1) * questionsPerPage;
                    const end = start + questionsPerPage;
                    
                    questionItems.forEach((item, idx) => {
                        if (idx >= start && idx < end) {
                            item.style.display = 'block';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                    
                    currentPage = page;
                    document.getElementById('prevPageBtn').disabled = page === 1;
                    document.getElementById('nextPageBtn').disabled = page === totalPages;
                    
                    // Update page numbers
                    renderPageNumbers();
                    
                    // Scroll to top of questions container
                    document.getElementById('questionsContainer').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                
                // Show first page
                showPage(1);
                
                // Add event listeners for pagination buttons
                document.getElementById('prevPageBtn').addEventListener('click', () => {
                    if (currentPage > 1) showPage(currentPage - 1);
                });
                
                document.getElementById('nextPageBtn').addEventListener('click', () => {
                    if (currentPage < totalPages) showPage(currentPage + 1);
                });

                // Add event listener for AI Generate button
                const generateBtn = document.getElementById('generateTopicsAndExplanationsBtn');
                if (generateBtn) {
                    generateBtn.addEventListener('click', async function() {
                        await generateTopicsAndExplanations();
                    });
                }

                // Add event listener for Save Questions button
                const saveBtn = document.getElementById('saveQuestionsBtn');
                if (saveBtn) {
                    saveBtn.addEventListener('click', async function() {
                        const form = document.getElementById('icrQuestionsForm');
                        const formData = new FormData(form);
                        
                        // Helper function to get value from input or contenteditable div
                        function getFieldValue(name) {
                            const element = form.querySelector(`[name="${name}"]`) || 
                                          form.querySelector(`[data-input-name="${name}"]`);
                            if (!element) return '';
                            
                            // Check if it's a contenteditable div
                            if (element.getAttribute('contenteditable') === 'true') {
                                // Extract text from contenteditable, including math formulas
                                let text = '';
                                element.childNodes.forEach(node => {
                                    if (node.nodeType === Node.TEXT_NODE) {
                                        text += node.textContent;
                                    } else if (node.nodeName === 'MATH-FIELD') {
                                        // Extract LaTeX from math-field
                                        const latex = node.getAttribute('data-latex') || node.value || '';
                                        text += latex;
                                    }
                                });
                                return text;
                            } else {
                                // Regular input or textarea
                                return element.value || '';
                            }
                        }
                        
                        // Add question count for backend (count only visible question cards)
                        const questionCount = document.querySelectorAll('.card').length;
                        formData.append('question_count', questionCount);
                        // Add selected usercourseid from hidden input (or dropdown if not locked)
                        const selectedUserCourseId = document.getElementById('selectedUserCourseId').value || userCourseDropdown.value;
                        formData.append('usercourseid', selectedUserCourseId);
                        
                        // Prepare data for backend
                        let questions = [];
                        for (let i = 0; i < questionCount; i++) {
                            const topic = formData.get(`topic_${i}`);
                            const correct = formData.get(`correct_${i}`);
                            console.log(`Question ${i}: topic=`, topic, 'correct=', correct);
                            
                            questions.push({
                                question: getFieldValue(`question_${i}`),
                                question_img: formData.get(`question_img_${i}`),
                                a: getFieldValue(`choice_${i}_A`),
                                a_img: formData.get(`choice_img_${i}_A`),
                                b: getFieldValue(`choice_${i}_B`),
                                b_img: formData.get(`choice_img_${i}_B`),
                                c: getFieldValue(`choice_${i}_C`),
                                c_img: formData.get(`choice_img_${i}_C`),
                                d: getFieldValue(`choice_${i}_D`),
                                d_img: formData.get(`choice_img_${i}_D`),
                                points: formData.get(`points_${i}`) || '1',
                                explanation: formData.get(`explanation_${i}`) || '',
                                topicid: formData.get(`topic_${i}`) || '',
                                correct_ans: formData.get(`correct_${i}`) || '',
                            });
                        }
                        // Validate mandatory fields
                        let missingFields = false;
                        for (let i = 0; i < questions.length; i++) {
                            if (!questions[i].topicid || !questions[i].correct_ans) {
                                missingFields = true;
                                break;
                            }
                        }
                        if (!selectedUserCourseId) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Missing Required Fields',
                                text: 'Please select a Program / Specialization / Course.'
                            });
                            return;
                        }
                        if (missingFields) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Missing Required Fields',
                                text: 'Topic and Correct Answer are required for every question.'
                            });
                            return;
                        }
                        // Build FormData for backend
                        const backendFormData = new FormData();
                        backendFormData.append('question_count', questions.length);
                        backendFormData.append('usercourseid', selectedUserCourseId);
                        questions.forEach((q, i) => {
                            backendFormData.append(`question_${i}`, q.question);
                            if (q.question_img instanceof File) backendFormData.append(`question_img_${i}`, q.question_img);
                            backendFormData.append(`choice_${i}_A`, q.a);
                            if (q.a_img instanceof File) backendFormData.append(`choice_img_${i}_A`, q.a_img);
                            backendFormData.append(`choice_${i}_B`, q.b);
                            if (q.b_img instanceof File) backendFormData.append(`choice_img_${i}_B`, q.b_img);
                            backendFormData.append(`choice_${i}_C`, q.c);
                            if (q.c_img instanceof File) backendFormData.append(`choice_img_${i}_C`, q.c_img);
                            backendFormData.append(`choice_${i}_D`, q.d);
                            if (q.d_img instanceof File) backendFormData.append(`choice_img_${i}_D`, q.d_img);
                            backendFormData.append(`points_${i}`, q.points);
                            backendFormData.append(`explanation_${i}`, q.explanation);
                            backendFormData.append(`topic_${i}`, q.topicid);
                            backendFormData.append(`correct_${i}`, q.correct_ans.toLowerCase());
                        });
                        // Send to backend for saving
                        try {
                            const resp = await fetch('save_imported_questions.php', {
                                method: 'POST',
                                body: backendFormData
                            });
                            const text = await resp.text();
                            let result;
                            try {
                                result = JSON.parse(text);
                                console.log('Returned JSON from save_imported_questions.php:', result);
                            } catch (err) {
                                console.error('Raw response from save_imported_questions.php:', text);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Server Error',
                                    text: 'Invalid JSON response from server. See console for details.'
                                });
                                return;
                            }
                            if (result.success && Array.isArray(result.results)) {
                                let successCount = 0;
                                let errorMessages = [];
                                let duplicateIndexes = [];
                                result.results.forEach((qres, idx) => {
                                    if (qres.success) {
                                        successCount++;
                                    } else if (qres.duplicate) {
                                        duplicateIndexes.push(idx);
                                        errorMessages.push(`Question ${idx + 1}: ${qres.message || 'Duplicate question.'}`);
                                    } else {
                                        errorMessages.push(`Question ${idx + 1}: ${qres.error || 'Unknown error'}`);
                                    }
                                });
                                if (duplicateIndexes.length > 0) {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Duplicate Questions Found',
                                        html: `<b>${errorMessages.length} duplicate(s) detected.</b><br><br><b>Details:</b><br>` + errorMessages.join('<br>') + '<br><br>Do you want to skip duplicates and proceed with saving the rest?',
                                        showCancelButton: true,
                                        confirmButtonText: 'Skip Duplicates & Proceed',
                                        cancelButtonText: 'Cancel'
                                    }).then((resultSwal) => {
                                        if (resultSwal.isConfirmed) {
                                            // Optionally, you can re-submit only non-duplicate questions here
                                            Swal.fire({
                                                icon: 'success',
                                                title: 'Saved',
                                                text: `${successCount} questions saved. Duplicates were skipped.`
                                            }).then(() => {
                                                clearAllQuestions();
                                            });
                                        }
                                    });
                                } else if (errorMessages.length === 0) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success',
                                        text: `All ${successCount} questions saved successfully!`
                                    }).then(() => {
                                        clearAllQuestions();
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Partial Success',
                                        html: `<b>${successCount} questions saved.</b><br><br><b>Errors:</b><br>` + errorMessages.join('<br>'),
                                    });
                                }
                            } else if (result.success) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success',
                                    text: 'Questions saved successfully!'
                                }).then(() => {
                                    clearAllQuestions();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Save Failed',
                                    text: result.message || 'Unknown error'
                                });
                            }
                        } catch (err) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: err && err.message ? err.message : 'Error saving questions.'
                            });
                        }
                    });
                }
            }
        }
        
        // Helper function to convert image file to base64
        function convertImageToBase64(file) {
            return new Promise((resolve, reject) => {
                if (!file) {
                    resolve(null);
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    resolve(e.target.result);
                };
                reader.onerror = function(error) {
                    console.error('Error reading file:', error);
                    resolve(null);
                };
                reader.readAsDataURL(file);
            });
        }
        
        // Check OpenAI status
        async function checkOpenAIStatus() {
            try {
                const response = await fetch('get_openai_status.php');
                const data = await response.json();
                
                const generateBtn = document.getElementById('generateTopicsAndExplanationsBtn');
                if (generateBtn) {
                    if (!data.enabled) {
                        generateBtn.disabled = true;
                        generateBtn.style.opacity = '0.5';
                        generateBtn.style.cursor = 'not-allowed';
                        generateBtn.title = 'AI features are currently disabled. Please enable OpenAI in system settings.';
                        generateBtn.innerHTML = '<i class="bi bi-robot"></i> AI: Feature Not Available';
                    }
                }
            } catch (error) {
                console.error('Error checking OpenAI status:', error);
            }
        }
        
        // AI-powered topic identification and explanation generation
        async function generateTopicsAndExplanations() {
            // Check OpenAI status first
            try {
                const statusResponse = await fetch('get_openai_status.php');
                const statusData = await statusResponse.json();
                
                if (!statusData.enabled) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Feature Not Available',
                        text: 'AI features are currently disabled. Please enable OpenAI in system settings to use this feature.',
                        confirmButtonColor: '#03324a'
                    });
                    return;
                }
            } catch (error) {
                console.error('Error checking OpenAI status:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to verify AI feature status. Please try again.',
                    confirmButtonColor: '#03324a'
                });
                return;
            }
            
            const generateBtn = document.getElementById('generateTopicsAndExplanationsBtn');
            const originalText = generateBtn.innerHTML;
            
            try {
                // Disable the button first
                generateBtn.disabled = true;
                
                // Collect all questions data with images FIRST (before showing modal)
                const questionCards = document.querySelectorAll('.col-12.mb-4');
                const questions = [];
                
                // Helper function to get value from input or contenteditable div
                function getElementValue(selector) {
                    const element = selector;
                    if (!element) return '';
                    
                    // Check if it's a contenteditable div
                    if (element.getAttribute('contenteditable') === 'true') {
                        // Extract text from contenteditable, including math formulas
                        let text = '';
                        element.childNodes.forEach(node => {
                            if (node.nodeType === Node.TEXT_NODE) {
                                text += node.textContent;
                            } else if (node.nodeName === 'MATH-FIELD') {
                                // Extract LaTeX from math-field
                                const latex = node.getAttribute('data-latex') || node.value || '';
                                text += latex;
                            }
                        });
                        return text;
                    } else {
                        // Regular input or textarea
                        return element.value || '';
                    }
                }
                
                // Process questions with potential images
                for (let index = 0; index < questionCards.length; index++) {
                    const card = questionCards[index];
                    
                    // Look for both input and contenteditable div
                    const questionInput = card.querySelector(`input[name="question_${index}"]`) || 
                                        card.querySelector(`[data-input-name="question_${index}"]`);
                    const choiceAInput = card.querySelector(`input[name="choice_${index}_A"]`) || 
                                        card.querySelector(`[data-input-name="choice_${index}_A"]`);
                    const choiceBInput = card.querySelector(`input[name="choice_${index}_B"]`) || 
                                        card.querySelector(`[data-input-name="choice_${index}_B"]`);
                    const choiceCInput = card.querySelector(`input[name="choice_${index}_C"]`) || 
                                        card.querySelector(`[data-input-name="choice_${index}_C"]`);
                    const choiceDInput = card.querySelector(`input[name="choice_${index}_D"]`) || 
                                        card.querySelector(`[data-input-name="choice_${index}_D"]`);
                    
                    const questionText = getElementValue(questionInput);
                    const choiceA = getElementValue(choiceAInput);
                    const choiceB = getElementValue(choiceBInput);
                    const choiceC = getElementValue(choiceCInput);
                    const choiceD = getElementValue(choiceDInput);
                    const correctAnswer = card.querySelector(`select[name="correct_${index}"]`)?.value || '';
                    
                    if (questionText.trim()) {
                        const questionData = {
                            index: index,
                            question: questionText,
                            choices: {
                                A: choiceA,
                                B: choiceB,
                                C: choiceC,
                                D: choiceD
                            },
                            correctAnswer: correctAnswer,
                            images: {}
                        };
                        
                        // Collect image files
                        const questionImg = card.querySelector(`input[name="question_img_${index}"]`)?.files[0];
                        const choiceImgA = card.querySelector(`input[name="choice_img_${index}_A"]`)?.files[0];
                        const choiceImgB = card.querySelector(`input[name="choice_img_${index}_B"]`)?.files[0];
                        const choiceImgC = card.querySelector(`input[name="choice_img_${index}_C"]`)?.files[0];
                        const choiceImgD = card.querySelector(`input[name="choice_img_${index}_D"]`)?.files[0];
                        
                        // Convert images to base64
                        if (questionImg) {
                            questionData.images.question = await convertImageToBase64(questionImg);
                        }
                        if (choiceImgA) {
                            questionData.images.A = await convertImageToBase64(choiceImgA);
                        }
                        if (choiceImgB) {
                            questionData.images.B = await convertImageToBase64(choiceImgB);
                        }
                        if (choiceImgC) {
                            questionData.images.C = await convertImageToBase64(choiceImgC);
                        }
                        if (choiceImgD) {
                            questionData.images.D = await convertImageToBase64(choiceImgD);
                        }
                        
                        questions.push(questionData);
                    }
                }
                
                if (questions.length === 0) {
                    throw new Error('No valid questions found to analyze');
                }
                
                // VALIDATE CORRECT ANSWERS BEFORE SHOWING MODAL
                const questionsWithoutCorrectAnswer = [];
                questions.forEach((q, index) => {
                    if (!q.correctAnswer || q.correctAnswer.trim() === '') {
                        questionsWithoutCorrectAnswer.push(index + 1);
                    }
                });
                
                if (questionsWithoutCorrectAnswer.length > 0) {
                    throw new Error(`Please select correct answers for Question(s): ${questionsWithoutCorrectAnswer.join(', ')} before proceeding with AI analysis.`);
                }
                
                // NOW show loading modal after validation passes
                const aiModal = new bootstrap.Modal(document.getElementById('aiProcessingModal'), {
                    backdrop: 'static',
                    keyboard: false
                });
                aiModal.show();
                
                // Update progress
                updateAIProgress(10, 'Collecting question data...');
                
                updateAIProgress(25, `Preparing ${questions.length} questions for AI analysis${questions.some(q => Object.keys(q.images).length > 0) ? ' (including image analysis)' : ''}...`);
                
                console.log('Sending questions to AI:', questions);
                
                // Get selected course ID
                const selectedUserCourseId = document.getElementById('selectedUserCourseId').value || userCourseDropdown.value;
                
                updateAIProgress(40, 'Sending request to ChatGPT 4...');
                
                // Call AI API for topic identification and explanation generation
                const response = await fetch('ai_topic_and_explanation_generator.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        questions: questions,
                        usercourseid: selectedUserCourseId
                    })
                });
                
                updateAIProgress(70, 'Processing AI response...');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                console.log('AI Response:', result);
                
                if (!result.success) {
                    throw new Error(result.message || 'AI processing failed');
                }
                
                updateAIProgress(90, 'Applying AI-generated content...');
                
                // Apply the AI-generated topics and explanations
                applyAIResults(result);
                
                updateAIProgress(100, 'AI processing complete!');
                
                // Hide modal after a short delay
                setTimeout(() => {
                    aiModal.hide();
                    
                    // Show success message
                    Swal.fire({
                        title: 'AI Processing Complete!',
                        text: `Successfully analyzed ${questions.length} questions and generated topics and explanations.`,
                        icon: 'success',
                        confirmButtonText: 'Great!'
                    });
                }, 1000);
                
            } catch (error) {
                console.error('AI processing error:', error);
                
                // Hide modal
                const aiModal = bootstrap.Modal.getInstance(document.getElementById('aiProcessingModal'));
                if (aiModal) {
                    aiModal.hide();
                }
                
                Swal.fire({
                    title: 'AI Processing Failed',
                    text: error.message || 'Failed to process questions with AI',
                    icon: 'error',
                    confirmButtonText: 'OK'
                });
            } finally {
                // Restore button state
                generateBtn.disabled = false;
            }
        }
        
        // Update AI progress modal
        function updateAIProgress(percentage, message) {
            const progressBar = document.getElementById('aiProgressBar');
            const progressText = document.getElementById('aiProgressText');
            
            if (progressBar) {
                progressBar.style.width = percentage + '%';
                progressBar.setAttribute('aria-valuenow', percentage);
            }
            
            if (progressText) {
                progressText.innerHTML = `<small>${message}</small>`;
            }
        }

        // Update ICR progress modal
        function updateICRProgress(percentage, message) {
            const progressBar = document.getElementById('icrProgressBar');
            const progressText = document.getElementById('icrProgressText');
            
            if (progressBar) {
                progressBar.style.width = percentage + '%';
                progressBar.setAttribute('aria-valuenow', percentage);
            }
            
            if (progressText) {
                progressText.innerHTML = `<small>${message}</small>`;
            }
        }
        
        // Apply AI-generated results to the form
        function applyAIResults(result) {
            console.log('Applying AI results:', result);
            
            // Apply topic identifications
            if (result.topicMappings) {
                result.topicMappings.forEach(mapping => {
                    const topicSelect = document.querySelector(`select[name="topic_${mapping.questionIndex}"]`);
                    if (topicSelect && mapping.topicId) {
                        topicSelect.value = mapping.topicId;
                        
                        // Add tooltip for AI-generated topic (without color indicators)
                        if (mapping.isNewTopic) {
                            topicSelect.title = `AI-suggested new topic: ${mapping.topicName} (${mapping.confidence} confidence)`;
                        } else {
                            topicSelect.title = `AI-matched existing topic: ${mapping.topicName} (${mapping.confidence} confidence)`;
                        }
                    }
                });
            }
            
            // Apply explanations
            if (result.explanations) {
                result.explanations.forEach(explanation => {
                    const explanationTextarea = document.querySelector(`textarea[name="explanation_${explanation.questionIndex}"]`);
                    if (explanationTextarea) {
                        explanationTextarea.value = explanation.explanation;
                        explanationTextarea.title = 'AI-generated explanation';
                        
                        // Set a reasonable height with scrolling for long explanations
                        explanationTextarea.style.height = 'auto';
                        const maxHeight = 120; // Approximately 4-5 lines
                        const scrollHeight = explanationTextarea.scrollHeight;
                        
                        if (scrollHeight > maxHeight) {
                            explanationTextarea.style.height = maxHeight + 'px';
                            explanationTextarea.style.overflowY = 'auto';
                        } else {
                            explanationTextarea.style.height = scrollHeight + 'px';
                            explanationTextarea.style.overflowY = 'hidden';
                        }
                    }
                });
            }
            
            // Show summary of AI processing
            let summaryMessage = 'AI Processing Results:\n\n';
            
            if (result.topicMappings) {
                const existingTopics = result.topicMappings.filter(m => !m.isNewTopic).length;
                const newTopics = result.topicMappings.filter(m => m.isNewTopic).length;
                summaryMessage += `Topics Identified: ${result.topicMappings.length}\n`;
                summaryMessage += `- Matched to existing: ${existingTopics}\n`;
                summaryMessage += `- New topics suggested: ${newTopics}\n`;
            }
            
            if (result.explanations) {
                summaryMessage += `Explanations Generated: ${result.explanations.length}\n`;
            }
            
            console.log(summaryMessage);
        }
        
        // Function to delete a question from the imported questions
        function deleteQuestion(questionIndex) {
            Swal.fire({
                title: 'Delete Question?',
                text: `Are you sure you want to delete Question ${questionIndex + 1}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Find and remove the question card
                    const questionCards = document.querySelectorAll('.col-12.mb-4');
                    if (questionCards[questionIndex]) {
                        questionCards[questionIndex].remove();
                        
                        // Update question numbers for remaining cards
                        updateQuestionNumbers();
                        
                        Swal.fire(
                            'Deleted!',
                            'The question has been deleted.',
                            'success'
                        );
                    }
                }
            });
        }
        
        // Function to update question numbers after deletion
        function updateQuestionNumbers() {
            const questionCards = document.querySelectorAll('.col-12.mb-4');
            questionCards.forEach((card, index) => {
                // Update question label
                const questionLabel = card.querySelector('.form-label.fw-bold');
                if (questionLabel) {
                    questionLabel.textContent = `Question ${index + 1}`;
                }
                
                // Update delete button onclick
                const deleteBtn = card.querySelector('.question-delete-icon');
                if (deleteBtn) {
                    deleteBtn.setAttribute('onclick', `deleteQuestion(${index})`);
                }
                
                // Update form field names
                const inputs = card.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    const name = input.getAttribute('name');
                    if (name) {
                        // Replace old index with new index in field names
                        const newName = name.replace(/_\d+/, `_${index}`).replace(/_\d+_/, `_${index}_`);
                        input.setAttribute('name', newName);
                    }
                });
            });
        }

        // Function to clear all questions after successful save
        function clearAllQuestions() {
            const icrQuestionsUI = document.getElementById('icrQuestionsUI');
            if (icrQuestionsUI) {
                icrQuestionsUI.style.display = 'none';
                icrQuestionsUI.innerHTML = '';
            }
            
            // Reset file input
            const icrPdfFile = document.getElementById('icrPdfFile');
            if (icrPdfFile) {
                icrPdfFile.value = '';
            }
            
            // Hide submit button and show upload area
            const icrSubmitBtn = document.getElementById('icrSubmitBtn');
            const uploadArea = document.querySelector('.upload-section');
            const selectedFile = document.querySelector('.selected-file');
            
            if (icrSubmitBtn) {
                icrSubmitBtn.style.display = 'none';
            }
            if (uploadArea) {
                uploadArea.style.display = 'block';
            }
            if (selectedFile) {
                selectedFile.classList.remove('show');
            }
        }
    </script>

    <!-- Math Helper Modal -->
    <div class="modal fade" id="mathHelperModal" tabindex="-1" aria-labelledby="mathHelperModalLabel" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 700px; z-index: 1061;">
            <div class="modal-content" style="z-index: 1062; position: relative; background: white;">
                <div class="modal-header" style="background: #03324a; color: white; padding: 1rem 1.5rem;">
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
                    <button type="button" class="btn btn-primary" id="insertMathBtn" style="background: #03324a; border: none;">
                        <i class="bi bi-check-circle me-1"></i>Insert Formula
                    </button>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
