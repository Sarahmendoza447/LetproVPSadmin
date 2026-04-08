<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
    
    // Import database connection - updated path
    require_once '../../../db_connect.php';
    
    // Check for courseid or usercourseid in URL parameters
    $urlUserCourseId = isset($_GET['usercourseid']) ? (int)$_GET['usercourseid'] : null;
    $urlCourseId = isset($_GET['courseid']) ? (int)$_GET['courseid'] : null;
    
    // Get the admin ID
    $adminId = $_SESSION['admin_id'];
    
    // Get admin profile information
    $adminInfo = null;
    if ($conn) {
        $query = "SELECT fname, lname, mi FROM admin WHERE accountid = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $_SESSION['admin_accountid']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $adminInfo = $result->fetch_assoc();
        }
        $stmt->close();
    }
    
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
    <link rel="stylesheet" href="Admin_addquestion.css">
    <link rel="stylesheet" href="../../../assets/css/admin_materials.css?v=2.1">
    <script src="https://unpkg.com/mathlive"></script>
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
                <a class="nav-link" href="../../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link active" href="../../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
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
            <a class="logout mt-auto" href="../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card">
                <a href="../../Admin_QuestionBank.php" class="back-arrow">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="materials-title">Add New Question</div>
            </div>
        </div>
        
            <!-- Modified Question Form Section - removed nested scrollable containers -->
            <div class="container pb-5">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="card shadow-sm">
                            <div class="card-body p-4">
                                <!-- Update form to handle file uploads -->
                                <form id="questionForm" action="../save_question.php" method="POST" enctype="multipart/form-data">
                                    <div class="mb-3">
                                        <label for="userCourseDropdown" class="form-label">Select Course</label>
                                        <select class="form-select" id="userCourseDropdown" name="usercourseid" required>
                                            <option value="">Loading...</option>
                                        </select>
                                    </div>
                                    <input type="hidden" name="action" value="add">
                                    
                                    
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Question</label>
                                        
                                        <div class="mb-3 position-relative">
                                            <textarea class="form-control mb-2" id="questionText" name="question" rows="3" placeholder="Enter your question here... " style="padding-right: 45px;"></textarea>
                                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        
                                        <!-- Question Image Upload -->
                                        <div class="mt-2">
                                            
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
                                        
                                        
                                        <!-- Option A with image -->
                                        <div class="mb-3 border-bottom pb-3">
                                            <label class="form-label">A</label>
                                            <div class="position-relative mb-2">
                                                <input type="text" class="form-control" id="optionA" name="optionA" placeholder="Enter first choice" style="padding-right: 45px;">
                                                <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula">
                                                    <i class="bi bi-calculator"></i>
                                                </button>
                                            </div>
                                            <div class="mt-1">
                                                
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
                                            <label class="form-label">B</label>
                                            <div class="position-relative mb-2">
                                                <input type="text" class="form-control" id="optionB" name="optionB" placeholder="Enter second choice" style="padding-right: 45px;">
                                                <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula">
                                                    <i class="bi bi-calculator"></i>
                                                </button>
                                            </div>
                                            <div class="mt-1">
                                                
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
                                            <label class="form-label">C</label>
                                            <div class="position-relative mb-2">
                                                <input type="text" class="form-control" id="optionC" name="optionC" placeholder="Enter third choice" style="padding-right: 45px;">
                                                <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula">
                                                    <i class="bi bi-calculator"></i>
                                                </button>
                                            </div>
                                            <div class="mt-1">
                                                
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
                                            <label class="form-label">D</label>
                                            <div class="position-relative mb-2">
                                                <input type="text" class="form-control" id="optionD" name="optionD" placeholder="Enter fourth choice" style="padding-right: 45px;">
                                                <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula">
                                                    <i class="bi bi-calculator"></i>
                                                </button>
                                            </div>
                                            <div class="mt-1">
                                                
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
                                    <div class="row mb-3">
                                        <div class="col-md-8">
                                            <label for="topicSelect" class="form-label">Topic</label>
                                            <select class="form-select" id="topicSelect" name="topicId">
                                                <option value="">Select a topic</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="questionPoints" class="form-label">Points</label>
                                            <input type="number" class="form-control" id="questionPoints" name="points" min="0.5" max="100" step="0.5" value="1" placeholder="Enter Points" required>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="explanationText" class="form-label">Explanation</label>
                                        <textarea class="form-control" id="explanationText" name="explanation" rows="4" placeholder="Provide an explanation for the correct answer..."></textarea>
                                        
                                    </div>
                                    
                                    <div class="d-flex justify-content-end">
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
            
            <!-- Math Helper Modal -->
            <div class="modal fade" id="mathHelperModal" tabindex="-1" aria-labelledby="mathHelperModalLabel" aria-hidden="true" data-bs-backdrop="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="mathHelperModalLabel">Insert Math Formula</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted">Type your mathematical formula using LaTeX notation or use the virtual keyboard.</p>
                            <div id="mathFieldContainer"></div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" id="insertMathBtn">Insert Formula</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <style>
                /* Fix modal backdrop blocking virtual keyboard */
                .modal-backdrop {
                    z-index: 1040 !important;
                }
                
                #mathHelperModal {
                    z-index: 1050 !important;
                }
                
                /* Ensure virtual keyboard appears above everything */
                .ML__keyboard {
                    z-index: 2000 !important;
                }
            </style>
            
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
                
                /* Math helper button styles */
                .math-helper-btn {
                    position: absolute;
                    right: 5px;
                    top: 50%;
                    transform: translateY(-50%);
                    z-index: 10;
                    padding: 4px 8px;
                    font-size: 0.875rem;
                    pointer-events: auto;
                }
                
                /* Ensure input-group wrapper doesn't hide the button */
                .position-relative {
                    position: relative !important;
                }
                
                /* Adjust input-group to accommodate button */
                .input-group .form-control {
                    position: relative;
                }
                
                /* Contenteditable input styles */
                .math-editable-input {
                    min-height: 38px;
                    padding: 0.375rem 0.75rem;
                    border: 1px solid #dee2e6;
                    border-radius: 0.375rem;
                    background: white;
                    padding-right: 45px;
                }
                
                .math-editable-input:focus {
                    outline: none;
                    border-color: #03324a;
                    box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.15);
                }
                
                .math-editable-input math-field {
                    display: inline-block;
                    margin: 0 2px;
                    font-size: 1em;
                }
            </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../../assets/js/theme.js"></script>
    <script>
        // MathLive Helper Module
        (function() {
            'use strict';

            let mathHelperModal = null;
            let currentInput = null;
            let mathField = null;

            function waitForMathLive() {
                return new Promise((resolve) => {
                    const checkInterval = setInterval(() => {
                        if (typeof window.MathfieldElement !== 'undefined') {
                            clearInterval(checkInterval);
                            resolve();
                        }
                    }, 100);
                });
            }

            function initMathHelper() {
                mathHelperModal = new bootstrap.Modal(document.getElementById('mathHelperModal'));
                setupModalMathField();
                setupEventListeners();
            }

            function setupModalMathField() {
                const container = document.getElementById('mathFieldContainer');
                if (!container) return;
                
                mathField = document.createElement('math-field');
                mathField.style.width = '100%';
                mathField.style.fontSize = '1.5em';
                mathField.style.padding = '15px';
                mathField.style.border = '2px solid #ced4da';
                mathField.style.borderRadius = '6px';
                mathField.style.minHeight = '80px';
                
                mathField.setAttribute('virtual-keyboard-mode', 'onfocus');
                mathField.setOptions({
                    smartFence: true,
                    smartSuperscript: true,
                    removeExtraneousParentheses: true
                });
                
                container.appendChild(mathField);
            }

            function setupEventListeners() {
                document.addEventListener('click', function(e) {
                    if (e.target.closest('.math-helper-btn')) {
                        e.preventDefault();
                        const btn = e.target.closest('.math-helper-btn');
                        const wrapper = btn.closest('.position-relative, .mb-3, .mb-2');
                        let inputElement = wrapper.querySelector('input[type="text"], textarea, [contenteditable="true"]');
                        
                        if (inputElement) {
                            openMathHelper(inputElement);
                        }
                    }
                });

                const insertBtn = document.getElementById('insertMathBtn');
                if (insertBtn) {
                    insertBtn.addEventListener('click', insertFormula);
                }

                document.getElementById('mathHelperModal')?.addEventListener('hidden.bs.modal', function() {
                    if (mathField) mathField.value = '';
                    currentInput = null;
                });
            }

            function openMathHelper(inputElement) {
                if (inputElement.getAttribute('contenteditable') !== 'true') {
                    const hadText = inputElement.value && inputElement.value.trim().length > 0;
                    inputElement = convertToContentEditable(inputElement);
                    
                    if (hadText) {
                        inputElement.focus();
                        const range = document.createRange();
                        range.selectNodeContents(inputElement);
                        range.collapse(false);
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(range);
                    }
                }
                
                currentInput = inputElement;
                
                currentInput.focus();
                const selection = window.getSelection();
                if (selection.rangeCount > 0) {
                    window.savedRange = selection.getRangeAt(0).cloneRange();
                }
                
                mathField.value = '';
                mathHelperModal.show();
                
                setTimeout(() => mathField.focus(), 300);
            }

            function insertFormula() {
                if (!currentInput || !mathField) return;

                const latex = mathField.value.trim();
                if (!latex) {
                    alert('Please enter a formula');
                    return;
                }

                let formattedLatex = latex.includes('\\begin{') && latex.includes('\\end{') ? 
                    latex : '$' + latex + '$';

                const mf = document.createElement('math-field');
                mf.setAttribute('read-only', '');
                mf.style.display = 'inline-block';
                mf.style.margin = '0 2px';
                mf.style.fontSize = '1em';
                mf.setAttribute('data-latex', formattedLatex);
                
                mathHelperModal.hide();
                
                setTimeout(() => {
                    currentInput.focus();
                    
                    const selection = window.getSelection();
                    let range;
                    
                    if (window.savedRange && currentInput.contains(window.savedRange.commonAncestorContainer)) {
                        range = window.savedRange;
                        selection.removeAllRanges();
                        selection.addRange(range);
                    } else if (selection.rangeCount > 0 && currentInput.contains(selection.anchorNode)) {
                        range = selection.getRangeAt(0);
                    } else {
                        range = document.createRange();
                        range.selectNodeContents(currentInput);
                        range.collapse(false);
                    }
                    
                    range.deleteContents();
                    range.insertNode(mf);
                    mf.value = latex;
                    
                    const space = document.createTextNode('\u00A0');
                    range.setStartAfter(mf);
                    range.insertNode(space);
                    
                    range.setStartAfter(space);
                    range.collapse(true);
                    selection.removeAllRanges();
                    selection.addRange(range);
                    
                    if (selection.rangeCount > 0) {
                        window.savedRange = selection.getRangeAt(0).cloneRange();
                    }
                    
                    currentInput.focus();
                }, 200);
            }

            function convertToContentEditable(element) {
                const div = document.createElement('div');
                div.contentEditable = 'true';
                div.className = element.className + ' math-editable-input';
                div.style.cssText = 'min-height: 38px; padding: 0.375rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; background: white; padding-right: 45px;';
                div.setAttribute('data-input-name', element.name || element.id);
                
                if (element.value) {
                    div.textContent = element.value;
                }
                
                element.parentNode.replaceChild(div, element);
                
                return div;
            }

            window.addEventListener('DOMContentLoaded', function() {
                waitForMathLive().then(() => {
                    initMathHelper();
                });
            });
        })();
        
        // --- UserCourse Dropdown Logic ---
        document.addEventListener('DOMContentLoaded', async function() {
            const userCourseDropdown = document.getElementById('userCourseDropdown');
            // Admin sees all courses (no facultyid needed)
            try {
                const resp = await fetch(`../get_usercourses.php`);
                if (!resp.ok) throw new Error('Failed to fetch usercourses');
                const data = await resp.json();
                if (Array.isArray(data.usercourses) && data.usercourses.length > 0) {
                    userCourseDropdown.innerHTML = '<option value="">Program - Specialization - Course</option>';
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
            
            // Helper function to get value from input or contenteditable
            function getElementValue(elementId) {
                // Try multiple ways to find the element
                let element = document.getElementById(elementId);
                
                // If not found by ID, try by data-input-name with the ID
                if (!element) {
                    element = document.querySelector(`[data-input-name="${elementId}"]`);
                }
                
                // For questionText, also try finding by name="question"
                if (!element && elementId === 'questionText') {
                    element = document.querySelector(`[name="question"]`) || document.querySelector(`[data-input-name="question"]`);
                }
                
                // For options, try alternate naming patterns
                if (!element && elementId.startsWith('option')) {
                    const optionName = elementId; // e.g., 'optionA'
                    element = document.querySelector(`[name="${optionName}"]`) || document.querySelector(`[data-input-name="${optionName}"]`);
                }
                
                if (!element) {
                    console.log('Element not found:', elementId);
                    return '';
                }
                
                if (element.getAttribute('contenteditable') === 'true') {
                    // For contenteditable, extract text including LaTeX from math-field elements
                    let text = '';
                    element.childNodes.forEach(node => {
                        if (node.nodeType === Node.TEXT_NODE) {
                            text += node.textContent;
                        } else if (node.nodeName === 'MATH-FIELD') {
                            const latex = node.getAttribute('data-latex') || node.value || '';
                            text += latex;
                        } else if (node.nodeType === Node.ELEMENT_NODE) {
                            // Get text from other elements too
                            text += node.textContent;
                        }
                    });
                    const result = text.trim();
                    console.log('Contenteditable value for', elementId, ':', result);
                    return result;
                } else {
                    const result = element.value ? element.value.trim() : '';
                    console.log('Input value for', elementId, ':', result);
                    return result;
                }
            }
            
            // Validate form
            let isValid = true;
            const question = getElementValue('questionText');
            const questionImage = document.getElementById('questionImage').files[0];
            const optionA = getElementValue('optionA');
            const optionAImage = document.getElementById('optionAImage').files[0];
            const optionB = getElementValue('optionB');
            const optionBImage = document.getElementById('optionBImage').files[0];
            const optionC = getElementValue('optionC');
            const optionCImage = document.getElementById('optionCImage').files[0];
            const optionD = getElementValue('optionD');
            const optionDImage = document.getElementById('optionDImage').files[0];
            const correctAnswer = document.querySelector('input[name="correctAnswer"]:checked');
            
            // Helper to add/remove invalid class from either input or contenteditable
            function toggleInvalidClass(elementId, shouldAdd) {
                // Try multiple ways to find the element
                let element = document.getElementById(elementId);
                
                if (!element) {
                    element = document.querySelector(`[data-input-name="${elementId}"]`);
                }
                
                if (!element && elementId === 'questionText') {
                    element = document.querySelector(`[name="question"]`) || document.querySelector(`[data-input-name="question"]`);
                }
                
                if (!element && elementId.startsWith('option')) {
                    element = document.querySelector(`[name="${elementId}"]`) || document.querySelector(`[data-input-name="${elementId}"]`);
                }
                
                if (element) {
                    if (shouldAdd) {
                        element.classList.add('is-invalid');
                    } else {
                        element.classList.remove('is-invalid');
                    }
                }
            }
            
            // Check if question has either text or image
            if (!question && !questionImage) {
                isValid = false;
                toggleInvalidClass('questionText', true);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Question must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                toggleInvalidClass('questionText', false);
            }
            
            // Check if each option has either text or image
            if (!optionA && !optionAImage) {
                isValid = false;
                toggleInvalidClass('optionA', true);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option A must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                toggleInvalidClass('optionA', false);
            }
            
            if (!optionB && !optionBImage) {
                isValid = false;
                toggleInvalidClass('optionB', true);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option B must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                toggleInvalidClass('optionB', false);
            }
            
            if (!optionC && !optionCImage) {
                isValid = false;
                toggleInvalidClass('optionC', true);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option C must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                toggleInvalidClass('optionC', false);
            }
            
            if (!optionD && !optionDImage) {
                isValid = false;
                toggleInvalidClass('optionD', true);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Option D must have either text or image',
                    confirmButtonColor: '#03324a'
                });
            } else {
                toggleInvalidClass('optionD', false);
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
                // Helper function to extract value from input or contenteditable
                function getFieldValue(element) {
                    if (!element) return '';
                    
                    if (element.getAttribute('contenteditable') === 'true') {
                        let text = '';
                        element.childNodes.forEach(node => {
                            if (node.nodeType === Node.TEXT_NODE) {
                                text += node.textContent;
                            } else if (node.nodeName === 'MATH-FIELD') {
                                const latex = node.getAttribute('data-latex') || node.value || '';
                                text += latex;
                            }
                        });
                        return text;
                    } else {
                        return element.value || '';
                    }
                }
                
                // Submit the form
                const formData = new FormData(this);
                
                // Ensure usercourseid is included
                const userCourseId = document.getElementById('userCourseDropdown').value;
                if (userCourseId) {
                    formData.set('usercourseid', userCourseId);
                }
                
                // Update form data with values from contenteditable divs if converted
                const questionTextEl = document.querySelector('[data-input-name="question"]') || document.getElementById('questionText');
                const optionAEl = document.querySelector('[data-input-name="optionA"]') || document.getElementById('optionA');
                const optionBEl = document.querySelector('[data-input-name="optionB"]') || document.getElementById('optionB');
                const optionCEl = document.querySelector('[data-input-name="optionC"]') || document.getElementById('optionC');
                const optionDEl = document.querySelector('[data-input-name="optionD"]') || document.getElementById('optionD');
                
                formData.set('question', getFieldValue(questionTextEl));
                formData.set('optionA', getFieldValue(optionAEl));
                formData.set('optionB', getFieldValue(optionBEl));
                formData.set('optionC', getFieldValue(optionCEl));
                formData.set('optionD', getFieldValue(optionDEl));
                
                // Add a hidden field to indicate the form submission type
                formData.append('submission_type', 'complex_form');
                
                // Log formData for debugging
                console.log('FormData being sent:');
                for (let pair of formData.entries()) {
                    console.log(pair[0] + ': ' + pair[1]);
                }
                
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';
                submitBtn.disabled = true;
                
                fetch('../save_question.php', {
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
        
        // Fetch topics based on usercourseid - same as import functionality
        async function fetchTopics(usercourseid) {
            console.log('Fetching topics for usercourseid:', usercourseid);
            
            if (!usercourseid) {
                console.error('No usercourseid provided to fetchTopics');
                return [];
            }
            
            try {
                const url = `../get_topics_by_course.php?usercourseid=${usercourseid}`;
                console.log('Fetching from URL:', url);
                
                const resp = await fetch(url);
                console.log('Response status:', resp.status, resp.statusText);
                
                if (!resp.ok) {
                    console.error('Response not ok:', resp.status, resp.statusText);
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
        
        // Populate topic dropdown with fetched topics
        function populateTopicDropdown(topics) {
            const topicSelect = document.getElementById('topicSelect');
            topicSelect.innerHTML = '<option value="">Select a topic</option>';
            
            topics.forEach(topic => {
                const option = document.createElement('option');
                option.value = topic.topicid;
                option.textContent = topic.topic_name;
                topicSelect.appendChild(option);
            });
        }
        
        // Attach change event to file inputs for image preview
        document.addEventListener('DOMContentLoaded', function() {
            // Check if there's a usercourseid from URL parameters
            const urlUserCourseId = <?php echo $urlUserCourseId ? $urlUserCourseId : 'null'; ?>;
            const urlCourseId = <?php echo $urlCourseId ? $urlCourseId : 'null'; ?>;
            
            console.log('URL parameters - usercourseid:', urlUserCourseId, 'courseid:', urlCourseId);
            
            // Function to auto-populate course and topics based on URL parameters
            async function autoPopulateFromURL() {
                const userCourseDropdown = document.getElementById('userCourseDropdown');
                
                if (urlUserCourseId) {
                    // Direct usercourseid provided - select it and load topics
                    console.log('Auto-selecting usercourseid:', urlUserCourseId);
                    
                    // Set the dropdown value
                    userCourseDropdown.value = urlUserCourseId;
                    
                    // Disable the dropdown since course was pre-selected from modal
                    userCourseDropdown.disabled = true;
                    userCourseDropdown.style.backgroundColor = '#f8f9fa'; // Light gray to indicate disabled
                    
                    // Load topics immediately
                    await loadTopicsForCourse(urlUserCourseId);
                    
                } else if (urlCourseId) {
                    // Only courseid provided - find matching usercourseid
                    console.log('Finding usercourseid for courseid:', urlCourseId);
                    
                    // Wait for courses to be loaded first
                    await new Promise(resolve => setTimeout(resolve, 500));
                    
                    // Find the option with matching courseid
                    const options = userCourseDropdown.options;
                    for (let i = 0; i < options.length; i++) {
                        const option = options[i];
                        if (option.textContent && option.value) {
                            // Check if this usercourseid corresponds to the target courseid
                            // We'll need to compare based on the course name or make a separate check
                            // For now, let's try to match by checking the backend
                            console.log('Checking option:', option.value, option.textContent);
                        }
                    }
                    
                    // Also disable for courseid parameter
                    if (userCourseDropdown.value) {
                        userCourseDropdown.disabled = true;
                        userCourseDropdown.style.backgroundColor = '#f8f9fa';
                    }
                }
            }
            
            // Helper function to load topics for a specific course
            async function loadTopicsForCourse(usercourseid) {
                console.log('Loading topics for usercourseid:', usercourseid);
                
                const topicSelect = document.getElementById('topicSelect');
                
                if (usercourseid) {
                    // Show loading state
                    topicSelect.innerHTML = '<option value="">Loading topics...</option>';
                    topicSelect.disabled = true;
                    
                    // Fetch topics for the selected course
                    const topics = await fetchTopics(usercourseid);
                    
                    // Re-enable and populate dropdown
                    topicSelect.disabled = false;
                    populateTopicDropdown(topics);
                    
                    if (topics.length === 0) {
                        topicSelect.innerHTML = '<option value="">Select a topic</option>';
                    }
                } else {
                    topicSelect.innerHTML = '<option value="">Select a topic</option>';
                }
            }
            
            // Auto-populate if URL parameters are present
            if (urlUserCourseId || urlCourseId) {
                setTimeout(autoPopulateFromURL, 1000); // Wait for page to fully load
            }
            
            // Course selection change listener - fetch topics when course is selected
            const userCourseDropdown = document.getElementById('userCourseDropdown');
            if (userCourseDropdown) {
                userCourseDropdown.addEventListener('change', async function() {
                    const selectedUserCourseId = this.value;
                    console.log('Course selected, usercourseid:', selectedUserCourseId);
                    
                    await loadTopicsForCourse(selectedUserCourseId);
                });
            }
            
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

