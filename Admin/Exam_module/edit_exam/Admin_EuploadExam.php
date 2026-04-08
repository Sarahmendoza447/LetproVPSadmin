<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../../process_login.php');
    exit();
}
require_once '../../../db_connect.php';

$adminId = $_SESSION['admin_id'];
$examId = isset($_GET['examid']) ? intval($_GET['examid']) : null;

$userCourseId = isset($_GET['ucid']) ? intval($_GET['ucid']) : (isset($_GET['usercourseid']) ? intval($_GET['usercourseid']) : null);
if (!$examId) {
    echo '<div class="alert alert-danger">No exam selected for editing.</div>';
    exit();
}

$topics = [];
if ($conn) {
    $topicQuery = "SELECT topicid, topic_name FROM topic";
    $topicResult = $conn->query($topicQuery);
    if ($topicResult) {
        while ($topicRow = $topicResult->fetch_assoc()) {
            $topics[] = $topicRow;
        }
    }
}

// Fetch exam details
$exam = null;
$questions = [];
if ($conn) {
    $stmt = $conn->prepare("SELECT * FROM exam WHERE examid = ? LIMIT 1");
    $stmt->bind_param("i", $examId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $row = $result->fetch_assoc()) {
        $exam = $row;
    }
    $stmt->close();

    // Fetch questions for this exam
    $qstmt = $conn->prepare("SELECT * FROM question_bank WHERE examid = ? ORDER BY questionid ASC");
    $qstmt->bind_param("i", $examId);
    $qstmt->execute();
    $qresult = $qstmt->get_result();
    while ($qrow = $qresult->fetch_assoc()) {
        $questions[] = $qrow;
    }
    $qstmt->close();
     // Get usercourseid from query string (if present)
    $userCourseId = isset($_GET['ucid']) ? intval($_GET['ucid']) : null;

    // Debug: Output exam and questions to browser console
    echo '<script>console.log("Exam Data:", ' . json_encode($exam) . ');</script>';
    echo '<script>console.log("Questions Data:", ' . json_encode($questions) . ');</script>';
}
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
    <link rel="stylesheet" href="Admin_EuploadExam.css">
    
    <!-- MathLive for Math Formula Rendering -->
    <link rel="stylesheet" href="https://unpkg.com/mathlive/dist/mathlive-static.css">
    <script defer src="https://unpkg.com/mathlive"></script>
    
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
        <div class="exam-header">
            <div class="exam-title-card" style="border-color:#03324a;">
                <script>console.log('userCourseId:', <?php echo json_encode($userCourseId); ?>);</script>
                <a href="Admin_Exams.php<?php echo $userCourseId ? ('?ucid=' . urlencode($userCourseId)) : ''; ?>" class="back-arrow" style="color:#03324a;">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="exam-title" style="color:#03324a;">Edit Exam</div>
            </div>
        </div>

        <div class="card mb-4 shadow-sm">
            <div class="card-header" style="background:#03324a; color:#fff;">
                <span><i class="bi bi-pencil-square me-2"></i>Edit Exam</span>
            </div>
            <div class="card-body">
                <?php if (!$exam): ?>
                    <div class="alert alert-danger">Exam not found.</div>
                <?php else: ?>
                <form id="editExamForm" method="POST" action="update_exam.php" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="examId" value="<?php echo htmlspecialchars($examId); ?>">
                    <?php if ($userCourseId): ?>
                    <input type="hidden" name="usercourseid" value="<?php echo htmlspecialchars($userCourseId); ?>">
                    <?php endif; ?>
                    <div class="form-section">
                        <h5 style="color:#198754;">Exam Details</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="examTitle" class="form-label">Exam Title/ID</label>
                                <input type="text" class="form-control" id="examTitle" name="exam_id" value="<?php echo htmlspecialchars($exam['exam_name']); ?>" required>
                                <small class="text-muted">This will be used as the exam identifier</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="examStatus" class="form-label">Status</label>
                                <select class="form-select" id="examStatus" name="status" required>
                                    <option value="active" <?php echo ($exam['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="draft" <?php echo ($exam['status'] == 'draft') ? 'selected' : ''; ?>>Draft</option>
                                    <option value="inactive" <?php echo ($exam['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    <option value="scheduled" <?php echo ($exam['status'] == 'scheduled') ? 'selected' : ''; ?>>Scheduled</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="examDuration" class="form-label">Exam Duration</label>
                                <?php
                                    $duration = $exam['duration'] ?? '';
                                    $hours = 0;
                                    $minutes = 0;
                                    if ($duration) {
                                        $parts = explode(':', $duration);
                                        // MySQL TIME format is HH:MM:SS
                                        if (count($parts) === 3) {
                                            $hours = intval($parts[0]);
                                            $minutes = intval($parts[1]);
                                        }
                                    }
                                ?>
                                <div class="d-flex gap-3">
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="examDurationHours" name="duration_hours" min="0" max="12" value="<?php echo $hours; ?>" required>
                                        <span class="input-group-text bg-light" style="color: #6c757d; font-size: 0.9rem;">hrs</span>
                                    </div>
                                    <div class="input-group">
                                        <input type="number" class="form-control" id="examDurationMinutes" name="duration_minutes" min="0" max="59" value="<?php echo $minutes; ?>" required>
                                        <span class="input-group-text bg-light" style="color: #6c757d; font-size: 0.9rem;">mins</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Set exam time limit</small>
                            </div>
                        </div>
                        
                        <!-- Duplicate Questions Toggle and Select Classes -->
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label d-block">Allow Duplicate Questions on Retake</label>
                                <div class="form-check form-switch" style="padding-left: 2.5em;">
                                    <input class="form-check-input" type="checkbox" role="switch" id="repeatQuestionSwitch" name="repeat_question" value="1" <?php echo (isset($exam['repeat_question']) && $exam['repeat_question'] == 1) ? 'checked' : ''; ?> style="width: 3em; height: 1.5em; cursor: pointer;">
                                    <label class="form-check-label ms-2" for="repeatQuestionSwitch" id="repeatQuestionLabel" style="cursor: pointer; font-weight: 500; color: #6c757d;">
                                        <?php echo (isset($exam['repeat_question']) && $exam['repeat_question'] == 1) ? 'On' : 'Off'; ?>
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
                                <input type="hidden" name="visibleto" id="visibleToHidden" value="<?php echo htmlspecialchars($exam['visibleto'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Schedule Details Card (Hidden by default) -->
                    <?php
                        $startDate = '';
                        $startTime = '';
                        $endDate = '';
                        $endTime = '';
                        
                        if (!empty($exam['start_date'])) {
                            $startDateTime = new DateTime($exam['start_date']);
                            $startDate = $startDateTime->format('Y-m-d');
                            $startTime = $startDateTime->format('H:i');
                        }
                        
                        if (!empty($exam['end_date'])) {
                            $endDateTime = new DateTime($exam['end_date']);
                            $endDate = $endDateTime->format('Y-m-d');
                            $endTime = $endDateTime->format('H:i');
                        }
                        
                        $showSchedule = ($exam['status'] == 'scheduled') ? 'block' : 'none';
                    ?>
                    <div class="card mb-4 shadow-sm" id="scheduleDetailsCard" style="display: <?php echo $showSchedule; ?>;">
                        <div class="card-body" style="padding: 2rem;">
                            <h5 style="color:#198754; margin-bottom: 1.5rem; font-weight: 600;">Schedule Details</h5>
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label for="scheduleStartDate" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">Start Date</label>
                                    <input type="date" class="form-control" id="scheduleStartDate" name="schedule_start_date" value="<?php echo htmlspecialchars($startDate); ?>" placeholder="dd/mm/yyyy" style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleStartTime" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">Start Time</label>
                                    <input type="text" class="form-control time-picker-24" id="scheduleStartTime" name="schedule_start_time" value="<?php echo htmlspecialchars($startTime); ?>" placeholder="HH:MM" readonly style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; cursor: pointer;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleEndDate" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">End Date</label>
                                    <input type="date" class="form-control" id="scheduleEndDate" name="schedule_end_date" value="<?php echo htmlspecialchars($endDate); ?>" placeholder="dd/mm/yyyy" style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem;">
                                </div>
                                <div class="col-md-3">
                                    <label for="scheduleEndTime" class="form-label" style="font-weight: 500; color: #495057; margin-bottom: 0.5rem;">End Time</label>
                                    <input type="text" class="form-control time-picker-24" id="scheduleEndTime" name="schedule_end_time" value="<?php echo htmlspecialchars($endTime); ?>" placeholder="HH:MM" readonly style="padding: 0.625rem 0.75rem; border: 1px solid #dee2e6; border-radius: 0.375rem; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="questionsContainer">
                        <?php foreach ($questions as $qIdx => $q): ?>
                        <div class="question-block" data-question-index="<?php echo $qIdx; ?>">
                            <input type="hidden" name="questions[<?php echo $qIdx; ?>][questionid]" value="<?php echo isset($q['questionid']) ? htmlspecialchars($q['questionid']) : ''; ?>">
                            <span class="question-number"><?php echo $qIdx + 1; ?></span>
                            <button type="button" class="remove-question" title="Remove question">
                                <i class="bi bi-trash"></i>
                            </button>
                            <div class="mb-3">
                                <label class="form-label">Question</label>
                                <div class="position-relative">
                                    <textarea class="form-control question-text" name="questions[<?php echo $qIdx; ?>][question]" rows="3" style="padding-right: 50px;"><?php echo isset($q['question_text']) ? htmlspecialchars($q['question_text']) : (isset($q['question']) ? htmlspecialchars($q['question']) : ''); ?></textarea>
                                    <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 5px; right: 5px; z-index: 10;">
                                        <i class="bi bi-calculator"></i>
                                    </button>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">Question Image</label>
                                    <input type="file" accept="image/*" name="questions[<?php echo $qIdx; ?>][question_img]" class="form-control form-control-sm">
                                    <?php
                                    // Show BLOB image if present, else fallback to file path
                                    if (!empty($q['question2'])) {
                                        // If question2 is a BLOB, use get_image.php
                                        echo '<div class="mt-1 position-relative d-inline-block">';
                                        echo '<img src="get_image.php?type=question&questionid=' . $q['questionid'] . '" alt="Question Image" style="max-width:300px; max-height:180px; border:1px solid #ccc; border-radius:4px;">';
                                        echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="question2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                        echo '</div>';
                                    } elseif (!empty($q['question2_path'])) {
                                        // If question2_path is a file path
                                        echo '<div class="mt-1 position-relative d-inline-block">';
                                        echo '<img src="' . htmlspecialchars($q['question2_path']) . '" alt="Question Image" style="max-width:300px; max-height:180px; border:1px solid #ccc; border-radius:4px;">';
                                        echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="question2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                        echo '</div>';
                                    }
                                    ?>
                                </div>
                                
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Options</label>
                                <div class="option-row">
                                    <span class="option-letter">A</span>
                                    <div class="option-input">
                                        <div class="position-relative">
                                            <input type="text" class="form-control choice-a" name="questions[<?php echo $qIdx; ?>][a]" value="<?php echo isset($q['option_a']) ? htmlspecialchars($q['option_a']) : (isset($q['a']) ? htmlspecialchars($q['a']) : ''); ?>" placeholder="Option A text (optional)" style="padding-right: 40px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        <input type="file" accept="image/*" name="questions[<?php echo $qIdx; ?>][a_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                                        <?php
                                        if (!empty($q['a2'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="get_image.php?type=a&questionid=' . $q['questionid'] . '" alt="Option A Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="a2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        } elseif (!empty($q['a2_path'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="' . htmlspecialchars($q['a2_path']) . '" alt="Option A Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="a2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        }
                                        ?>
                                        
                                    </div>
                                </div>
                                <div class="option-row">
                                    <span class="option-letter">B</span>
                                    <div class="option-input">
                                        <div class="position-relative">
                                            <input type="text" class="form-control choice-b" name="questions[<?php echo $qIdx; ?>][b]" value="<?php echo isset($q['option_b']) ? htmlspecialchars($q['option_b']) : (isset($q['b']) ? htmlspecialchars($q['b']) : ''); ?>" placeholder="Option B text (optional)" style="padding-right: 40px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        <input type="file" accept="image/*" name="questions[<?php echo $qIdx; ?>][b_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                                        <?php
                                        if (!empty($q['b2'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="get_image.php?type=b&questionid=' . $q['questionid'] . '" alt="Option B Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="b2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        } elseif (!empty($q['b2_path'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="' . htmlspecialchars($q['b2_path']) . '" alt="Option B Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="b2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        }
                                        ?>
                                        
                                    </div>
                                </div>
                                <div class="option-row">
                                    <span class="option-letter">C</span>
                                    <div class="option-input">
                                        <div class="position-relative">
                                            <input type="text" class="form-control choice-c" name="questions[<?php echo $qIdx; ?>][c]" value="<?php echo isset($q['option_c']) ? htmlspecialchars($q['option_c']) : (isset($q['c']) ? htmlspecialchars($q['c']) : ''); ?>" placeholder="Option C text (optional)" style="padding-right: 40px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        <input type="file" accept="image/*" name="questions[<?php echo $qIdx; ?>][c_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                                        <?php
                                        if (!empty($q['c2'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="get_image.php?type=c&questionid=' . $q['questionid'] . '" alt="Option C Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="c2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        } elseif (!empty($q['c2_path'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="' . htmlspecialchars($q['c2_path']) . '" alt="Option C Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="c2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        }
                                        ?>
                                        
                                    </div>
                                </div>
                                <div class="option-row">
                                    <span class="option-letter">D</span>
                                    <div class="option-input">
                                        <div class="position-relative">
                                            <input type="text" class="form-control choice-d" name="questions[<?php echo $qIdx; ?>][d]" value="<?php echo isset($q['option_d']) ? htmlspecialchars($q['option_d']) : (isset($q['d']) ? htmlspecialchars($q['d']) : ''); ?>" placeholder="Option D text (optional)" style="padding-right: 40px;">
                                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        <input type="file" accept="image/*" name="questions[<?php echo $qIdx; ?>][d_img]" class="form-control form-control-sm mt-1" style="max-width:200px;">
                                        <?php
                                        if (!empty($q['d2'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="get_image.php?type=d&questionid=' . $q['questionid'] . '" alt="Option D Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="d2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        } elseif (!empty($q['d2_path'])) {
                                            echo '<div class="mt-1 position-relative d-inline-block">';
                                            echo '<img src="' . htmlspecialchars($q['d2_path']) . '" alt="Option D Image" style="max-width:200px; max-height:120px; border:1px solid #ccc; border-radius:4px;">';
                                            echo '<button type="button" class="btn btn-danger btn-sm delete-image-btn" data-question-idx="' . $qIdx . '" data-image-type="d2" style="position:absolute; top:5px; right:5px;"><i class="bi bi-trash"></i></button>';
                                            echo '</div>';
                                        }
                                        ?>
                                        
                                    </div>
                                </div>
                            </div>
                            <div class="correct-answer-group">
                                <label class="form-label">Correct Answer</label>
                                <div class="d-flex">
                                    <?php 
                                    $correct = '';
                                    if (isset($q['correct_answer'])) {
                                        $correct = strtolower($q['correct_answer']);
                                    } elseif (isset($q['correct_ans'])) {
                                        $correct = strtolower($q['correct_ans']);
                                    }
                                    ?>
                                    <div class="form-check correct-answer-option">
                                        <input class="form-check-input" type="radio" name="questions[<?php echo $qIdx; ?>][correct_ans]" value="a" <?php echo ($correct == 'a') ? 'checked' : ''; ?> required>
                                        <label class="form-check-label correct-answer-label">A</label>
                                    </div>
                                    <div class="form-check correct-answer-option">
                                        <input class="form-check-input" type="radio" name="questions[<?php echo $qIdx; ?>][correct_ans]" value="b" <?php echo ($correct == 'b') ? 'checked' : ''; ?> >
                                        <label class="form-check-label correct-answer-label">B</label>
                                    </div>
                                    <div class="form-check correct-answer-option">
                                        <input class="form-check-input" type="radio" name="questions[<?php echo $qIdx; ?>][correct_ans]" value="c" <?php echo ($correct == 'c') ? 'checked' : ''; ?> >
                                        <label class="form-check-label correct-answer-label">C</label>
                                    </div>
                                    <div class="form-check correct-answer-option">
                                        <input class="form-check-input" type="radio" name="questions[<?php echo $qIdx; ?>][correct_ans]" value="d" <?php echo ($correct == 'd') ? 'checked' : ''; ?> >
                                        <label class="form-check-label correct-answer-label">D</label>
                                    </div>
                                </div>
                            </div>
                            <!-- Topic and Points in same row -->
                            <div class="row mt-3">
                                <div class="col-md-8">
                                    <label for="questionTopic" class="form-label">Topic <span style="color:red">*</span></label>
                                    <select class="form-select" name="questions[<?php echo $qIdx; ?>][topic]" required>
                                        <option value="">-- Select Topic --</option>
                                        <?php foreach ($topics as $topic): ?>
                                        <option value="<?php echo $topic['topicid']; ?>" <?php echo ($q['topicid'] == $topic['topicid']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($topic['topic_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="questionPoints" class="form-label">Points <span style="color:red">*</span></label>
                                    <input type="number" class="form-control question-points" name="questions[<?php echo $qIdx; ?>][points]" value="<?php echo isset($q['points']) ? $q['points'] : '1'; ?>" min="0.5" max="100" step="0.5" required>
                                    <small class="form-text text-muted">Points for this question</small>
                                </div>
                            </div>
                            
                            <!-- Explanation field -->
                            <div class="mb-3">
                                <label class="form-label">Explanation</label>
                                <textarea class="form-control" name="questions[<?php echo $qIdx; ?>][explanation]" rows="5" placeholder="Provide an explanation for the correct answer (optional)"><?php echo isset($q['explanation']) ? htmlspecialchars($q['explanation']) : ''; ?></textarea>
                                <small class="form-text text-muted">Help students understand why this is the correct answer</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Hidden delete flags for images - placed outside questionsContainer to always be submitted -->
                    <?php foreach ($questions as $qIdx => $q): ?>
                    <input type="hidden" name="questions[<?php echo $qIdx; ?>][delete_question2]" value="0" class="delete-flag-question2" data-question-idx="<?php echo $qIdx; ?>">
                    <input type="hidden" name="questions[<?php echo $qIdx; ?>][delete_a2]" value="0" class="delete-flag-a2" data-question-idx="<?php echo $qIdx; ?>">
                    <input type="hidden" name="questions[<?php echo $qIdx; ?>][delete_b2]" value="0" class="delete-flag-b2" data-question-idx="<?php echo $qIdx; ?>">
                    <input type="hidden" name="questions[<?php echo $qIdx; ?>][delete_c2]" value="0" class="delete-flag-c2" data-question-idx="<?php echo $qIdx; ?>">
                    <input type="hidden" name="questions[<?php echo $qIdx; ?>][delete_d2]" value="0" class="delete-flag-d2" data-question-idx="<?php echo $qIdx; ?>">
                    <?php endforeach; ?>
                    
                    <!-- Pagination Controls -->
                    <div id="paginationControls" class="mb-4" style="display: none;">
                        <nav aria-label="Questions pagination">
                            <ul class="pagination justify-content-center">
                                <li class="page-item" id="prevPageItem">
                                    <button class="page-link" type="button" id="prevPageBtn" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </button>
                                </li>
                                <li class="page-item active" id="pageInfo">
                                    <span class="page-link" id="currentPageInfo">Page 1 of 1</span>
                                </li>
                                <li class="page-item" id="nextPageItem">
                                    <button class="page-link" type="button" id="nextPageBtn" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </button>
                                </li>
                            </ul>
                        </nav>
                        <div class="text-center mt-2">
                            <small class="text-muted" id="questionCountInfo">Showing questions 1-10 of 0</small>
                        </div>
                    </div>
                    
                    <div class="mb-3 d-flex align-items-center gap-3">
                        <label class="form-label mb-0">Add Question:</label>
                        <button type="button" class="btn btn-primary btn-sm" id="addNewBtn" style="background:#03324a; border-color:#03324a;">
                            <i class="bi bi-plus-circle"></i> New
                        </button>
                    </div>
                    <div class="d-flex justify-content-end mb-4">
                        <button type="submit" class="save-btn" style="background:#198754;">
                            Save Changes
                        </button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Templates for dynamic content -->
    <template id="questionBlockTemplate">
        <div class="question-block" data-question-index="0">
            <span class="question-number">1</span>
            <button type="button" class="remove-question" title="Remove question">
                <i class="bi bi-trash"></i>
            </button>
            <div class="mb-3">
                <label class="form-label">Question</label>
                <div class="position-relative">
                    <textarea class="form-control question-text" name="questions[0][question]" rows="3" placeholder="Enter question text" style="padding-right: 50px;"></textarea>
                    <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 5px; right: 5px; z-index: 10;">
                        <i class="bi bi-calculator"></i>
                    </button>
                </div>
                <div class="mt-2">
                    <label class="form-label">Question Image</label>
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
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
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
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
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
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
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
                            <button type="button" class="btn btn-sm btn-outline-primary math-helper-btn" title="Insert Math Formula" style="position: absolute; top: 50%; right: 5px; transform: translateY(-50%); z-index: 10; padding: 2px 6px;">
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
            
            <!-- Explanation field -->
            <div class="mb-3">
                <label class="form-label">Explanation</label>
                <textarea class="form-control question-explanation" name="questions[0][explanation]" rows="5" placeholder="Provide an explanation for the correct answer (optional)"></textarea>
                <small class="form-text text-muted">Help students understand why this is the correct answer</small>
            </div>
        </div>
    </template>

    <!-- Math Helper Modal -->
    <div class="modal fade" id="mathHelperModal" tabindex="-1" aria-labelledby="mathHelperModalLabel" aria-hidden="true" data-bs-backdrop="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 600px;">
            <div class="modal-content">
                <div class="modal-header" style="background: #03324a; color: white;">
                    <h5 class="modal-title" id="mathHelperModalLabel">
                        <i class="bi bi-calculator-fill me-2"></i>Insert Math Formula
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="padding: 20px;">
                    <div class="alert alert-info mb-3" style="font-size: 0.9rem; padding: 8px 12px;">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <strong>Instructions:</strong> Click the editor below and type your formula.
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Math Formula Editor</label>
                        <div id="mathFieldContainer"></div>
                        <small class="text-muted d-block mt-2">
                            <strong>Examples:</strong><br>
                            • Fractions: \frac{a}{b}<br>
                            • Powers: x^2, x^{10}<br>
                            • Roots: \sqrt{x}, \sqrt[3]{x}<br>
                            • Greek letters: \alpha, \beta, \gamma<br>
                            • Matrices: \begin{pmatrix}a & b\\c & d\end{pmatrix}<br>
                            • Arrays: \begin{array}{cc}1 & 2\\3 & 4\end{array}
                        </small>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 10px 20px;">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="insertMathBtn" style="background: #03324a; border: none;">
                        <i class="bi bi-check-circle me-1"></i>Insert Formula
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        /* Virtual keyboard styling - force to bottom */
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
            max-height: 300px !important;
            overflow-y: auto !important;
            transform: none !important;
        }
        
        /* Make math field container responsive */
        #mathFieldContainer math-field {
            width: 100%;
            min-height: 60px;
            font-size: 1.2em;
            padding: 10px;
            border: 2px solid #ced4da;
            border-radius: 6px;
        }
        
        /* Modal adjustments */
        .modal-backdrop {
            z-index: 1050 !important;
        }
        
        #mathHelperModal {
            z-index: 1055 !important;
        }
        
        #mathHelperModal .modal-dialog {
            margin-bottom: 320px !important;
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
    <!-- math-helper-mathlive.js not needed here, we have inline implementation -->
    <script>
        /**
         * Parse text content with LaTeX formulas and convert to contenteditable with math-field elements
         * Supports inline formulas ($...$) and display formulas ($$...$$) or \begin{...}\end{...}
         */
        function parseLatexToMathFields(text) {
            if (!text || text.trim() === '') return '';
            
            const fragments = [];
            let lastIndex = 0;
            
            // Pattern to match LaTeX formulas: $...$, $$...$$, or \begin{...}\end{...}
            const latexPattern = /\$\$([^\$]+)\$\$|\$([^\$]+)\$|\\begin\{([^}]+)\}([\s\S]*?)\\end\{\3\}/g;
            
            let match;
            while ((match = latexPattern.exec(text)) !== null) {
                // Add text before the match
                if (match.index > lastIndex) {
                    const textBefore = text.substring(lastIndex, match.index);
                    fragments.push(document.createTextNode(textBefore));
                }
                
                // Get the LaTeX content
                let latex = match[1] || match[2] || (match[3] && match[4] ? `\\begin{${match[3]}}${match[4]}\\end{${match[3]}}` : '');
                
                if (latex) {
                    // Create math-field element
                    const mf = document.createElement('math-field');
                    mf.value = latex.trim();
                    mf.setAttribute('read-only', '');
                    mf.style.display = 'inline-block';
                    mf.style.margin = '0 2px';
                    mf.style.fontSize = '1em';
                    mf.setAttribute('data-latex', latex.trim());
                    
                    // Make it selectable and deletable
                    mf.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const range = document.createRange();
                        range.selectNode(this);
                        const selection = window.getSelection();
                        selection.removeAllRanges();
                        selection.addRange(range);
                    });
                    
                    fragments.push(mf);
                }
                
                lastIndex = match.index + match[0].length;
            }
            
            // Add remaining text after last match
            if (lastIndex < text.length) {
                fragments.push(document.createTextNode(text.substring(lastIndex)));
            }
            
            return fragments;
        }
        
        /**
         * Convert input/textarea elements to contenteditable divs with rendered math
         */
        function convertToContentEditableWithMath(inputElement) {
            const text = inputElement.value || inputElement.textContent || '';
            
            // Create contenteditable div
            const div = document.createElement('div');
            div.contentEditable = 'true';
            div.className = inputElement.className;
            div.style.cssText = inputElement.style.cssText || 'min-height: 40px; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background: white;';
            
            // Store the input name for form submission
            const inputName = inputElement.name || inputElement.getAttribute('data-input-name');
            div.setAttribute('data-input-name', inputName);
            
            // Parse and render LaTeX formulas
            const fragments = parseLatexToMathFields(text);
            
            if (fragments.length > 0) {
                // Add all fragments to the div
                fragments.forEach(fragment => {
                    if (fragment instanceof Node) {
                        div.appendChild(fragment);
                    }
                });
            } else {
                // No LaTeX found, just add the text
                div.textContent = text;
            }
            
            // Replace the original input with the contenteditable div
            inputElement.parentNode.replaceChild(div, inputElement);
            
            return div;
        }
        
        /**
         * Initialize all existing question inputs to render LaTeX formulas
         */
        function initializeExistingQuestions() {
            // Wait for MathLive to be fully loaded
            if (typeof window.MathfieldElement === 'undefined') {
                setTimeout(initializeExistingQuestions, 100);
                return;
            }
            
            console.log('🔄 Initializing existing questions with LaTeX support...');
            
            // Process all question text areas
            document.querySelectorAll('.question-block .question-text').forEach(textarea => {
                const text = textarea.value.trim();
                if (text && (text.includes('$') || text.includes('\\begin{') || text.includes('\\end{'))) {
                    console.log('Converting question textarea to contenteditable:', textarea.name);
                    convertToContentEditableWithMath(textarea);
                }
            });
            
            // Process all choice inputs
            document.querySelectorAll('.question-block input[type="text"][class*="choice-"]').forEach(input => {
                const text = input.value.trim();
                if (text && (text.includes('$') || text.includes('\\begin{') || text.includes('\\end{'))) {
                    console.log('Converting choice input to contenteditable:', input.name);
                    convertToContentEditableWithMath(input);
                }
            });
            
            console.log('✅ Existing questions initialized with LaTeX support');
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize existing questions with LaTeX rendering
            initializeExistingQuestions();
            
            // Handle repeat question toggle
            const repeatQuestionSwitch = document.getElementById('repeatQuestionSwitch');
            const repeatQuestionLabel = document.getElementById('repeatQuestionLabel');
            
            if (repeatQuestionSwitch && repeatQuestionLabel) {
                repeatQuestionSwitch.addEventListener('change', function() {
                    if (this.checked) {
                        repeatQuestionLabel.textContent = 'On';
                        repeatQuestionLabel.style.color = '#198754';
                    } else {
                        repeatQuestionLabel.textContent = 'Off';
                        repeatQuestionLabel.style.color = '#6c757d';
                    }
                });
                
                // Set initial state based on checked attribute
                if (repeatQuestionSwitch.checked) {
                    repeatQuestionLabel.textContent = 'On';
                    repeatQuestionLabel.style.color = '#198754';
                }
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
            
            // Populate Visible to dropdown via AJAX
            function populateVisibleToDropdown() {
                const dropdownMenu = document.getElementById('visibleToDropdownMenu');
                const hiddenInput = document.getElementById('visibleToHidden');
                // Get groupid/usercourseid from hidden input or URL
                let groupid = null;
                const userCourseInput = document.querySelector('input[name="usercourseid"]');
                if (userCourseInput && userCourseInput.value) {
                    groupid = userCourseInput.value;
                } else {
                    // Try to get from URL
                    const urlParams = new URLSearchParams(window.location.search);
                    groupid = urlParams.get('ucid');
                }
                if (!groupid) return;
                fetch(`get_classlist_by_usercourse.php?groupid=${groupid}`)
                    .then(response => response.json())
                    .then(data => {
                        dropdownMenu.innerHTML = '';
                        // Add 'All Classes' option
                        const allLi = document.createElement('li');
                        allLi.style.padding = '8px 16px';
                        allLi.innerHTML = `<div class='d-flex justify-content-between align-items-center' style='width:100%'><span style='font-size:1rem;'>All Classes</span><input class='form-check-input ms-2' type='checkbox' value='all' id='visibleToAll' style='float:right;'></div>`;
                        dropdownMenu.appendChild(allLi);
                        if (data.success && Array.isArray(data.classlist)) {
                            data.classlist.forEach(cls => {
                                const li = document.createElement('li');
                                li.style.padding = '8px 16px';
                                li.innerHTML = `<div class='d-flex justify-content-between align-items-center' style='width:100%'><span style='font-size:1rem;'>${cls.class_name}</span><input class='form-check-input ms-2' type='checkbox' value='${cls.classid}' id='visibleTo_${cls.classid}' style='float:right;'></div>`;
                                dropdownMenu.appendChild(li);
                            });
                        }
                        // Set checked state from existing value
                        let selected = (hiddenInput.value || '').split(',').filter(Boolean);
                        const allCheckbox = document.getElementById('visibleToAll');
                        if (selected.includes('all')) {
                            allCheckbox.checked = true;
                            dropdownMenu.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                                if (cb.value !== 'all') { cb.checked = false; cb.disabled = true; }
                            });
                        } else {
                            dropdownMenu.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                                if (selected.includes(cb.value)) { cb.checked = true; }
                            });
                        }
                        // Checkbox logic
                        dropdownMenu.addEventListener('change', function(e) {
                            const allCheckbox = document.getElementById('visibleToAll');
                            const checkboxes = dropdownMenu.querySelectorAll('input[type="checkbox"]');
                            let selected = [];
                            if (e.target.value === 'all') {
                                if (allCheckbox.checked) {
                                    checkboxes.forEach(cb => { if (cb.value !== 'all') { cb.checked = false; cb.disabled = true; } });
                                    selected = ['all'];
                                } else {
                                    checkboxes.forEach(cb => { if (cb.value !== 'all') cb.disabled = false; });
                                    selected = [];
                                }
                            } else {
                                if (e.target.checked) {
                                    allCheckbox.checked = false;
                                    allCheckbox.disabled = false;
                                }
                                let anyChecked = false;
                                checkboxes.forEach(cb => {
                                    if (cb.checked && cb.value !== 'all') {
                                        selected.push(cb.value);
                                        anyChecked = true;
                                    }
                                });
                                if (!anyChecked) {
                                    allCheckbox.checked = false;
                                    allCheckbox.disabled = false;
                                }
                            }
                            if (allCheckbox.checked) {
                                selected = ['all'];
                            }
                            hiddenInput.value = selected.join(',');
                        });
                    });
            }
            populateVisibleToDropdown();
            // Only keep logic for adding/removing questions and saving changes
            var questionTemplate = document.getElementById('questionBlockTemplate');
            var questionsContainer = document.getElementById('questionsContainer');
            var questionCounter = questionsContainer.querySelectorAll('.question-block').length;

            // Pagination variables
            const questionsPerPage = 10;
            let currentPage = 1;
            let totalQuestions = questionCounter;

            // Pagination functionality
            function updatePagination() {
                const questionBlocks = questionsContainer.querySelectorAll('.question-block');
                totalQuestions = questionBlocks.length;
                const totalPages = Math.ceil(totalQuestions / questionsPerPage);
                
                // Show/hide pagination controls
                const paginationControls = document.getElementById('paginationControls');
                if (totalQuestions > questionsPerPage) {
                    paginationControls.style.display = 'block';
                } else {
                    paginationControls.style.display = 'none';
                    currentPage = 1;
                }
                
                // Update pagination info
                document.getElementById('currentPageInfo').textContent = `Page ${currentPage} of ${totalPages}`;
                
                // Update question count info
                const startQuestion = ((currentPage - 1) * questionsPerPage) + 1;
                const endQuestion = Math.min(currentPage * questionsPerPage, totalQuestions);
                document.getElementById('questionCountInfo').textContent = 
                    `Showing questions ${startQuestion}-${endQuestion} of ${totalQuestions}`;
                
                // Enable/disable prev/next buttons
                document.getElementById('prevPageItem').classList.toggle('disabled', currentPage === 1);
                document.getElementById('nextPageItem').classList.toggle('disabled', currentPage === totalPages);
                
                // Show/hide questions based on current page
                questionBlocks.forEach((block, index) => {
                    const questionPage = Math.floor(index / questionsPerPage) + 1;
                    if (questionPage === currentPage) {
                        block.style.display = 'block';
                    } else {
                        block.style.display = 'none';
                    }
                });
            }

            // Pagination event listeners
            document.getElementById('prevPageBtn').addEventListener('click', function() {
                if (currentPage > 1) {
                    currentPage--;
                    updatePagination();
                }
            });

            document.getElementById('nextPageBtn').addEventListener('click', function() {
                const totalPages = Math.ceil(totalQuestions / questionsPerPage);
                if (currentPage < totalPages) {
                    currentPage++;
                    updatePagination();
                }
            });

            // Initial pagination setup
            updatePagination();

            // Attach remove handler to all existing question blocks
            var initialRemoveBtns = document.querySelectorAll('.remove-question');
            initialRemoveBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    removeQuestion(btn.closest('.question-block'));
                });
            });

            // Handle exam form submission with SweetAlert
            var editExamForm = document.getElementById('editExamForm');
            if (editExamForm) {
                editExamForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    // Validate that all questions have a topic selected
                    var allTopicsValid = true;
                    var questionBlocks = document.querySelectorAll('.question-block');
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
                            text: 'Please select a topic for every question before saving.'
                        });
                        return;
                    }
                    // --- Console log all values before submit ---
                    var examTitle = document.getElementById('examTitle').value;
                    var examStatus = document.getElementById('examStatus').value;
                    var examDurationHours = document.getElementById('examDurationHours').value;
                    var examDurationMinutes = document.getElementById('examDurationMinutes').value;
                    console.log('Exam Title:', examTitle);
                    console.log('Exam Status:', examStatus);
                    console.log('Exam Duration:', examDurationHours + ':' + examDurationMinutes);
                    var questionsLog = [];
                    questionBlocks.forEach(function(block, idx) {
                        // Handle both contenteditable divs and regular inputs/textareas
                        var questionTextEl = block.querySelector('.question-text, div[data-input-name*="question"]');
                        var questionText = questionTextEl ? (questionTextEl.value || questionTextEl.textContent || '') : '';
                        
                        var explanationEl = block.querySelector('textarea[name^="questions"][name$="[explanation]"]');
                        var explanation = explanationEl ? explanationEl.value : '';
                        
                        var optionAEl = block.querySelector('.choice-a, div[data-input-name*="[a]"]');
                        var optionA = optionAEl ? (optionAEl.value || optionAEl.textContent || '') : '';
                        
                        var optionBEl = block.querySelector('.choice-b, div[data-input-name*="[b]"]');
                        var optionB = optionBEl ? (optionBEl.value || optionBEl.textContent || '') : '';
                        
                        var optionCEl = block.querySelector('.choice-c, div[data-input-name*="[c]"]');
                        var optionC = optionCEl ? (optionCEl.value || optionCEl.textContent || '') : '';
                        
                        var optionDEl = block.querySelector('.choice-d, div[data-input-name*="[d]"]');
                        var optionD = optionDEl ? (optionDEl.value || optionDEl.textContent || '') : '';
                        
                        var correctAns = block.querySelector('input[type="radio"][name^="questions"][name$="[correct_ans]"]:checked');
                        var correctAnsVal = correctAns ? correctAns.value : '';
                        var topicSelect = block.querySelector('select[name^="questions"][name$="[topic]"]');
                        var topicVal = topicSelect ? topicSelect.value : '';
                        // Log which file inputs have files selected
                        var fileInputs = block.querySelectorAll('input[type="file"]');
                        var fileStatus = {};
                        fileInputs.forEach(function(input) {
                            fileStatus[input.name] = input.files && input.files.length > 0 ? input.files[0].name : null;
                        });
                        console.log('Question', idx + 1, 'file inputs:', fileStatus);
                        questionsLog.push({
                            question: questionText,
                            explanation: explanation,
                            a: optionA,
                            b: optionB,
                            c: optionC,
                            d: optionD,
                            correct_ans: correctAnsVal,
                            topic: topicVal,
                            files: fileStatus
                        });
                    });
                    console.log('Questions:', questionsLog);
                    // --- End console log ---
                    
                    // ===== SYNC CONTENTEDITABLE VALUES BACK TO INPUTS =====
                    // MathLive converts inputs to contenteditable divs, which don't submit with FormData
                    // We need to sync the contenteditable values back to the original inputs
                    console.log('🔄 Syncing contenteditable values back to inputs...');
                    
                    // First, remove any existing hidden inputs that were created by previous syncs
                    // to avoid stale data
                    const existingHiddenInputs = editExamForm.querySelectorAll('input[type="hidden"][name^="questions"]');
                    existingHiddenInputs.forEach(input => {
                        // Only remove if it's not the questionid or other essential fields
                        if (!input.name.includes('[questionid]')) {
                            input.remove();
                        }
                    });
                    
                    // Find all math-field elements in question blocks
                    const allMathFields = document.querySelectorAll('.question-block math-field');
                    console.log(`Found ${allMathFields.length} math-field elements`);
                    
                    allMathFields.forEach((mathField, index) => {
                        // Get the value from the math-field
                        const mathFieldValue = mathField.value || '';
                        console.log(`Math-field ${index}:`, mathFieldValue);
                        
                        // Find the original input/textarea that this math-field replaced
                        // MathLive typically wraps the original element or stores reference to it
                        const parentElement = mathField.parentElement;
                        
                        // Look for the original input/textarea nearby
                        let originalInput = parentElement.querySelector('input[type="text"]');
                        if (!originalInput) {
                            originalInput = parentElement.querySelector('textarea');
                        }
                        
                        // If we found the original input, sync the value
                        if (originalInput) {
                            console.log(`Syncing to ${originalInput.name}:`, mathFieldValue);
                            originalInput.value = mathFieldValue;
                        }
                    });
                    
                    // Also check for any contenteditable divs that might have been created
                    const allContentEditables = document.querySelectorAll('.question-block [contenteditable="true"]');
                    console.log(`Found ${allContentEditables.length} contenteditable elements`);
                    
                    allContentEditables.forEach((contentEditable, index) => {
                        const inputName = contentEditable.getAttribute('data-input-name');
                        console.log(`Processing ContentEditable ${index}:`, {
                            inputName: inputName,
                            innerHTML: contentEditable.innerHTML,
                            childNodes: contentEditable.childNodes.length
                        });
                        
                        if (!inputName || inputName === 'undefined' || inputName === 'null') {
                            console.log(`⚠️ ContentEditable ${index}: Invalid data-input-name (${inputName}), skipping`);
                            return;
                        }
                        
                        // Get the text and LaTeX content from the div
                        let combinedValue = '';
                        
                        // Process all child nodes to extract text and LaTeX
                        Array.from(contentEditable.childNodes).forEach(node => {
                            if (node.nodeType === Node.TEXT_NODE) {
                                // Add all text content, including whitespace
                                const text = node.textContent;
                                if (text) {
                                    combinedValue += text;
                                }
                            } else if (node.nodeType === Node.ELEMENT_NODE) {
                                if (node.tagName === 'MATH-FIELD') {
                                    // Get LaTeX from math-field element
                                    let latex = node.value || node.getAttribute('data-latex');
                                    console.log(`Extracting from math-field:`, latex);
                                    
                                    if (latex) {
                                        // Wrap LaTeX with delimiters for proper re-rendering
                                        // Check if it's a block-level formula (matrix, array, etc.)
                                        if (latex.includes('\\begin{') && latex.includes('\\end{')) {
                                            // Keep block formulas as-is (they already have delimiters)
                                            combinedValue += latex;
                                        } else {
                                            // Wrap inline formulas with $ delimiters
                                            combinedValue += '$' + latex + '$';
                                        }
                                    }
                                } else if (node.tagName === 'BR') {
                                    // Handle line breaks
                                    combinedValue += '\n';
                                } else if (node.tagName === 'SPAN' && node.id && node.id.startsWith('math-')) {
                                    // Skip MathLive internal spans
                                    return;
                                } else {
                                    // For other elements, get their text content recursively
                                    const text = node.textContent;
                                    if (text && !text.includes('math-')) {
                                        combinedValue += text;
                                    }
                                }
                            }
                        });
                        
                        // If empty after extraction, use textContent as fallback
                        if (!combinedValue || combinedValue.trim() === '') {
                            combinedValue = contentEditable.textContent || '';
                            console.log(`Using textContent fallback for ${inputName}:`, combinedValue);
                        }
                        
                        console.log(`ContentEditable ${index} (${inputName}) final value:`, combinedValue);
                        
                        // Find the original hidden element (textarea/input that was hidden by renderLatexInElement)
                        const originalElement = editExamForm.querySelector(`[name="${inputName}"][data-hidden-by-latex="true"]`);
                        
                        if (originalElement) {
                            // Update the original hidden element's value
                            originalElement.value = combinedValue;
                            console.log(`✓ Updated original hidden element ${inputName} with value (${combinedValue.length} chars):`, combinedValue.substring(0, 100));
                        } else {
                            // Fallback: Create new hidden input if original not found
                            console.warn(`⚠️ Original element not found for ${inputName}, creating new hidden input`);
                            
                            // Remove any existing hidden inputs with this name
                            const existingHiddenInputs = editExamForm.querySelectorAll(`input[type="hidden"][name="${inputName}"]`);
                            existingHiddenInputs.forEach(el => {
                                console.log(`Removing existing hidden input: ${el.name}`);
                                el.remove();
                            });
                            
                            // Create new hidden input with the extracted value
                            const hiddenInput = document.createElement('input');
                            hiddenInput.type = 'hidden';
                            hiddenInput.name = inputName;
                            hiddenInput.value = combinedValue;
                            editExamForm.appendChild(hiddenInput);
                            console.log(`✓ Created new hidden input for ${inputName} with value (${combinedValue.length} chars):`, combinedValue.substring(0, 100));
                        }
                    });
                    
                    console.log('✅ Sync complete');
                    // ===== END SYNC =====
                    
                    // Log all form data being sent for debugging
                    var formData = new FormData(editExamForm);
                    
                    // Add images to delete as JSON string
                    if (window.imagesToDelete && window.imagesToDelete.length > 0) {
                        formData.append('images_to_delete', JSON.stringify(window.imagesToDelete));
                        console.log('🗑️ Images to delete:', window.imagesToDelete);
                    }
                    
                    console.log('📤 Form data being sent:');
                    
                    fetch('update_exam.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: data.message
                            }).then(() => {
                                // Use userCourseId if present for redirect
                                var userCourseId = document.querySelector('input[name="usercourseid"]');
                                var redirectUrl = '../view_exam/Admin_Exams.php';
                                if (userCourseId && userCourseId.value) {
                                    redirectUrl += '?ucid=' + encodeURIComponent(userCourseId.value);
                                }
                                window.location.href = redirectUrl;
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    })
                    .catch(err => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An unexpected error occurred.'
                        });
                    });
                });
            }
            // Function to add a new (blank) question block
            function addNewQuestion() {
                const template = questionTemplate.content.cloneNode(true);
                const newQuestionBlock = template.querySelector('.question-block');
                questionCounter++;
                
                // Set data attribute for pagination
                newQuestionBlock.setAttribute('data-question-index', questionCounter - 1);
                
                newQuestionBlock.querySelector('.question-number').textContent = questionCounter;
                const inputs = newQuestionBlock.querySelectorAll('input, textarea, select');
                inputs.forEach(input => {
                    if (input.name) {
                        input.name = input.name.replace(/\[\d+\]/, `[${questionCounter - 1}]`);
                    }
                });
                const radioInputs = newQuestionBlock.querySelectorAll('input[type="radio"]');
                radioInputs.forEach(radio => {
                    radio.name = `questions[${questionCounter - 1}][correct_ans]`;
                });
                const removeBtn = newQuestionBlock.querySelector('.remove-question');
                removeBtn.addEventListener('click', function() {
                    removeQuestion(newQuestionBlock);
                });
                questionsContainer.appendChild(newQuestionBlock);
                
                // Update pagination and navigate to the page with the new question
                updatePagination();
                const newQuestionPage = Math.ceil(questionCounter / questionsPerPage);
                if (newQuestionPage !== currentPage) {
                    currentPage = newQuestionPage;
                    updatePagination();
                }
                
                newQuestionBlock.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    newQuestionBlock.querySelector('.question-text').focus();
                }, 300);
            }
            var addNewBtn = document.getElementById('addNewBtn');
            if (addNewBtn) {
                addNewBtn.addEventListener('click', addNewQuestion);
            }
            function removeQuestion(questionBlock) {
                Swal.fire({
                    title: 'Remove Question?',
                    text: 'Are you sure you want to remove this question?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, remove it'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // If this question block has a questionid, add a hidden input to mark for deletion
                        var qidInput = questionBlock.querySelector('input[name$="[questionid]"]');
                        if (qidInput && qidInput.value) {
                            var deleteInput = document.createElement('input');
                            deleteInput.type = 'hidden';
                            deleteInput.name = 'delete_questions[]';
                            deleteInput.value = qidInput.value;
                            // Add to the form
                            var form = document.getElementById('editExamForm');
                            form.appendChild(deleteInput);
                        }
                        questionBlock.remove();
                        renumberQuestions();
                        updatePagination();
                        
                        // If current page is empty, go to previous page
                        const totalPages = Math.ceil(totalQuestions / questionsPerPage);
                        if (currentPage > totalPages && totalPages > 0) {
                            currentPage = totalPages;
                            updatePagination();
                        }
                    }
                });
            }
            function renumberQuestions() {
                const questionBlocks = questionsContainer.querySelectorAll('.question-block');
                questionCounter = questionBlocks.length;
                totalQuestions = questionCounter;
                questionBlocks.forEach((block, index) => {
                    // Update data attribute for pagination
                    block.setAttribute('data-question-index', index);
                    
                    block.querySelector('.question-number').textContent = index + 1;
                    const inputs = block.querySelectorAll('input, textarea, select');
                    inputs.forEach(input => {
                        if (input.name) {
                            input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
                        }
                    });
                    const radioInputs = block.querySelectorAll('input[type="radio"]');
                    radioInputs.forEach(radio => {
                        radio.name = `questions[${index}][correct_ans]`;
                    });
                });
            }
            
            // ===== RENDER LATEX IN INPUTS ON PAGE LOAD =====
            function renderLatexInInputs() {
                console.log('🎨 Rendering LaTeX in existing inputs...');
                
                // Wait for MathLive to be available
                const checkMathLive = setInterval(() => {
                    if (typeof MathfieldElement !== 'undefined') {
                        clearInterval(checkMathLive);
                        
                        // Process all question textareas
                        document.querySelectorAll('.question-text').forEach(textarea => {
                            const content = textarea.value || textarea.textContent;
                            if (content && (content.includes('\\') || content.includes('$'))) {
                                renderLatexInElement(textarea, content);
                            }
                        });
                        
                        // Process all choice inputs
                        document.querySelectorAll('.choice-a, .choice-b, .choice-c, .choice-d').forEach(input => {
                            const content = input.value;
                            if (content && (content.includes('\\') || content.includes('$'))) {
                                renderLatexInElement(input, content);
                            }
                        });
                        
                        console.log('✅ LaTeX rendering complete');
                    }
                }, 100);
            }
            
            function renderLatexInElement(element, content) {
                // Create a contenteditable div
                const div = document.createElement('div');
                div.contentEditable = 'true';
                div.className = element.className;
                div.style.cssText = element.style.cssText;
                if (!div.style.minHeight) div.style.minHeight = '40px';
                if (!div.style.padding) div.style.padding = '8px';
                if (!div.style.border) div.style.border = '1px solid #ced4da';
                if (!div.style.borderRadius) div.style.borderRadius = '4px';
                if (!div.style.background) div.style.background = 'white';
                
                // Get element name and validate it
                const elementName = element.name || element.getAttribute('name');
                if (!elementName) {
                    console.error('⚠️ Element has no name attribute:', element);
                }
                div.setAttribute('data-input-name', elementName);
                div.setAttribute('data-original-value', content); // Store original for debugging
                
                // Parse and render LaTeX patterns
                const renderedContent = parseAndRenderLatex(content);
                div.innerHTML = renderedContent;
                
                // IMPORTANT: Hide the original element instead of removing it
                // This ensures the form still has the field, but we'll update it via sync
                element.style.display = 'none';
                element.setAttribute('data-hidden-by-latex', 'true');
                
                // Insert the contenteditable div after the original element
                element.parentNode.insertBefore(div, element.nextSibling);
                
                console.log(`✓ Rendered LaTeX for ${elementName}, original element hidden`);
            }
            
            function parseAndRenderLatex(text) {
                let result = text;
                
                // Pattern 1: \begin{...}...\end{...} blocks (matrices, arrays, etc.) - FIRST to avoid conflicts
                result = result.replace(/(\\begin\{[^}]+\}[\s\S]*?\\end\{[^}]+\})/g, (match) => {
                    return createMathFieldHTML(match);
                });
                
                // Pattern 2: Display math $$...$$
                result = result.replace(/\$\$([^$]+)\$\$/g, (match, latex) => {
                    return createMathFieldHTML(latex);
                });
                
                // Pattern 3: Display math \[...\]
                result = result.replace(/\\\[([^\]]+)\\\]/g, (match, latex) => {
                    return createMathFieldHTML(latex);
                });
                
                // Pattern 4: Inline math $...$
                result = result.replace(/\$([^$]+)\$/g, (match, latex) => {
                    return createMathFieldHTML(latex);
                });
                
                // Pattern 5: Inline math \(...\)
                result = result.replace(/\\\(([^)]+)\\\)/g, (match, latex) => {
                    return createMathFieldHTML(latex);
                });
                
                return result;
            }
            
            function createMathFieldHTML(latex) {
                const id = 'mf-' + Math.random().toString(36).substr(2, 9);
                // Use a placeholder span that will be replaced with math-field after DOM insertion
                setTimeout(() => {
                    const placeholder = document.getElementById(id);
                    if (placeholder) {
                        const mf = document.createElement('math-field');
                        mf.value = latex;
                        mf.setAttribute('read-only', '');
                        mf.style.display = 'inline-block';
                        mf.style.margin = '0 2px';
                        mf.style.fontSize = '1em';
                        mf.style.cursor = 'pointer';
                        mf.setAttribute('data-latex', latex);
                        mf.classList.add('deletable-formula');
                        
                        // Make it selectable and deletable
                        mf.addEventListener('click', function(e) {
                            e.stopPropagation();
                            // Select the math-field when clicked
                            const range = document.createRange();
                            range.selectNode(this);
                            const selection = window.getSelection();
                            selection.removeAllRanges();
                            selection.addRange(range);
                        });
                        
                        placeholder.replaceWith(mf);
                    }
                }, 0);
                // Return an invisible placeholder that will be replaced immediately
                return `<span id="${id}" data-latex="${latex.replace(/"/g, '&quot;')}" style="visibility:hidden;">Loading...</span>`;
            }
            
            // Add keyboard handler for deletable formulas in contenteditable divs
            function setupContentEditableKeyboardHandlers() {
                document.querySelectorAll('[contenteditable="true"]').forEach(contentEditable => {
                    contentEditable.addEventListener('keydown', function(e) {
                        const selection = window.getSelection();
                        if (!selection.rangeCount) return;
                        
                        const range = selection.getRangeAt(0);
                        
                        // Handle Backspace
                        if (e.key === 'Backspace') {
                            // Check if we're right after a math-field
                            if (range.collapsed && range.startOffset > 0) {
                                const nodeBeforeCursor = range.startContainer;
                                
                                // If cursor is in a text node, check previous sibling
                                if (nodeBeforeCursor.nodeType === Node.TEXT_NODE && range.startOffset === 0) {
                                    const prevSibling = nodeBeforeCursor.previousSibling;
                                    if (prevSibling && prevSibling.tagName === 'MATH-FIELD') {
                                        e.preventDefault();
                                        prevSibling.remove();
                                        return;
                                    }
                                }
                                
                                // If cursor is in an element, check child before cursor
                                if (nodeBeforeCursor.nodeType === Node.ELEMENT_NODE) {
                                    const childBeforeCursor = nodeBeforeCursor.childNodes[range.startOffset - 1];
                                    if (childBeforeCursor && childBeforeCursor.tagName === 'MATH-FIELD') {
                                        e.preventDefault();
                                        childBeforeCursor.remove();
                                        return;
                                    }
                                }
                            }
                            
                            // Check if a math-field is selected
                            if (!range.collapsed) {
                                const container = range.commonAncestorContainer;
                                if (container.nodeType === Node.ELEMENT_NODE) {
                                    const mathFields = container.querySelectorAll('math-field');
                                    mathFields.forEach(mf => {
                                        if (selection.containsNode(mf, true)) {
                                            mf.remove();
                                        }
                                    });
                                }
                            }
                        }
                        
                        // Handle Delete key
                        if (e.key === 'Delete') {
                            // Check if we're right before a math-field
                            if (range.collapsed) {
                                const nodeAfterCursor = range.startContainer;
                                
                                // If cursor is in a text node at the end, check next sibling
                                if (nodeAfterCursor.nodeType === Node.TEXT_NODE && 
                                    range.startOffset === nodeAfterCursor.textContent.length) {
                                    const nextSibling = nodeAfterCursor.nextSibling;
                                    if (nextSibling && nextSibling.tagName === 'MATH-FIELD') {
                                        e.preventDefault();
                                        nextSibling.remove();
                                        return;
                                    }
                                }
                                
                                // If cursor is in an element, check child after cursor
                                if (nodeAfterCursor.nodeType === Node.ELEMENT_NODE) {
                                    const childAfterCursor = nodeAfterCursor.childNodes[range.startOffset];
                                    if (childAfterCursor && childAfterCursor.tagName === 'MATH-FIELD') {
                                        e.preventDefault();
                                        childAfterCursor.remove();
                                        return;
                                    }
                                }
                            }
                            
                            // Check if a math-field is selected
                            if (!range.collapsed) {
                                const container = range.commonAncestorContainer;
                                if (container.nodeType === Node.ELEMENT_NODE) {
                                    const mathFields = container.querySelectorAll('math-field');
                                    mathFields.forEach(mf => {
                                        if (selection.containsNode(mf, true)) {
                                            mf.remove();
                                        }
                                    });
                                }
                            }
                        }
                    });
                });
            }
            
            // Call renderLatexInInputs after page loads
            setTimeout(() => {
                renderLatexInInputs();
                setupContentEditableKeyboardHandlers();
            }, 500);
            
            // ===== MATH HELPER MODAL FUNCTIONALITY =====
            let currentMathInput = null;
            let mathHelperModal = null;
            let mathFieldEditor = null;
            
            // Wait for MathLive and Bootstrap to load
            setTimeout(() => {
                // Initialize modal
                const modalElement = document.getElementById('mathHelperModal');
                if (modalElement) {
                    mathHelperModal = new bootstrap.Modal(modalElement);
                }
                
                // Create math-field editor in container
                const container = document.getElementById('mathFieldContainer');
                if (container && typeof MathfieldElement !== 'undefined') {
                    // Clear any existing content first
                    container.innerHTML = '';
                    
                    mathFieldEditor = document.createElement('math-field');
                    mathFieldEditor.style.width = '100%';
                    mathFieldEditor.style.fontSize = '1.5em';
                    mathFieldEditor.style.padding = '15px';
                    mathFieldEditor.style.border = '2px solid #ced4da';
                    mathFieldEditor.style.borderRadius = '6px';
                    mathFieldEditor.style.minHeight = '60px';
                    mathFieldEditor.setAttribute('virtual-keyboard-mode', 'manual');
                    container.appendChild(mathFieldEditor);
                    
                    // Show keyboard when focused
                    mathFieldEditor.addEventListener('focus', () => {
                        if (window.mathVirtualKeyboard) {
                            window.mathVirtualKeyboard.show();
                        }
                    });
                }
            }, 1000);
            
            // Math helper button click handler
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('math-helper-btn') || e.target.closest('.math-helper-btn')) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const btn = e.target.classList.contains('math-helper-btn') ? e.target : e.target.closest('.math-helper-btn');
                    const questionBlock = btn.closest('.question-block');
                    
                    if (!questionBlock) return;
                    
                    // Find the contenteditable div or input/textarea
                    let targetElement = null;
                    
                    // Check if button is in question area
                    const questionArea = btn.closest('.mb-3');
                    if (questionArea) {
                        // PRIORITY: Look for visible contenteditable div first (for LaTeX-rendered fields)
                        targetElement = questionArea.querySelector('div[contenteditable="true"]:not([style*="display: none"])');
                        // Fallback to textarea/input if no contenteditable found
                        if (!targetElement) {
                            targetElement = questionArea.querySelector('.question-text, textarea');
                        }
                    } 
                    // Check if button is in option area
                    else {
                        const optionDiv = btn.closest('.option-input');
                        if (optionDiv) {
                            // PRIORITY: Look for visible contenteditable div first
                            targetElement = optionDiv.querySelector('div[contenteditable="true"]:not([style*="display: none"])');
                            // Fallback to input if no contenteditable found
                            if (!targetElement) {
                                targetElement = optionDiv.querySelector('input[type="text"]');
                            }
                        }
                    }
                    
                    if (targetElement && mathHelperModal) {
                        console.log('Opening math helper for:', targetElement);
                        currentMathInput = targetElement;
                        
                        // Save cursor position before opening modal
                        targetElement.focus();
                        if (targetElement.getAttribute('contenteditable') === 'true') {
                            const selection = window.getSelection();
                            if (selection.rangeCount > 0) {
                                window.savedRange = selection.getRangeAt(0).cloneRange();
                                console.log('Saved cursor position in contenteditable');
                            }
                        } else if (targetElement.selectionStart !== undefined) {
                            window.savedCursorPos = targetElement.selectionStart;
                            console.log('Saved cursor position:', window.savedCursorPos);
                        }
                        
                        // Clear the math field
                        if (mathFieldEditor) {
                            mathFieldEditor.value = '';
                        }
                        
                        // Show modal
                        mathHelperModal.show();
                        
                        // Focus on math field after modal opens
                        setTimeout(() => {
                            if (mathFieldEditor) {
                                mathFieldEditor.focus();
                                if (window.mathVirtualKeyboard) {
                                    window.mathVirtualKeyboard.show();
                                }
                            }
                        }, 300);
                    }
                }
            }, true);
            
            // Insert formula button handler
            document.getElementById('insertMathBtn').addEventListener('click', function() {
                if (!currentMathInput || !mathFieldEditor) return;
                
                // Give MathLive a moment to commit the value
                setTimeout(() => {
                    const latex = mathFieldEditor.value.trim();
                    if (!latex || latex === '') {
                        alert('Please enter a formula');
                        return;
                    }
                    
                    insertFormulaToInput(latex);
                }, 50);
            });
            
            function insertFormulaToInput(latex) {
                
                // Create a read-only math-field element that acts like an atomic unit
                const mf = document.createElement('math-field');
                mf.value = latex;
                mf.setAttribute('read-only', '');
                mf.style.display = 'inline-block';
                mf.style.margin = '0 2px';
                mf.style.fontSize = '1em';
                mf.style.cursor = 'pointer';
                mf.setAttribute('data-latex', latex);
                
                // Make it selectable and deletable
                mf.addEventListener('click', function(e) {
                    e.stopPropagation();
                    // Select the math-field when clicked
                    const range = document.createRange();
                    range.selectNode(this);
                    const selection = window.getSelection();
                    selection.removeAllRanges();
                    selection.addRange(range);
                });
                
                // Close modal first
                mathHelperModal.hide();
                
                // Hide keyboard
                if (window.mathVirtualKeyboard) {
                    window.mathVirtualKeyboard.hide();
                }
                
                // Wait for modal to close, then insert
                setTimeout(() => {
                    // Insert into the target element
                    if (currentMathInput.getAttribute('contenteditable') === 'true') {
                        // For contenteditable divs - insert math-field directly
                        currentMathInput.focus();
                        
                        const selection = window.getSelection();
                        let range;
                        
                        // Use saved range if available
                        if (window.savedRange && currentMathInput.contains(window.savedRange.commonAncestorContainer)) {
                            range = window.savedRange;
                            selection.removeAllRanges();
                            selection.addRange(range);
                        } else if (selection.rangeCount > 0 && currentMathInput.contains(selection.anchorNode)) {
                            range = selection.getRangeAt(0);
                        } else {
                            // Fallback: append at end
                            range = document.createRange();
                            range.selectNodeContents(currentMathInput);
                            range.collapse(false);
                        }
                        
                        // Insert the math-field element at cursor position
                        range.deleteContents();
                        range.insertNode(mf);
                        
                        // Add space after
                        const space = document.createTextNode('\u00A0');
                        range.setStartAfter(mf);
                        range.insertNode(space);
                        
                        // Move cursor after the space
                        range.setStartAfter(space);
                        range.collapse(true);
                        selection.removeAllRanges();
                        selection.addRange(range);
                        
                        // Clear saved range
                        window.savedRange = null;
                    } else {
                        // For regular inputs/textareas - convert to contenteditable first
                        const div = document.createElement('div');
                        div.contentEditable = 'true';
                        div.className = currentMathInput.className;
                        div.style.cssText = currentMathInput.style.cssText || 'min-height: 40px; padding: 8px; border: 1px solid #ced4da; border-radius: 4px; background: white;';
                        // Get the input name - check both name attribute and data-input-name if element was already converted
                        const inputName = currentMathInput.name || currentMathInput.getAttribute('data-input-name');
                        div.setAttribute('data-input-name', inputName);
                        div.innerHTML = currentMathInput.value || currentMathInput.textContent || '';
                        
                        // Replace input with div
                        currentMathInput.parentNode.replaceChild(div, currentMathInput);
                        currentMathInput = div;
                        
                        // Now insert the math-field
                        div.focus();
                        const selection = window.getSelection();
                        const range = document.createRange();
                        range.selectNodeContents(div);
                        range.collapse(false);
                        
                        range.insertNode(mf);
                        
                        const space = document.createTextNode('\u00A0');
                        range.setStartAfter(mf);
                        range.insertNode(space);
                        
                        range.setStartAfter(space);
                        range.collapse(true);
                        selection.removeAllRanges();
                        selection.addRange(range);
                    }
                    
                    // Ensure focus remains
                    currentMathInput.focus();
                }, 200);
            }
        });
        
        // Track images to delete - simple array approach
        window.imagesToDelete = [];
        
        // Handle delete image buttons
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('delete-image-btn') || e.target.closest('.delete-image-btn')) {
                e.preventDefault();
                const btn = e.target.classList.contains('delete-image-btn') ? e.target : e.target.closest('.delete-image-btn');
                const imageType = btn.getAttribute('data-image-type');
                const questionIdx = btn.getAttribute('data-question-idx');
                
                // Confirm deletion with SweetAlert
                Swal.fire({
                    title: 'Delete Image?',
                    text: 'Are you sure you want to delete this image? This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Add to deletion list
                        window.imagesToDelete.push({
                            questionIdx: questionIdx,
                            imageType: imageType
                        });
                        
                        console.log('✓ Image marked for deletion:', imageType, 'Question:', questionIdx);
                        console.log('Current deletion list:', window.imagesToDelete);
                        
                        // Find the image container
                        const imageContainer = btn.closest('.position-relative');
                        
                        // Hide the image and button
                        const img = imageContainer.querySelector('img');
                        const deleteBtn = imageContainer.querySelector('.delete-image-btn');
                        if (img) img.style.display = 'none';
                        if (deleteBtn) deleteBtn.style.display = 'none';
                        
                        // Add a visual indicator
                        const deletedIndicator = document.createElement('div');
                        deletedIndicator.className = 'text-danger small';
                        deletedIndicator.innerHTML = '<i class="bi bi-trash"></i> Image marked for deletion';
                        imageContainer.appendChild(deletedIndicator);
                        
                        Swal.fire({
                            title: 'Marked for Deletion',
                            text: 'Image will be deleted when you save the exam.',
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                });
            }
        });
    </script>
</body>
</html>