<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../process_login.php');
        exit();
    }
    
    require_once '../../../db_connect.php';
    $adminId = $_SESSION['admin_id'];
    $courseId = isset($_GET['courseid']) ? intval($_GET['courseid']) : null;
    $specializationId = isset($_GET['specializationid']) ? intval($_GET['specializationid']) : null;

    // Fetch course name
    $courseName = '';
    if ($courseId && $conn) {
        $stmtCourse = $conn->prepare("SELECT course_name FROM course WHERE courseid = ?");
        $stmtCourse->bind_param("i", $courseId);
        $stmtCourse->execute();
        $resultCourse = $stmtCourse->get_result();
        if ($rowCourse = $resultCourse->fetch_assoc()) {
            $courseName = $rowCourse['course_name'];
        }
        $stmtCourse->close();
    }
    // Fetch exams from exam table
    $exams = [];
    $mockExams = [];
    $practiceExams = [];
    $courseCounts = [];
    if ($conn) {
        // Query to get all exams (admin can see everything), filtered by usercourseid if set
        // Include faculty name if exam was uploaded by faculty
        $query = "SELECT e.*, 
                 (SELECT COUNT(*) FROM exam WHERE examid = e.examid) as file_count,
                 e.date_modified as last_updated,
                 COALESCE(CONCAT(f.fname, ' ', IFNULL(CONCAT(f.mi, '. '), ''), f.lname), 'Admin') as uploaded_by
                 FROM exam e 
                 LEFT JOIN faculty f ON e.facultyid = f.facultyid 
                 LEFT JOIN user_course uc ON e.usercourseid = uc.usercourseid ";
        if ($courseId) {
            $query .= "WHERE uc.courseid = ? ";
            if ($specializationId) {
                $query .= "AND uc.specializationid = ? ";
            }
        }
        $query .= "ORDER BY e.date_modified DESC";

        if ($courseId) {
            $stmt = $conn->prepare($query);
            if ($specializationId) {
                $stmt->bind_param("ii", $courseId, $specializationId);
            } else {
                $stmt->bind_param("i", $courseId);
            }
        } else {
            $stmt = $conn->prepare($query);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                // Use exam_name as the display title
                $row['exam_display_name'] = isset($row['exam_name']) ? $row['exam_name'] : (isset($row['examid']) ? ('Exam #' . $row['examid']) : 'Untitled Exam');
                $exams[] = $row;
                
                // Separate exams by type
                $examType = isset($row['exam_type']) ? strtolower($row['exam_type']) : 'practice';
                if ($examType === 'mock') {
                    $mockExams[] = $row;
                } else {
                    $practiceExams[] = $row;
                }
                
                // Count by course
                $courseKey = $row['usercourseid'] ?? 'unknown';
                if (!isset($courseCounts[$courseKey])) {
                    $courseCounts[$courseKey] = 0;
                }
                $courseCounts[$courseKey]++;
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
    <!-- Add SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- MathLive for LaTeX rendering -->
    <script src="https://unpkg.com/mathlive"></script>
    <link rel="stylesheet" href="Admin_Exams.css">
    <link rel="stylesheet" href="../../../assets/css/admin_materials.css?v=2.1">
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
            <a class="logout mt-auto" href="../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
                <div class="exams-header">
                    <div class="exams-title-card">
                        <a href="../../Admin_Exams.php" class="back-arrow">
                            <i class="bi bi-arrow-left"></i>
                        </a>
                        <div class="exams-title">
                            
                            <?php if ($courseName): ?>
                                <?php echo htmlspecialchars($courseName); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Search and Filter Controls -->
                <div class="search-results-section">
                    <div class="search-container">
                        <div class="search-bar">
                            <i class="bi bi-search"></i>
                            <input type="text" id="examSearch" placeholder="Search exams by title or description..." class="search-input">
                            <button type="button" class="clear-search" id="clearSearch" style="display: none;">
                                <i class="bi bi-x"></i>
                            </button>
                        </div>
                        <div class="status-filter">
                            <select id="statusFilter" class="status-select">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <i class="bi bi-chevron-down select-arrow"></i>
                        </div>
                        <button type="button" class="clear-filters-btn" id="clearFiltersBtn" title="Clear all filters">
                            <i class="bi bi-x-circle"></i>
                            Clear
                        </button>
                    </div>
                </div>
        
        <!-- Mock Exams Section -->
        <div class="exam-section" id="mockExamsSection">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-clipboard-check"></i> Mock Exams
                    <span class="exam-count">(<?php echo count($mockExams); ?>)</span>
                </h3>
            </div>
            <button class="carousel-nav prev" onclick="scrollCarousel('mockExamsGrid', -1)">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button class="carousel-nav next" onclick="scrollCarousel('mockExamsGrid', 1)">
                <i class="bi bi-chevron-right"></i>
            </button>
            <div class="exams-grid" id="mockExamsGrid">
                <?php if (count($mockExams) > 0): ?>
                    <?php foreach ($mockExams as $exam): ?>
                        <div class="exam-card" 
                             data-bs-toggle="modal" 
                             data-bs-target="#examModal" 
                             data-examid="<?php echo $exam['examid']; ?>"
                             data-exam-type="mock"
                             data-status="<?php echo htmlspecialchars($exam['status'] ?? 'draft'); ?>">
                            <div class="exam-dots">
                                <i class="bi bi-three-dots-vertical"></i>
                            </div>
                            <div class="exam-title"><?php echo htmlspecialchars($exam['exam_display_name']); ?></div>
                            <div class="exam-description">
                                <?php 
                                    echo "Created on " . date('M j, Y', strtotime($exam['date_uploaded']));
                                    echo " by " . htmlspecialchars($exam['uploaded_by'] ?? 'Admin');
                                ?>
                            </div>
                            <div class="exam-info">
                                <span class="exam-status status-<?php echo strtolower($exam['status']); ?>"><?php echo ucfirst($exam['status']); ?></span>
                                <span>Last updated: <?php echo $exam['last_updated'] ? date('M j, Y', strtotime($exam['last_updated'])) : 'Not modified yet'; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-exams-message">
                        <i class="bi bi-inbox"></i>
                        <p>No mock exams yet. Click the "+" button to create one.</p>
                    </div>
                <?php endif; ?>
                
                <div class="add-exam-card">
                    <a href="../create_exam/Admin_uploadExam.php?courseid=<?php echo urlencode($courseId); ?>&specializationid=<?php echo urlencode($specializationId ?? ''); ?>&type=mock" style="text-decoration: none; color: inherit; display: flex; width: 100%; height: 100%; align-items: center; justify-content: center;">
                        <i class="bi bi-plus-lg"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Practice Exams Section -->
        <div class="exam-section" id="practiceExamsSection">
            <div class="section-header">
                <h3 class="section-title">
                    <i class="bi bi-pencil-square"></i> Practice Exams
                    <span class="exam-count">(<?php echo count($practiceExams); ?>)</span>
                </h3>
            </div>
            <button class="carousel-nav prev" onclick="scrollCarousel('practiceExamsGrid', -1)">
                <i class="bi bi-chevron-left"></i>
            </button>
            <button class="carousel-nav next" onclick="scrollCarousel('practiceExamsGrid', 1)">
                <i class="bi bi-chevron-right"></i>
            </button>
            <div class="exams-grid" id="practiceExamsGrid">
                <?php if (count($practiceExams) > 0): ?>
                    <?php foreach ($practiceExams as $exam): ?>
                        <div class="exam-card" 
                             data-bs-toggle="modal" 
                             data-bs-target="#examModal" 
                             data-examid="<?php echo $exam['examid']; ?>"
                             data-exam-type="practice"
                             data-status="<?php echo htmlspecialchars($exam['status'] ?? 'draft'); ?>">
                            <div class="exam-dots">
                                <i class="bi bi-three-dots-vertical"></i>
                            </div>
                            <div class="exam-title"><?php echo htmlspecialchars($exam['exam_display_name']); ?></div>
                            <div class="exam-description">
                                <?php 
                                    echo "Created on " . date('M j, Y', strtotime($exam['date_uploaded']));
                                    echo " by " . htmlspecialchars($exam['uploaded_by'] ?? 'Admin');
                                ?>
                            </div>
                            <div class="exam-info">
                                <span class="exam-status status-<?php echo strtolower($exam['status']); ?>"><?php echo ucfirst($exam['status']); ?></span>
                                <span>Last updated: <?php echo $exam['last_updated'] ? date('M j, Y', strtotime($exam['last_updated'])) : 'Not modified yet'; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-exams-message">
                        <i class="bi bi-inbox"></i>
                        <p>No practice exams yet. Click the "+" button to create one.</p>
                    </div>
                <?php endif; ?>
                
                <div class="add-exam-card">
                    <a href="../create_exam/Admin_uploadExam.php?courseid=<?php echo urlencode($courseId); ?>&specializationid=<?php echo urlencode($specializationId ?? ''); ?>&type=practice" style="text-decoration: none; color: inherit; display: flex; width: 100%; height: 100%; align-items: center; justify-content: center;">
                        <i class="bi bi-plus-lg"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Exam Details Modal -->
    <div class="modal fade exam-modal" id="examModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Exam Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <h6 class="fw-bold">Exam Name</h6>
                            <p id="modalExamName">Loading...</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold">Status</h6>
                            <p id="modalStatus">Loading...</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold">Duration</h6>
                            <p id="modalDuration">Loading...</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold">Visible To</h6>
                            <p id="modalVisibleTo">Loading...</p>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <h6 class="fw-bold">Date Uploaded</h6>
                            <p id="modalDateUploaded">Loading...</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold">Last Modified</h6>
                            <p id="modalDateModified">Loading...</p>
                        </div>
                        <div class="col-md-4">
                            <h6 class="fw-bold">Uploaded By</h6>
                            <p id="modalUploadedBy">Loading...</p>
                        </div>
                    </div>
                    <!-- PDF Preview removed as per request -->
                <div class="mb-4">
                    <h6 class="fw-bold">Questions Details</h6>
                    <div id="questionsPreviewContainer" style="max-height:400px; overflow-y:auto;" class="border rounded p-3 bg-light">
                        <p class="text-muted">Loading questions...</p>
                    </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn edit-btn" id="editExamBtn">
                        <i class="bi bi-pencil-square"></i> Edit
                    </button>
                    <button type="button" class="btn btn-danger" id="deleteExamBtn">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Exam Modal -->
    <div class="modal fade edit-exam-modal" id="editExamModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Exam</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editExamForm">
                        <input type="hidden" id="editExamId" name="examId">
                        <div class="mb-3">
                            <label for="editExamIdentifier" class="form-label">Exam ID</label>
                            <input type="text" class="form-control" id="editExamIdentifier" name="exam_id" required>
                        </div>
                        <div class="mb-3">
                            <label for="editStatus" class="form-label">Status</label>
                            <select class="form-select" id="editStatus" name="status">
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <!-- Questions Management Section removed; now only in Faculty_uploadExam.php -->
                    </form>
                </div>
                <div class="modal-footer">
                    <div class="form-check me-auto">
                        <input class="form-check-input" type="checkbox" id="deleteExam">
                        <label class="form-check-label text-danger" for="deleteExam">
                            Delete exam on save
                        </label>
                    </div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveExamChangesBtn">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Add/Edit Question removed; now only in Faculty_uploadExam.php -->

    <!-- Add SweetAlert2 Library -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../../assets/js/theme.js"></script>
    <script>
        // JavaScript to handle modal data loading
        document.addEventListener('DOMContentLoaded', function() {
            const examModal = document.getElementById('examModal');
            const editExamModal = document.getElementById('editExamModal');
            let currentExamId = null;
            let currentExamData = null;
            
            
            examModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                currentExamId = button.getAttribute('data-examid');

                // Clear previous data
                document.getElementById('modalExamName').textContent = 'Loading...';
                document.getElementById('modalStatus').textContent = 'Loading...';
                document.getElementById('modalDateUploaded').textContent = 'Loading...';
                document.getElementById('modalDateModified').textContent = 'Loading...';
                document.getElementById('modalDuration').textContent = 'Loading...';
                document.getElementById('modalUploadedBy').textContent = 'Loading...';
                document.getElementById('modalVisibleTo').textContent = 'Loading...';
                document.getElementById('questionsPreviewContainer').innerHTML = '<p class="text-muted">Loading questions...</p>';

                // Fetch exam details
                fetch('get_exam_details.php?examid=' + encodeURIComponent(currentExamId))
                    .then(response => {
                        if (!response.ok) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        if (data && data.success && data.exam) {
                            currentExamData = data.exam;

                            document.getElementById('modalExamName').textContent = data.exam.exam_name || '';
                            // Format status with badge
                            const statusBadge = document.createElement('span');
                            statusBadge.className = `badge bg-${getStatusClass(data.exam.status)}`;
                            statusBadge.textContent = data.exam.status ? (data.exam.status.charAt(0).toUpperCase() + data.exam.status.slice(1)) : '';
                            document.getElementById('modalStatus').innerHTML = '';
                            document.getElementById('modalStatus').appendChild(statusBadge);

                            document.getElementById('modalDateUploaded').textContent = formatDate(data.exam.date_uploaded);
                            document.getElementById('modalDateModified').textContent = formatDate(data.exam.date_modified);
                            document.getElementById('modalUploadedBy').textContent = data.exam.uploaded_by || 'Admin';
                            
                            // Display exam duration
                            const duration = data.exam.duration || '00:00:00';
                            const durationParts = duration.split(':');
                            const hours = parseInt(durationParts[0]) || 0;
                            const minutes = parseInt(durationParts[1]) || 0;
                            let durationText = '';
                            if (hours > 0) {
                                durationText += hours + ' hour' + (hours > 1 ? 's' : '');
                            }
                            if (minutes > 0) {
                                if (durationText) durationText += ' ';
                                durationText += minutes + ' minute' + (minutes > 1 ? 's' : '');
                            }
                            if (!durationText) durationText = 'Not set';
                            document.getElementById('modalDuration').textContent = durationText;
                            
                            // Display visible to (class names)
                            document.getElementById('modalVisibleTo').textContent = data.exam.visible_classes || 'Not set';
                            
                            // Display questions with full details including points, topic, and explanation
                            console.log('Questions data:', data.questions); // Debug log
                            
                            // Wait for modal to be fully rendered before displaying questions
                            setTimeout(() => {
                                displayQuestionsWithDetails(data.questions || []);
                            }, 100);
                            // Visibility display removed

                            // Set up delete button
                            const deleteBtn = document.getElementById('deleteExamBtn');
                            deleteBtn.onclick = function() {
                                if (!currentExamId) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: 'Exam data not loaded. Please try again.'
                                    });
                                    return;
                                }
                                Swal.fire({
                                    title: 'Delete Exam?',
                                    text: 'Are you sure you want to delete this exam? This action cannot be undone.',
                                    icon: 'warning',
                                    showCancelButton: true,
                                    confirmButtonColor: '#d33',
                                    cancelButtonColor: '#6c757d',
                                    confirmButtonText: 'Yes, delete it!'
                                }).then((result) => {
                                    if (result.isConfirmed) {
                                        Swal.fire({
                                            title: 'Deleting...',
                                            allowOutsideClick: false,
                                            didOpen: () => { Swal.showLoading(); }
                                        });
                                        fetch('../edit_exam/update_exam.php', {
                                            method: 'POST',
                                            body: new URLSearchParams({ examId: currentExamId, action: 'delete' })
                                        })
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data.success) {
                                                Swal.fire({
                                                    icon: 'success',
                                                    title: 'Deleted!',
                                                    text: data.message || 'Exam deleted successfully.'
                                                }).then(() => {
                                                    const modalInstance = bootstrap.Modal.getInstance(examModal);
                                                    modalInstance.hide();
                                                    location.reload();
                                                });
                                            } else {
                                                Swal.fire({
                                                    icon: 'error',
                                                    title: 'Error',
                                                    text: data.message || 'Failed to delete exam.'
                                                });
                                            }
                                        })
                                        .catch(error => {
                                            console.error('Delete error:', error);
                                            Swal.fire({
                                                icon: 'error',
                                                title: 'Error',
                                                text: 'An unexpected error occurred. Please try again.'
                                            });
                                        });
                                    }
                                });
                            };

                            // Fetch and render questions preview
                            const questionsContainer = document.getElementById('questionsPreviewContainer');
                            questionsContainer.innerHTML = '<p class="text-muted">Loading questions...</p>';
                            fetch('get_exam_questions.php?examid=' + encodeURIComponent(currentExamId))
                                .then(response => {
                                    // Defensive: check for 200 OK before parsing JSON
                                    if (!response.ok) {
                                        throw new Error('Server error: ' + response.status);
                                    }
                                    return response.text();
                                })
                                .then(text => {
                                    let data;
                                    try {
                                        data = JSON.parse(text);
                                    } catch (e) {
                                        questionsContainer.innerHTML = '<p class="text-danger">Invalid server response.</p>';
                                        console.error('Invalid JSON:', text);
                                        return;
                                    }
                                    if (data && data.success && Array.isArray(data.questions) && data.questions.length > 0) {
                                        questionsContainer.innerHTML = '';
                                        data.questions.forEach((q, idx) => {
                                            let questionHtml = '';
                                            if (q.question_text) {
                                                questionHtml += `<span>${q.question_text}</span>`;
                                            }
                                            if (q.question_image) {
                                                questionHtml += `<br><img src="${q.question_image}" alt="Question Image" style="max-width:180px;max-height:120px;display:block;margin-top:6px;">`;
                                            }

                                            function optionHtml(label, text, img) {
                                                let html = `${label}. ${text ? text : ''}`;
                                                if (img) {
                                                    html += ` <img src="${img}" alt="${label} Image" style="max-width:80px;max-height:60px;vertical-align:middle;margin-left:4px;">`;
                                                }
                                                return html;
                                            }

                                            const qDiv = document.createElement('div');
                                            qDiv.className = 'mb-4 pb-2 border-bottom';
                                            qDiv.innerHTML = `
                                                <div class="mb-2">
                                                    <strong>Q${idx + 1}:</strong> ${questionHtml}
                                                </div>
                                                <div class="ms-3">
                                                    <div>${optionHtml('A', q.option_a, q.option_a_image)}</div>
                                                    <div>${optionHtml('B', q.option_b, q.option_b_image)}</div>
                                                    <div>${optionHtml('C', q.option_c, q.option_c_image)}</div>
                                                    <div>${optionHtml('D', q.option_d, q.option_d_image)}</div>
                                                    <div class="mt-1 text-success small">Correct: <b>${q.correct_answer || ''}</b></div>
                                                </div>
                                            `;
                                            questionsContainer.appendChild(qDiv);
                                        });
                                    } else {
                                        questionsContainer.innerHTML = '<p class="text-danger">No questions found for this exam.</p>';
                                    }
                                })
                                .catch((err) => {
                                    questionsContainer.innerHTML = '<p class="text-danger">Failed to load questions.</p>';
                                    console.error('Error loading questions:', err);
                                });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: (data && data.message) ? data.message : 'Failed to load exam details'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching exam details:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to load exam details. Please try again.'
                        });
                    });
            });
            
            // Function to display questions with detailed information including points, topic, and explanation
            function displayQuestionsWithDetails(questions) {
                const container = document.getElementById('questionsPreviewContainer');
                console.log('Container found:', container); // Debug log
                
                if (!container) {
                    console.error('questionsPreviewContainer not found!');
                    return;
                }
                
                if (!questions || questions.length === 0) {
                    container.innerHTML = '<p class="text-muted">No questions found for this exam.</p>';
                    return;
                }
                
                console.log('Rendering', questions.length, 'questions'); // Debug log
                
                let html = '';
                questions.forEach((question, index) => {
                    console.log(`Question ${index + 1}:`, question); // Debug log
                    console.log('Points:', question.points, 'Topic:', question.topic_name, 'Explanation:', question.explanation);
                    
                    // Get correct answer letter
                    const correctAnswerText = getCorrectAnswerText(question.correct_ans);
                    const correctAnswerChoice = getCorrectAnswerChoice(question, question.correct_ans);
                    
                    html += '<div class="card mb-4 shadow-sm">';
                    html += '<div class="card-body">';
                    
                    // Header with question number, points, and topic
                    html += '<div class="d-flex justify-content-between align-items-center mb-3">';
                    html += '<h5 class="card-title mb-0" style="color: #03324a; font-weight: 600;">Question ' + (index + 1) + '</h5>';
                    html += '<div class="d-flex gap-2">';
                    const points = question.points !== undefined && question.points !== null ? question.points : 1;
                    html += '<span class="badge fs-6 px-3 py-2" style="background-color: #03324a; color: white;">' + points + ' Point' + (points != 1 ? 's' : '') + '</span>';
                    html += '<span class="badge fs-6 px-3 py-2" style="background-color: #34276aff; color: white;">' + (question.topic_name || 'No Topic') + '</span>';
                    html += '</div>';
                    html += '</div>';
                    
                    // Question content
                    html += '<div class="mb-4">';
                    html += '<h6 class="fw-bold mb-2" style="color: #03324a;">Question:</h6>';
                    html += '<div class="p-3 rounded border" style="font-size: 1.1rem; line-height: 1.6; background-color: #e8f4fd; border-color: #03324a;">' + (question.question || 'No question text');
                    if (question.question2) {
                        html += '<br><img src="' + question.question2 + '" alt="Question Image" style="max-width: 100%; max-height: 300px; margin-top: 12px; border-radius: 4px;">';
                    }
                    html += '</div>';
                    html += '</div>';
                    
                    // Choices section
                    html += '<div class="mb-4">';
                    html += '<h6 class="fw-bold mb-3" style="color: #03324a;">Answer Choices:</h6>';
                    html += '<div class="row g-2">';
                    html += '<div class="col-md-6">';
                    html += '<div class="p-3 rounded border mb-2" style="background-color: #f0f8ff; border-color: #7c929f;"><strong style="color: #03324a;">A.</strong> ' + (question.a || 'N/A');
                    if (question.a2) {
                        html += '<br><img src="' + question.a2 + '" alt="Choice A Image" style="max-width: 200px; max-height: 150px; margin-top: 8px; border-radius: 4px;">';
                    }
                    html += '</div>';
                    html += '<div class="p-3 rounded border mb-2" style="background-color: #f0f8ff; border-color: #7c929f;"><strong style="color: #03324a;">B.</strong> ' + (question.b || 'N/A');
                    if (question.b2) {
                        html += '<br><img src="' + question.b2 + '" alt="Choice B Image" style="max-width: 200px; max-height: 150px; margin-top: 8px; border-radius: 4px;">';
                    }
                    html += '</div>';
                    html += '</div>';
                    html += '<div class="col-md-6">';
                    html += '<div class="p-3 rounded border mb-2" style="background-color: #f0f8ff; border-color: #7c929f;"><strong style="color: #03324a;">C.</strong> ' + (question.c || 'N/A');
                    if (question.c2) {
                        html += '<br><img src="' + question.c2 + '" alt="Choice C Image" style="max-width: 200px; max-height: 150px; margin-top: 8px; border-radius: 4px;">';
                    }
                    html += '</div>';
                    html += '<div class="p-3 rounded border mb-2" style="background-color: #f0f8ff; border-color: #7c929f;"><strong style="color: #03324a;">D.</strong> ' + (question.d || 'N/A');
                    if (question.d2) {
                        html += '<br><img src="' + question.d2 + '" alt="Choice D Image" style="max-width: 200px; max-height: 150px; margin-top: 8px; border-radius: 4px;">';
                    }
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                    
                    // Correct answer section
                    html += '<div class="mb-4">';
                    html += '<h6 class="fw-bold mb-2" style="color: #03324a;">Correct Answer:</h6>';
                    html += '<div class="d-flex align-items-center gap-3">';
                    html += '<span class="badge fs-6 px-3 py-2" style="background-color: #03324a; color: white;">' + correctAnswerText + '</span>';
                    html += '<span class="fw-medium" style="font-size: 1.05rem; color: #03324a;">' + (correctAnswerChoice || 'Not specified') + '</span>';
                    html += '</div>';
                    html += '</div>';
                    
                    // Explanation section with preserved formatting
                    html += '<div class="mb-3">';
                    html += '<h6 class="fw-bold mb-2" style="color: #03324a;">Explanation:</h6>';
                    if (question.explanation && question.explanation.trim() && question.explanation !== '') {
                        // Preserve original formatting by converting newlines to <br> and preserving spaces
                        const formattedExplanation = question.explanation
                            .replace(/\n/g, '<br>')
                            .replace(/\r/g, '')
                            .replace(/  /g, '&nbsp;&nbsp;');
                        html += '<div class="p-3 rounded border" style="background-color: #e6f3ff; border-color: #7c929f; white-space: pre-wrap; line-height: 1.6;">';
                        html += '<div style="font-style: italic; color: #03324a;">' + formattedExplanation + '</div>';
                        html += '</div>';
                    } else {
                        html += '<div class="p-3 rounded border" style="background-color: #e6f3ff; border-color: #7c929f; color: #03324a;">';
                        html += '<em>No explanation provided for this question</em>';
                        html += '</div>';
                    }
                    html += '</div>';
                    
                    html += '</div>';
                    html += '</div>';
                });
                
                console.log('Generated HTML length:', html.length); // Debug log
                container.innerHTML = html;
                console.log('HTML set to container'); // Debug log
                
                // Render LaTeX formulas after content is loaded
                renderLatexInContainer(container);
            }
            
            // Helper function to decode HTML entities
            function decodeHTMLEntities(text) {
                const textArea = document.createElement('textarea');
                textArea.innerHTML = text;
                return textArea.value;
            }
            
            // Function to render LaTeX formulas in the container
            function renderLatexInContainer(container) {
                console.log('Rendering LaTeX formulas...');
                
                // Find all divs that contain text (question, choices, explanations)
                const textElements = container.querySelectorAll('div');
                
                textElements.forEach(element => {
                    // Skip if already processed or is a math-field
                    if (element.classList.contains('latex-processed') || element.tagName === 'MATH-FIELD') {
                        return;
                    }
                    
                    const html = element.innerHTML;
                    
                    // Check if contains LaTeX patterns
                    if (html.includes('\\begin') || html.includes('\\frac') || html.includes('\\sqrt') || 
                        html.includes('$') || html.includes('\\(') || html.includes('\\[')) {
                        
                        // Replace LaTeX patterns with math-field elements
                        let processed = html;
                        
                        // Match \begin{...}...\end{...} blocks (matrices, arrays, etc.)
                        processed = processed.replace(/(\\begin\{[^}]+\}[\s\S]*?\\end\{[^}]+\})/g, function(match) {
                            const id = 'math-' + Math.random().toString(36).substr(2, 9);
                            // Decode HTML entities like &amp; to &
                            const decodedLatex = decodeHTMLEntities(match);
                            setTimeout(() => {
                                const placeholder = document.getElementById(id);
                                if (placeholder) {
                                    const mathField = document.createElement('math-field');
                                    mathField.setAttribute('read-only', '');
                                    mathField.style.display = 'inline-block';
                                    mathField.style.fontSize = '1.1em';
                                    mathField.style.margin = '5px';
                                    mathField.value = decodedLatex;
                                    placeholder.replaceWith(mathField);
                                }
                            }, 0);
                            return '<span id="' + id + '"></span>';
                        });
                        
                        // Match $$...$$ (display mode)
                        processed = processed.replace(/\$\$([^$]+)\$\$/g, function(match, latex) {
                            const id = 'math-' + Math.random().toString(36).substr(2, 9);
                            const decodedLatex = decodeHTMLEntities(latex);
                            setTimeout(() => {
                                const placeholder = document.getElementById(id);
                                if (placeholder) {
                                    const mathField = document.createElement('math-field');
                                    mathField.setAttribute('read-only', '');
                                    mathField.style.display = 'block';
                                    mathField.style.fontSize = '1.2em';
                                    mathField.style.margin = '10px 0';
                                    mathField.value = decodedLatex;
                                    placeholder.replaceWith(mathField);
                                }
                            }, 0);
                            return '<span id="' + id + '"></span>';
                        });
                        
                        // Match $...$ (inline mode)
                        processed = processed.replace(/\$([^$]+)\$/g, function(match, latex) {
                            const id = 'math-' + Math.random().toString(36).substr(2, 9);
                            const decodedLatex = decodeHTMLEntities(latex);
                            setTimeout(() => {
                                const placeholder = document.getElementById(id);
                                if (placeholder) {
                                    const mathField = document.createElement('math-field');
                                    mathField.setAttribute('read-only', '');
                                    mathField.style.display = 'inline-block';
                                    mathField.style.fontSize = '1em';
                                    mathField.style.margin = '0 2px';
                                    mathField.value = decodedLatex;
                                    placeholder.replaceWith(mathField);
                                }
                            }, 0);
                            return '<span id="' + id + '"></span>';
                        });
                        
                        // Match \[...\] (display mode)
                        processed = processed.replace(/\\\[([^\]]+)\\\]/g, function(match, latex) {
                            const id = 'math-' + Math.random().toString(36).substr(2, 9);
                            const decodedLatex = decodeHTMLEntities(latex);
                            setTimeout(() => {
                                const placeholder = document.getElementById(id);
                                if (placeholder) {
                                    const mathField = document.createElement('math-field');
                                    mathField.setAttribute('read-only', '');
                                    mathField.style.display = 'block';
                                    mathField.style.fontSize = '1.2em';
                                    mathField.style.margin = '10px 0';
                                    mathField.value = decodedLatex;
                                    placeholder.replaceWith(mathField);
                                }
                            }, 0);
                            return '<span id="' + id + '"></span>';
                        });
                        
                        // Match \(...\) (inline mode)
                        processed = processed.replace(/\\\(([^)]+)\\\)/g, function(match, latex) {
                            const id = 'math-' + Math.random().toString(36).substr(2, 9);
                            const decodedLatex = decodeHTMLEntities(latex);
                            setTimeout(() => {
                                const placeholder = document.getElementById(id);
                                if (placeholder) {
                                    const mathField = document.createElement('math-field');
                                    mathField.setAttribute('read-only', '');
                                    mathField.style.display = 'inline-block';
                                    mathField.style.fontSize = '1em';
                                    mathField.style.margin = '0 2px';
                                    mathField.value = decodedLatex;
                                    placeholder.replaceWith(mathField);
                                }
                            }, 0);
                            return '<span id="' + id + '"></span>';
                        });
                        
                        element.innerHTML = processed;
                        element.classList.add('latex-processed');
                    }
                });
                
                console.log('LaTeX rendering complete');
            }
            
            // Helper function to get correct answer letter
            function getCorrectAnswerText(correctAns) {
                if (correctAns === 'a' || correctAns === 1) return 'A';
                if (correctAns === 'b' || correctAns === 2) return 'B';
                if (correctAns === 'c' || correctAns === 3) return 'C';
                if (correctAns === 'd' || correctAns === 4) return 'D';
                return correctAns || 'Not set';
            }
            
            // Helper function to get the text of the correct answer choice
            function getCorrectAnswerChoice(question, correctAns) {
                if (correctAns === 'a' || correctAns === 1) return question.a;
                if (correctAns === 'b' || correctAns === 2) return question.b;
                if (correctAns === 'c' || correctAns === 3) return question.c;
                if (correctAns === 'd' || correctAns === 4) return question.d;
                return '';
            }
            
            // Edit button handler: redirect to Faculty_uploadExam.php in edit mode
            document.getElementById('editExamBtn').addEventListener('click', function() {
                if (!currentExamId) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Exam data not loaded. Please try again.'
                    });
                    return;
                }
                if (document.activeElement) document.activeElement.blur();
                const modalInstance = bootstrap.Modal.getInstance(examModal);
                modalInstance.hide();
                // Always pass usercourseid as ucid for consistency
                let ucid = null;
                if (currentExamData && currentExamData.usercourseid) {
                    ucid = currentExamData.usercourseid;
                }
                let redirectUrl = '../edit_exam/Admin_EuploadExam.php?examid=' + encodeURIComponent(currentExamId);
                if (ucid) {
                    redirectUrl += '&ucid=' + encodeURIComponent(ucid);
                }
                window.location.href = redirectUrl;
            });
            
            // Save changes handler
            document.getElementById('saveExamChangesBtn').addEventListener('click', function() {
                const deleteExam = document.getElementById('deleteExam').checked;
                
                // Show confirmation dialog
                let confirmTitle = deleteExam ? 'Delete Exam?' : 'Save Changes?';
                let confirmText = deleteExam ? 
                    'Are you sure you want to delete this exam? This action cannot be undone.' : 
                    'Are you sure you want to save changes to this exam?';
                let confirmIcon = deleteExam ? 'warning' : 'question';
                let confirmButtonColor = deleteExam ? '#d33' : '#03324a';
                let confirmButtonText = deleteExam ? 'Yes, delete it!' : 'Yes, save changes';
                
                Swal.fire({
                    title: confirmTitle,
                    text: confirmText,
                    icon: confirmIcon,
                    showCancelButton: true,
                    confirmButtonColor: confirmButtonColor,
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: confirmButtonText
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitExamChanges(deleteExam);
                    }
                });
            });
            
            // Helper function to submit exam changes
            function submitExamChanges(deleteExam) {
                const formData = new FormData();
                formData.append('examId', document.getElementById('editExamId').value);
                
                if (deleteExam) {
                    formData.append('action', 'delete');
                } else {
                    formData.append('action', 'update');
                    formData.append('exam_id', document.getElementById('editExamIdentifier').value);
                    formData.append('status', document.getElementById('editStatus').value);
                    // Visibility and PDF logic removed
                }
                
                // Show loading indicator
                Swal.fire({
                    title: 'Processing',
                    text: deleteExam ? 'Deleting exam...' : 'Saving changes...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                
                // Submit changes
                fetch('../edit_exam/update_exam.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: data.message || (deleteExam ? 'Exam deleted successfully' : 'Exam updated successfully')
                        }).then(() => {
                            // Close modal and refresh page
                            const modalInstance = bootstrap.Modal.getInstance(editExamModal);
                            modalInstance.hide();
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'An error occurred'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An unexpected error occurred. Please try again.'
                    });
                });
            }
            
            // Helper function to clear new PDF selection
            window.clearNewPdf = function() {
                document.getElementById('editPdfInput').value = '';
                document.getElementById('newPdfInfo').innerHTML = '';
                newPdfFile = null;
            };
            
            // Helper function to format date
            function formatDate(dateString) {
                if (!dateString) return 'N/A';
                const date = new Date(dateString);
                return date.toLocaleDateString('en-US', { 
                    year: 'numeric', 
                    month: 'short', 
                    day: 'numeric'
                });
            }
            
            // Helper function to format file size
            function formatFileSize(bytes) {
                if (bytes < 1024) return bytes + ' bytes';
                else if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
                else return (bytes / 1048576).toFixed(1) + ' MB';
            }
            
            // Helper function to get status class
            function getStatusClass(status) {
                switch(status.toLowerCase()) {
                    case 'active': return 'success';
                    case 'draft': return 'warning';
                    case 'inactive': return 'danger';
                    default: return 'secondary';
                }
            }
        });
        
        // Search and Filter functionality
        const examSearch = document.getElementById('examSearch');
        const clearSearchBtn = document.getElementById('clearSearch');
        const statusFilter = document.getElementById('statusFilter');
        const clearFiltersBtn = document.getElementById('clearFiltersBtn');

        // Show/hide clear button based on input and trigger search
        examSearch.addEventListener('input', function() {
            if (this.value.length > 0) {
                clearSearchBtn.style.display = 'block';
            } else { 
                clearSearchBtn.style.display = 'none';
            }
            // Trigger search automatically on input
            performExamSearch();
        });

        // Clear search functionality
        clearSearchBtn.addEventListener('click', function() {
            examSearch.value = '';
            this.style.display = 'none';
            examSearch.focus();
            // Trigger search to update results
            performExamSearch();
        });

        // Search on Enter key press
        examSearch.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                performExamSearch();
            }
        });

        // Status filter change event
        statusFilter.addEventListener('change', function() {
            performExamSearch();
        });

        // Clear all filters button
        clearFiltersBtn.addEventListener('click', function() {
            clearAllExamFilters();
        });

        function performExamSearch() {
            const searchTerm = examSearch.value.trim().toLowerCase();
            const selectedStatus = statusFilter.value;
            
            console.log('Search term:', searchTerm);
            console.log('Selected status:', selectedStatus);
            
            // Get only actual exam cards (not the add-exam-card) from both sections
            const examCards = document.querySelectorAll('.exam-card:not(.add-exam-card)');
            console.log('Found exam cards:', examCards.length);
            
            let visibleCount = 0;
            let mockVisibleCount = 0;
            let practiceVisibleCount = 0;
            
            examCards.forEach((card, index) => {
                let showCard = true;
                
                // Skip if this doesn't have exam content (additional safety check)
                const titleElement = card.querySelector('.exam-title');
                const descriptionElement = card.querySelector('.exam-description');
                
                if (!titleElement || !descriptionElement) {
                    console.log('Card', index, 'skipped - no title/description elements');
                    return; // Skip this card
                }
                
                const title = titleElement.textContent.toLowerCase();
                const description = descriptionElement.textContent.toLowerCase();
                const examType = card.getAttribute('data-exam-type') || 'practice';
                console.log('Card', index, '- Title:', title, 'Type:', examType);
                
                // Filter by search term (title and description)
                if (searchTerm.length > 0) {
                    if (!title.includes(searchTerm) && !description.includes(searchTerm)) {
                        showCard = false;
                        console.log('Card', index, 'hidden by search filter');
                    }
                }
                
                // Filter by status
                if (selectedStatus !== '') {
                    const cardStatus = card.getAttribute('data-status') || 'draft';
                    console.log('Card', index, 'status:', cardStatus, 'vs selected:', selectedStatus);
                    if (selectedStatus !== cardStatus) {
                        showCard = false;
                        console.log('Card', index, 'hidden by status filter');
                    }
                }
                
                // Show/hide the card
                if (showCard) {
                    card.classList.remove('filtered-hidden');
                    card.style.display = ''; // Remove inline style to let CSS handle it
                    visibleCount++;
                    if (examType === 'mock') {
                        mockVisibleCount++;
                    } else {
                        practiceVisibleCount++;
                    }
                    console.log('Card', index, 'shown');
                } else {
                    card.classList.add('filtered-hidden');
                    card.style.display = 'none'; // Force hide
                    console.log('Card', index, 'hidden');
                }
            });
            
            console.log('Visible count:', visibleCount, '(Mock:', mockVisibleCount, ', Practice:', practiceVisibleCount, ')');
            
            // Show no results message for each section if needed
            updateNoExamResultsMessage('mockExamsGrid', mockVisibleCount);
            updateNoExamResultsMessage('practiceExamsGrid', practiceVisibleCount);
            
            console.log(`Filtered results: ${visibleCount} exams found`);
        }
        
        function updateNoExamResultsMessage(gridId, visibleCount) {
            const examsGrid = document.getElementById(gridId);
            if (!examsGrid) return;
            
            // Remove existing no results message in this grid
            const existingMessage = examsGrid.querySelector('.no-exam-results-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            // Add no results message if no cards are visible in this grid
            const cardsInGrid = examsGrid.querySelectorAll('.exam-card:not(.add-exam-card)');
            if (cardsInGrid.length > 0 && visibleCount === 0) {
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'no-exam-results-message';
                noResultsDiv.innerHTML = '<p><i class="bi bi-search"></i> No exams match your search criteria in this section.</p>';
                examsGrid.insertBefore(noResultsDiv, examsGrid.firstChild);
            }
        }
        
        function clearAllExamFilters() {
            examSearch.value = '';
            statusFilter.value = '';
            clearSearchBtn.style.display = 'none';
            
            // Show all actual exam cards (not the add-exam-card)
            const examCards = document.querySelectorAll('.exam-card:not(.add-exam-card)');
            examCards.forEach(card => {
                card.classList.remove('filtered-hidden');
                card.style.display = ''; // Remove inline style to let CSS handle it
            });
            
            // Remove no results message
            const existingMessage = document.querySelector('.no-exam-results-message');
            if (existingMessage) {
                existingMessage.remove();
            }
        }

        // Carousel Navigation Function
        function scrollCarousel(gridId, direction) {
            const grid = document.getElementById(gridId);
            if (!grid) return;

            // Get the width of one card plus gap
            const cardWidth = grid.querySelector('.exam-card, .add-exam-card, .no-exams-message')?.offsetWidth || 200;
            const gap = 16;
            
            // Calculate how many cards fit in view
            const containerWidth = grid.offsetWidth;
            const cardsPerView = Math.floor(containerWidth / (cardWidth + gap));
            
            // Scroll by one full row (cardsPerView cards)
            const scrollAmount = (cardWidth + gap) * cardsPerView * direction;
            
            grid.scrollBy({
                left: scrollAmount,
                behavior: 'smooth'
            });
            
            // Update button states after scroll
            setTimeout(() => updateCarouselButtons(gridId), 300);
        }

        // Update carousel button states based on scroll position
        function updateCarouselButtons(gridId) {
            const grid = document.getElementById(gridId);
            if (!grid) return;

            const section = grid.closest('.exam-section');
            const prevBtn = section.querySelector('.carousel-nav.prev');
            const nextBtn = section.querySelector('.carousel-nav.next');

            // Disable prev button if at start
            if (grid.scrollLeft <= 0) {
                prevBtn.disabled = true;
            } else {
                prevBtn.disabled = false;
            }

            // Disable next button if at end
            const isAtEnd = grid.scrollLeft + grid.offsetWidth >= grid.scrollWidth - 1;
            if (isAtEnd) {
                nextBtn.disabled = true;
            } else {
                nextBtn.disabled = false;
            }
        }

        // Initialize carousel buttons on page load
        document.addEventListener('DOMContentLoaded', function() {
            updateCarouselButtons('mockExamsGrid');
            updateCarouselButtons('practiceExamsGrid');

            // Update buttons on scroll
            document.getElementById('mockExamsGrid')?.addEventListener('scroll', function() {
                updateCarouselButtons('mockExamsGrid');
            });

            document.getElementById('practiceExamsGrid')?.addEventListener('scroll', function() {
                updateCarouselButtons('practiceExamsGrid');
            });

            // Update buttons on window resize
            window.addEventListener('resize', function() {
                updateCarouselButtons('mockExamsGrid');
                updateCarouselButtons('practiceExamsGrid');
            });
        });
    </script>
</body>
</html>
</html>
