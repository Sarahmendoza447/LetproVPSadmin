<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
    
    // Import database connection - updated path
    require_once '../../../db_connect.php';
    
    // Get the admin ID
    $adminId = $_SESSION['admin_id'];
    
    // Get all user courses (admin can see everything)
    $userCourses = [];
    
    if ($conn) {
        // Fetch all courses - admin has access to all
        $query = "SELECT uc.usercourseid, c.courseid, c.course_name, s.specializationid, 
                 s.specialization_name, p.programid, p.program_name
                 FROM user_course uc
                 JOIN course c ON uc.courseid = c.courseid
                 LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                 LEFT JOIN program p ON s.programid = p.programid";
                 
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
    <title></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        /* Sidebar Styles */
        .sidebar {
            background: transparent;
            color: #fff;
            min-height: 100vh;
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
            padding-top: 32px;
            padding-bottom: 24px;
        }

        .logo {
            margin-top: 32px;
            margin-bottom: 18px;
            text-align: center;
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
            padding: 0 32px;
            margin-bottom: 8px;
            margin-top: 0;
        }

        .profile-pic {
            min-width: 35px;          /* Add fixed minimum width */
            width: 35px;              /* Increase width */
            height: 35px;             /* Increase height to match width */
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            border: none;
        }

        .profile-pic i {
            font-size: 18px;          /* Adjust icon size */
            color: var(--primary-color, #03324a);
        }

        .profile-name {
            text-align: left;        /* Align text to left */
            width: 100%;            /* Full width */
            font-size: 1.08rem;
            color: #fff;
            font-weight: normal;     /* Changed from 600 to normal */
            letter-spacing: 0.2px;
            flex: 1 1 auto;
            margin: 0;
            padding: 0;
            display: block;
        }

        .nav-divider {
            width: 80%;             /* Reduced from 85% */
            height: 1px;
            background: #e5e5e5;
            margin: 5px auto;      /* Reduced from 18px */
            border-radius: 2px;
        }

        .nav {
            width: 100%;
            flex: 1 1 auto;
            margin-top: 18px;
        }

        .nav-link {
            color: #fff;
            font-size: 1.1rem;
            padding: 12px 32px;
            border-radius: 30px;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.2s, color 0.2s;
            width: 85%;
            margin-left: auto;
            margin-right: auto;
            text-decoration: none !important;
        }

        .nav-link.active, 
        .nav-link:hover {
            background: var(--secondary-color, #7c929f);
            color: #fff;
            /* Remove font-weight: 600; */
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
        }

        .logout:hover {
            color: var(--accent-color, #b36a2e);
        }

        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 20px 0 0 0; /* Removed horizontal padding */
            background: #fff;
            min-height: 100vh; /* Changed from fixed height to min-height */
            /* Removed overflow: auto to prevent double scrollbar */
        }

        
        
        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            background: #fff;
            width: 80%; /* Set your desired width here (e.g., 80%) */
            max-width: 1200px; /* Optional: Add maximum width for very large screens */
            margin-left: auto;
            margin-right: auto;
        }

        .materials-title-card {
            background: #fff;
            border: 5px solid #03324a;
            border-radius: 10px;
            padding: 15px 30px;
            width: 1000px; /* Fixed width */
            max-width: 100%; /* Ensure it doesn't exceed container width */
            margin: 0 auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            box-sizing: border-box; /* Include padding in width calculation */
        }

        .materials-title {
            font-size: 1.5rem;
            font-weight: 500;
            color: var(--primary-color);
            letter-spacing: 0.5px;
            text-align: center;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); /* Changed to 4 columns */
            gap: 20px;
            padding: 0 20px; /* Removed top/bottom padding */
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

        /* Course card styles */
        .course-container {
            padding: 20px;
        }
        
        .course-card {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-color: #c0c0c0;
        }
        
        .course-name {
            font-size: 1.5rem;
            color: #03324a;
            margin-bottom: 8px;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .specialization-name {
            font-size: 1.1rem;
            color: #555;
            margin-bottom: 12px;
            font-style: italic;
        }
        
        .program-name {
            display: inline-block;
            background: #f0f8ff;
            color: #03324a;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .no-courses {
            text-align: center;
            padding: 50px 0;
            color: #666;
            font-size: 1.2rem;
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
                    // Fetch admin name from database
                    if ($conn && isset($_SESSION['admin_id'])) {
                        $adminQuery = "SELECT CONCAT(firstname, ' ', lastname) as admin_name FROM admin WHERE adminid = ?";
                        $adminStmt = $conn->prepare($adminQuery);
                        $adminStmt->bind_param("i", $_SESSION['admin_id']);
                        $adminStmt->execute();
                        $adminResult = $adminStmt->get_result();
                        if ($adminRow = $adminResult->fetch_assoc()) {
                            echo htmlspecialchars($adminRow['admin_name']);
                        }
                        $adminStmt->close();
                    }
                    ?>
                </div>
            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link" href="../../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../../Accounts.php"><i class="bi bi-people"></i> Accounts</a>
                <a class="nav-link" href="../../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../../Admin_Exams.php"><i class="bi bi-file-text"></i> Exams</a>
                <a class="nav-link active" href="../../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../../StudentList.php"><i class="bi bi-list-check"></i> Student List</a>
                <a class="nav-link" href="../../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <a class="nav-link" href="../../Admin_FAQ.php"><i class="bi bi-gear"></i> Settings</a>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../process_login.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="container-fluid main-container">
            <div class="row">
                <div class="col-12">
                    <div class="materials-header">
                        <div class="materials-title-card">
                            <div class="materials-title">Add New Question</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Modified Question Form Section - removed nested scrollable containers -->
            <div class="container pb-5">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="card shadow-sm">
                            <div class="card-body p-4">
                                <!-- Update form to handle file uploads -->
                                <form id="questionForm" action="save_question.php" method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="userCourseDropdown" class="form-label">Program / Specialization / Course</label>
                                        <select class="form-select" id="userCourseDropdown" name="usercourseid" required>
                                            <option value="">Loading...</option>
                                        </select>
                                    </div>
                                    <input type="hidden" name="action" value="add">
                                    <div class="mb-3">
                                        <label for="tagsInput" class="form-label">Tags (comma-separated)</label>
                                        <input type="text" class="form-control" id="tagsInput" name="tags" >
                                        <small class="text-muted">Add tags to help categorize this question.</small>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label for="topicSelect" class="form-label">Topic</label>
                                            <select class="form-select" id="topicSelect" name="topicId">
                                                <option value="">Select a topic</option>
                                                <?php
                                                // Fetch topics from database
                                                if ($conn) {
                                                    $topicQuery = "SELECT * FROM topic ORDER BY topic_name ASC";
                                                    $topicResult = $conn->query($topicQuery);
                                                    
                                                    if ($topicResult) {
                                                        while ($topic = $topicResult->fetch_assoc()) {
                                                            echo '<option value="' . $topic['topicid'] . '">' . htmlspecialchars($topic['topic_name']) . '</option>';
                                                        }
                                                    }
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Question</label>
                                        <div class="mb-2">
                                            <small class="text-muted">You can provide text, image, or both for the question.</small>
                                        </div>
                                        <div class="mb-3">
                                            <label for="questionText" class="form-label">Question Text (Optional if image is provided)</label>
                                            <textarea class="form-control mb-2" id="questionText" name="question" rows="3"></textarea>
                                        </div>
                                        
                                        <!-- Question Image Upload -->
                                        <div class="mt-2">
                                            <label for="questionImage" class="form-label">Question Image (Optional if text is provided)</label>
                                            <input type="file" class="form-control" id="questionImage" name="questionImage" accept="image/*">
                                            <div class="mt-2" id="questionImagePreview" style="display: none;">
                                                <img src="" alt="Question image preview" class="img-thumbnail" style="max-height: 200px;">
                                                <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="clearImagePreview('questionImage')">
                                                    <i class="bi bi-x"></i> Remove Image
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Options</label>
                                        <div class="mb-2">
                                            <small class="text-muted">Each option can have text, image, or both.</small>
                                        </div>
                                        
                                        <!-- Option A with image -->
                                        <div class="mb-3 border-bottom pb-3">
                                            <label class="form-label fw-bold">Option A</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light">A</span>
                                                <input type="text" class="form-control" id="optionA" name="optionA" placeholder="Option A text (optional if image is provided)">
                                            </div>
                                            <div class="mt-1">
                                                <label for="optionAImage" class="form-label">Option A Image (optional if text is provided)</label>
                                                <input type="file" class="form-control form-control-sm" id="optionAImage" name="optionAImage" accept="image/*">
                                                <div class="mt-1" id="optionAImagePreview" style="display: none;">
                                                    <img src="" alt="Option A preview" class="img-thumbnail" style="max-height: 100px;">
                                                    <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="clearImagePreview('optionAImage')">
                                                        <i class="bi bi-x"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Option B with image -->
                                        <div class="mb-3 border-bottom pb-3">
                                            <label class="form-label fw-bold">Option B</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light">B</span>
                                                <input type="text" class="form-control" id="optionB" name="optionB" placeholder="Option B text (optional if image is provided)">
                                            </div>
                                            <div class="mt-1">
                                                <label for="optionBImage" class="form-label">Option B Image (optional if text is provided)</label>
                                                <input type="file" class="form-control form-control-sm" id="optionBImage" name="optionBImage" accept="image/*">
                                                <div class="mt-1" id="optionBImagePreview" style="display: none;">
                                                    <img src="" alt="Option B preview" class="img-thumbnail" style="max-height: 100px;">
                                                    <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="clearImagePreview('optionBImage')">
                                                        <i class="bi bi-x"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Option C with image -->
                                        <div class="mb-3 border-bottom pb-3">
                                            <label class="form-label fw-bold">Option C</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light">C</span>
                                                <input type="text" class="form-control" id="optionC" name="optionC" placeholder="Option C text (optional if image is provided)">
                                            </div>
                                            <div class="mt-1">
                                                <label for="optionCImage" class="form-label">Option C Image (optional if text is provided)</label>
                                                <input type="file" class="form-control form-control-sm" id="optionCImage" name="optionCImage" accept="image/*">
                                                <div class="mt-1" id="optionCImagePreview" style="display: none;">
                                                    <img src="" alt="Option C preview" class="img-thumbnail" style="max-height: 100px;">
                                                    <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="clearImagePreview('optionCImage')">
                                                        <i class="bi bi-x"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Option D with image -->
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Option D</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-light">D</span>
                                                <input type="text" class="form-control" id="optionD" name="optionD" placeholder="Option D text (optional if image is provided)">
                                            </div>
                                            <div class="mt-1">
                                                <label for="optionDImage" class="form-label">Option D Image (optional if text is provided)</label>
                                                <input type="file" class="form-control form-control-sm" id="optionDImage" name="optionDImage" accept="image/*">
                                                <div class="mt-1" id="optionDImagePreview" style="display: none;">
                                                    <img src="" alt="Option D preview" class="img-thumbnail" style="max-height: 100px;">
                                                    <button type="button" class="btn btn-sm btn-outline-danger mt-1" onclick="clearImagePreview('optionDImage')">
                                                        <i class="bi bi-x"></i> Remove
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Correct Answer</label>
                                        <div class="d-flex gap-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="correctAnswer" id="correctA" value="a" required>
                                                <label class="form-check-label" for="correctA">A</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="correctAnswer" id="correctB" value="b">
                                                <label class="form-check-label" for="correctB">B</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="correctAnswer" id="correctC" value="c">
                                                <label class="form-check-label" for="correctC">C</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="correctAnswer" id="correctD" value="d">
                                                <label class="form-check-label" for="correctD">D</label>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between">
                                        <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='../../Admin_QuestionBank.php'">
                                            <i class="bi bi-arrow-left me-1"></i> Back to Question Bank
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save me-1"></i> Save Question
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Add some additional CSS for the form -->
            <style>
                /* Additional styles */
                html, body {
                    height: 100%;
                    overflow-x: hidden;
                }
                
                body {
                    overflow-y: auto; /* Allow vertical scrolling at the body level only */
                }
                
                .card {
                    border-radius: 10px;
                    border: none;
                    box-shadow: 0 2px 20px rgba(0,0,0,0.08);
                    margin-bottom: 30px;
                }
                
                .form-label {
                    font-weight: 500;
                    color: #333;
                    margin-bottom: 8px;
                }
                
                .form-control, .form-select {
                    padding: 10px;
                    border-radius: 6px;
                    border: 1px solid #ddd;
                }
                
                .form-control:focus, .form-select:focus {
                    border-color: #03324a;
                    box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.15);
                }
                
                .input-group-text {
                    font-weight: 500;
                    color: #03324a;
                    background-color: #f8f9fa;
                    border: 1px solid #ddd;
                    border-right: none;
                }
                
                .btn-primary {
                    background-color: #03324a;
                    border-color: #03324a;
                    padding: 10px 24px;
                    font-weight: 500;
                }
                
                .btn-primary:hover, .btn-primary:focus {
                    background-color: #02273b;
                    border-color: #02273b;
                }
                
                .btn-outline-secondary:hover {
                    background-color: #f0f0f0;
                    color: #333;
                }
            </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../../assets/js/theme.js"></script>
    <script>
        // --- UserCourse Dropdown Logic ---
        document.addEventListener('DOMContentLoaded', async function() {
            const userCourseDropdown = document.getElementById('userCourseDropdown');
            // Admin sees all courses (no facultyid needed)
            try {
                const resp = await fetch(`../get_usercourses.php`);
                if (!resp.ok) throw new Error('Failed to fetch usercourses');
                const data = await resp.json();
                if (Array.isArray(data.usercourses) && data.usercourses.length > 0) {
                    userCourseDropdown.innerHTML = '<option value="">Select Program / Specialization / Course</option>';
                    data.usercourses.forEach(uc => {
                        const label = `${uc.program_name} - ${uc.course_name} - ${uc.specialization_name}`;
                        userCourseDropdown.innerHTML += `<option value="${uc.usercourseid}">${label}</option>`;
                    });
                } else {
                    userCourseDropdown.innerHTML = '<option value="">No courses found</option>';
                }
            } catch {
                userCourseDropdown.innerHTML = '<option value="">Error loading courses</option>';
            }
        });
    </script>
    <!-- Add SweetAlert2 for better alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Form submission handler with validation
        document.getElementById('questionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validate form
            let isValid = true;
            const question = document.getElementById('questionText').value.trim();
            const questionImage = document.getElementById('questionImage').files[0];
            const optionA = document.getElementById('optionA').value.trim();
            const optionAImage = document.getElementById('optionAImage').files[0];
            const optionB = document.getElementById('optionB').value.trim();
            const optionBImage = document.getElementById('optionBImage').files[0];
            const optionC = document.getElementById('optionC').value.trim();
            const optionCImage = document.getElementById('optionCImage').files[0];
            const optionD = document.getElementById('optionD').value.trim();
            const optionDImage = document.getElementById('optionDImage').files[0];
            const correctAnswer = document.querySelector('input[name="correctAnswer"]:checked');
            
            // Check if question has either text or image
            if (!question && !questionImage) {
                isValid = false;
                document.getElementById('questionText').classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Question must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                document.getElementById('questionText').classList.remove('is-invalid');
            }
            
            // Check if each option has either text or image
            if (!optionA && !optionAImage) {
                isValid = false;
                document.getElementById('optionA').classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option A must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                document.getElementById('optionA').classList.remove('is-invalid');
            }
            
            if (!optionB && !optionBImage) {
                isValid = false;
                document.getElementById('optionB').classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option B must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                document.getElementById('optionB').classList.remove('is-invalid');
            }
            
            if (!optionC && !optionCImage) {
                isValid = false;
                document.getElementById('optionC').classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option C must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                document.getElementById('optionC').classList.remove('is-invalid');
            }
            
            if (!optionD && !optionDImage) {
                isValid = false;
                document.getElementById('optionD').classList.add('is-invalid');
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option D must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                document.getElementById('optionD').classList.remove('is-invalid');
            }
            
            if (!correctAnswer) {
                isValid = false;
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Please select the correct answer',
                    confirmButtonColor: '#03324a'
                });
            }
            
            if (isValid) {
                // Submit the form
                const formData = new FormData(this);
                
                // Add a hidden field to indicate the form submission type
                formData.append('submission_type', 'complex_form');
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                submitBtn.disabled = true;
                
                fetch('save_question.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    // First check if the response content type is JSON
                    const contentType = response.headers.get('content-type');
                    if (contentType && contentType.includes('application/json')) {
                        return response.json();
                    } else {
                        // If not JSON, throw an error with the text content
                        return response.text().then(text => {
                            throw new Error(`Server returned non-JSON response: ${text.substring(0, 100)}...`);
                        });
                    }
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Question added successfully',
                            confirmButtonColor: '#03324a'
                        }).then(() => {
                            // Redirect back to question bank
                            window.location.href = '../../Admin_QuestionBank.php';
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'An error occurred',
                            confirmButtonColor: '#03324a'
                        });
                        
                        // Reset button
                        submitBtn.innerHTML = originalBtnText;
                        submitBtn.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred. Please check the server logs.',
                        confirmButtonColor: '#03324a'
                    });
                    
                    // Reset button
                    submitBtn.innerHTML = originalBtnText;
                    submitBtn.disabled = false;
                });
            }
        });
        
        // Image preview and clear functions
        function previewImage(inputId, previewId) {
            const file = document.getElementById(inputId).files[0];
            const reader = new FileReader();
            
            reader.onload = function(e) {
                const imgElement = document.createElement('img');
                imgElement.src = e.target.result;
                imgElement.classList.add('img-thumbnail');
                imgElement.style.maxHeight = '200px';
                
                const previewContainer = document.getElementById(previewId);
                previewContainer.innerHTML = ''; // Clear previous images
                previewContainer.appendChild(imgElement);
                previewContainer.style.display = 'block';
            }
            
            if (file) {
                reader.readAsDataURL(file);
            } else {
                document.getElementById(previewId).style.display = 'none';
            }
        }
        
        function clearImagePreview(inputId) {
            document.getElementById(inputId).value = '';
            document.getElementById(inputId + 'Preview').style.display = 'none';
        }
        
        // Attach change event to file inputs for image preview
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('questionImage').addEventListener('change', function() {
                previewImage('questionImage', 'questionImagePreview');
            });
            
            document.getElementById('optionAImage').addEventListener('change', function() {
                previewImage('optionAImage', 'optionAImagePreview');
            });
            
            document.getElementById('optionBImage').addEventListener('change', function() {
                previewImage('optionBImage', 'optionBImagePreview');
            });
            
            document.getElementById('optionCImage').addEventListener('change', function() {
                previewImage('optionCImage', 'optionCImagePreview');
            });
            
            document.getElementById('optionDImage').addEventListener('change', function() {
                previewImage('optionDImage', 'optionDImagePreview');
            });
        });
    </script>
</body>
</html>

