
<?php
/*
 * Exam Result Page - AI-Powered Analysis
 * 
 * This page displays exam results with AI-generated recommendations from predict_exam.py
 * The Python script analyzes student performance using official MPS (Mean Percentage Score) criteria:
 * 
 * Topic Classification (from predict_exam.py):
 * - Weak Topics: Score < 50% (Low Proficient / Not Proficient)
 * - Developing Topics: 50% <= Score < 75% (Nearly Proficient)
 * - Strong Topics: Score >= 75% (Proficient / Highly Proficient)
 * 
 * DepEd Performance Bands:
 * - B: Beginning
 * - D: Developing
 * - AP: Approaching Proficiency
 * - P: Proficient
 * - A: Advanced
 * 
 * The predict_exam.py script must be run after exam submission to generate recommendations.
 * Data is stored in the exam_recommendations table.
 */

session_start();

// Check if admin is viewing or if it's the actual student/outsider
$isAdminViewing = isset($_SESSION['admin_id']) && isset($_GET['studentid']) && isset($_GET['examid']);

if (!$isAdminViewing && !isset($_SESSION['student_id']) && !isset($_SESSION['outsider_id'])) {
    header('Location: ../../login_module/Student_Login.php');
    exit();
}

require_once($isAdminViewing ? '../../db_connect.php' : '../../../db_connect.php');

// Determine user type and ID
if ($isAdminViewing) {
    $is_outsider = false;
    $user_id = intval($_GET['studentid']);
    $user_type = 'student';
    $user_id_column = 'studentid';
    $exam_id = intval($_GET['examid']);
    $attempt_id = 0; // Will fetch latest attempt
    $score = 0;
    $total = 0;
    $percentage = 0;
} else {
    $is_outsider = isset($_SESSION['outsider_id']);
    $user_id = $is_outsider ? $_SESSION['outsider_id'] : $_SESSION['student_id'];
    $user_type = $is_outsider ? 'outsider' : 'student';
    $user_id_column = $is_outsider ? 'outsiderid' : 'studentid';
    $exam_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    $attempt_id = isset($_GET['attempt']) ? intval($_GET['attempt']) : 0;
    $score = isset($_GET['score']) ? intval($_GET['score']) : 0;
    $total = isset($_GET['total']) ? intval($_GET['total']) : 0;
    $percentage = isset($_GET['percentage']) ? floatval($_GET['percentage']) : 0;
}

// For backward compatibility, set student_id
$student_id = $user_id;

// Get user information for sidebar
$studentId   = $user_id;
$studentInfo = [];
try {
    if ($is_outsider) {
        $stmt = $conn->prepare("SELECT o.outsiderid as studentid, o.fname, o.lname, o.mi, o.profile, a.email 
                                FROM outsider o 
                                LEFT JOIN account a ON o.accountid = a.accountid 
                                WHERE o.outsiderid = ?");
    } else {
        $stmt = $conn->prepare("SELECT s.studentid, s.fname, s.lname, s.mi, s.profile, a.email 
                                FROM student s 
                                LEFT JOIN account a ON s.accountid = a.accountid 
                                WHERE s.studentid = ?");
    }
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $studentInfo = $result->fetch_assoc();
    }
    $stmt->close();
} catch (Exception $e) {
    // Handle error silently
}

// Fetch exam details
$exam = null;
$stmt = $conn->prepare('SELECT examid, exam_name FROM exam WHERE examid = ? LIMIT 1');
$stmt->bind_param('i', $exam_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result && $result->num_rows > 0) {
    $exam = $result->fetch_assoc();
}
$stmt->close();

if (!$exam) {
    if ($isAdminViewing) {
        die('Exam not found');
    }
    header('Location: ../Student_Dashboard.php');
    exit();
}

// Verify this attempt belongs to the current user or fetch latest for admin
$attempt = null;
if ($isAdminViewing && $attempt_id == 0) {
    // Admin viewing - fetch latest attempt for this student and exam
    $stmt2 = $conn->prepare("SELECT attemptid, attempt_date, score, total_items, percentage 
                             FROM attempt 
                             WHERE {$user_id_column} = ? AND examid = ? 
                             ORDER BY attempt_date DESC 
                             LIMIT 1");
    $stmt2->bind_param('ii', $user_id, $exam_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if ($result2 && $result2->num_rows > 0) {
        $attempt = $result2->fetch_assoc();
        $attempt_id = $attempt['attemptid'];
        $score = $attempt['score'];
        $total = $attempt['total_items'];
        $percentage = $attempt['percentage'];
    }
    $stmt2->close();
} else {
    // Student viewing specific attempt
    $stmt2 = $conn->prepare("SELECT attemptid, attempt_date, score, total_items, percentage 
                             FROM attempt 
                             WHERE attemptid = ? AND {$user_id_column} = ? AND examid = ? 
                             LIMIT 1");
    $stmt2->bind_param('iii', $attempt_id, $user_id, $exam_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    if ($result2 && $result2->num_rows > 0) {
        $attempt = $result2->fetch_assoc();
    }
    $stmt2->close();
}

if (!$attempt) {
    if ($isAdminViewing) {
        die('No attempts found for this exam');
    }
    header('Location: ../Student_Dashboard.php');
    exit();
}

// Fetch AI recommendations for this attempt (aligned with new table structure)
$recommendation = null;
$stmt3 = $conn->prepare("
    SELECT id, studentid, examid, attemptid, prediction_performance_label, 
           confidence_weak, confidence_strong, 
           improvement_topics, improvement_count, strong_topics, strong_count, 
           recommendation_text, created_at 
    FROM exam_recommendations 
    WHERE attemptid = ? 
    ORDER BY created_at DESC 
    LIMIT 1
");
$stmt3->bind_param('i', $attempt_id);
$stmt3->execute();
$result3 = $stmt3->get_result();
if ($result3 && $result3->num_rows > 0) {
    $recommendation = $result3->fetch_assoc();
}
$stmt3->close();

// Fetch questions and answers for this attempt
$questions_with_answers = [];
$stmt4 = $conn->prepare('
    SELECT 
        qb.questionid,
        qb.question,
        qb.a,
        qb.b,
        qb.c,
        qb.d,
        qb.correct_ans,
        qb.topicid,
        t.topic_name,
        a.selected_ans,
        a.is_correct
    FROM question_bank qb
    LEFT JOIN answer a ON qb.questionid = a.questionid AND a.attemptid = ?
    LEFT JOIN topic t ON qb.topicid = t.topicid
    WHERE qb.examid = ?
    ORDER BY qb.questionid
');
$stmt4->bind_param('ii', $attempt_id, $exam_id);
$stmt4->execute();
$result4 = $stmt4->get_result();
while ($row = $result4->fetch_assoc()) {
    $questions_with_answers[] = $row;
}
$stmt4->close();

// Determine pass/fail (assuming 60% is passing)
$passing_score      = 60;
$passed             = $percentage >= $passing_score;
$overall_percentage = round($percentage);
$total_items        = $total;

// Initialize topic arrays - will be populated from AI recommendation
$weak_topics       = [];
$developing_topics = [];
$strong_topics     = [];
$level_label       = "Developing"; // Default, will be overridden by AI

// --- Use AI recommendation from predict_exam.py (MPS-based criteria) ---

// Map DepEd band code to readable label
$bandLabels = [
    'B'  => 'Beginning',
    'D'  => 'Developing',
    'AP' => 'Approaching Proficiency',
    'P'  => 'Proficient',
    'A'  => 'Advanced'
];

if ($recommendation) {
    // Get the predicted DepEd band from AI
    $band_code = $recommendation['prediction_performance_label'] ?? 'D';

    // Format level label: "Approaching Proficiency (AP)"
    if (isset($bandLabels[$band_code])) {
        $level_label = $bandLabels[$band_code] . ' (' . $band_code . ')';
    } else {
        $level_label = $band_code;
    }

    // Use AI-computed improvement topics (all topics < 75% based on MPS criteria)
    // The Python script already computes these using official MPS thresholds:
    // - Weak: < 50% (Low/Not Proficient)
    // - Developing: 50-75% (Nearly Proficient)
    // - Strong: >= 75% (Proficient/Highly Proficient)
    
    if (!empty($recommendation['improvement_topics'])) {
        $ai_improvement = array_filter(array_map('trim', explode(',', $recommendation['improvement_topics'])));
        if (!empty($ai_improvement)) {
            // All improvement topics (< 75%) - already prioritized by Python script (lowest scores first)
            $weak_topics = $ai_improvement;
            $developing_topics = []; // Python combines all non-proficient topics
        }
    }

    // Use AI-computed strong topics (>= 75% Proficient/Highly Proficient)
    if (!empty($recommendation['strong_topics'])) {
        $ai_strong = array_filter(array_map('trim', explode(',', $recommendation['strong_topics'])));
        if (!empty($ai_strong)) {
            $strong_topics = $ai_strong;
        }
    }

    // Optional: Access confidence scores if needed for future features
    $conf_weak       = (float)($recommendation['confidence_weak'] ?? 0);
    $conf_developing = (float)($recommendation['confidence_developing'] ?? 0);
    $conf_strong     = (float)($recommendation['confidence_strong'] ?? 0);
} else {
    // Fallback: If AI recommendation hasn't been generated yet
    // This can happen if predict_exam.py hasn't run for this attempt
    $level_label = "Processing...";
    $weak_topics = [];
    $developing_topics = [];
    $strong_topics = [];
}

// Fetch study materials from reviewer table for weak/developing topics
$materials    = [];
$focus_topics = array_merge($weak_topics, $developing_topics);

if (!empty($focus_topics)) {
    // Get user's classlistid (comma-separated list of class IDs)
    $student_classlistid = '';
    if ($is_outsider) {
        $stmt_student_class = $conn->prepare("SELECT classlistid FROM outsider WHERE outsiderid = ?");
    } else {
        $stmt_student_class = $conn->prepare("SELECT classlistid FROM student WHERE studentid = ?");
    }
    $stmt_student_class->bind_param('i', $user_id);
    $stmt_student_class->execute();
    $result_student_class = $stmt_student_class->get_result();
    if ($row_class = $result_student_class->fetch_assoc()) {
        $student_classlistid = $row_class['classlistid'] ?? '';
    }
    $stmt_student_class->close();
    
    // Parse student's class IDs into an array
    $student_class_ids = [];
    if (!empty($student_classlistid)) {
        $student_class_ids = array_filter(array_map('trim', explode(',', $student_classlistid)));
    }
    
    // Build LIKE conditions for each topic
    $like_conditions = [];
    $params          = [];
    $param_types     = '';
    
    foreach ($focus_topics as $topic) {
        $search_term       = '%' . $topic . '%';
        $like_conditions[] = "(r.title LIKE ? OR r.reviewertitle LIKE ? OR r.description LIKE ?)";
        $params[]          = $search_term;
        $params[]          = $search_term;
        $params[]          = $search_term;
        $param_types      .= 'sss';
    }
    
    $where_clause = implode(' OR ', $like_conditions);
    
    // Get the usercourseid directly from the current exam
    $user_course_ids = [];
    $exam_course_query = "SELECT usercourseid FROM exam WHERE examid = ?";
    $stmt_exam_course = $conn->prepare($exam_course_query);
    $stmt_exam_course->bind_param('i', $exam_id);
    $stmt_exam_course->execute();
    $result_exam_course = $stmt_exam_course->get_result();
    
    if ($row_exam = $result_exam_course->fetch_assoc()) {
        if (!empty($row_exam['usercourseid'])) {
            $user_course_ids[] = $row_exam['usercourseid'];
        }
    }
    $stmt_exam_course->close();
    
    if (!empty($user_course_ids)) {
        // Create placeholders for usercourseid IN clause
        $course_placeholders = implode(',', array_fill(0, count($user_course_ids), '?'));
        
        // Group by groupid to show one card per material group (like Faculty Materials)
        $material_query = "
            SELECT r.groupid, r.title, r.reviewertitle, r.description, r.visibleto,
                   (SELECT COUNT(*) FROM reviewer WHERE groupid = r.groupid) as file_count,
                   MAX(r.date_uploaded) as last_updated,
                   MIN(r.date_uploaded) as date_uploaded,
                   (SELECT reviewer FROM reviewer WHERE groupid = r.groupid LIMIT 1) as sample_file
            FROM reviewer r
            WHERE r.usercourseid IN ($course_placeholders)
            AND ($where_clause)
            GROUP BY r.groupid
            ORDER BY last_updated DESC
        ";
        
        $stmt_materials = $conn->prepare($material_query);
        
        // Combine parameters: user course IDs + topic search terms
        $all_params      = array_merge($user_course_ids, $params);
        $all_param_types = str_repeat('i', count($user_course_ids)) . $param_types;
        
        // Bind parameters dynamically
        $bind_params = [$all_param_types];
        foreach ($all_params as $key => $value) {
            $bind_params[] = &$all_params[$key];
        }
        call_user_func_array([$stmt_materials, 'bind_param'], $bind_params);
        
        $stmt_materials->execute();
        $result_materials = $stmt_materials->get_result();
        
        while ($mat = $result_materials->fetch_assoc()) {
            // Check visibleto field
            $visibleto = $mat['visibleto'] ?? '';
            $is_visible = false;
            
            if ($visibleto === 'all') {
                // Material is visible to all students
                $is_visible = true;
            } elseif (!empty($visibleto) && !empty($student_class_ids)) {
                // Parse the comma-separated class IDs in visibleto
                $visible_class_ids = array_filter(array_map('trim', explode(',', $visibleto)));
                
                // Check if any of the student's class IDs match the visible class IDs
                foreach ($student_class_ids as $student_class_id) {
                    if (in_array($student_class_id, $visible_class_ids)) {
                        $is_visible = true;
                        break;
                    }
                }
            }
            
            // Skip this material if not visible to the student
            if (!$is_visible) {
                continue;
            }
            
            // Determine icon based on file type from sample file
            $file_path = $mat['sample_file'] ?? '';
            $file_count = (int)($mat['file_count'] ?? 1);
            
            // If multiple files, use folder icon, otherwise use file type icon
            if ($file_count > 1) {
                $icon = 'bi-folder-fill';
            } else {
                $file_ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
                $icon = 'bi-file-earmark-text-fill';
                
                if (in_array($file_ext, ['pdf'])) {
                    $icon = 'bi-file-earmark-pdf-fill';
                } elseif (in_array($file_ext, ['doc', 'docx'])) {
                    $icon = 'bi-file-earmark-word-fill';
                } elseif (in_array($file_ext, ['ppt', 'pptx'])) {
                    $icon = 'bi-file-earmark-slides-fill';
                } elseif (in_array($file_ext, ['mp4', 'avi', 'mov', 'webm'])) {
                    $icon = 'bi-play-btn-fill';
                } elseif (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $icon = 'bi-file-earmark-image-fill';
                }
            }
            
            // Find which topic this material matches
            $matched_topic = 'General';
            $title_to_check = !empty($mat['title']) ? $mat['title'] : $mat['reviewertitle'];
            foreach ($focus_topics as $topic) {
                if (stripos($title_to_check, $topic) !== false || 
                    stripos($mat['description'], $topic) !== false) {
                    $matched_topic = $topic;
                    break;
                }
            }
            
            // Use 'title' field if available, otherwise fall back to 'reviewertitle'
            $display_title = !empty($mat['title']) ? $mat['title'] : $mat['reviewertitle'];
            
            $materials[] = [
                'groupid'    => $mat['groupid'],
                'topic'      => $matched_topic,
                'title'      => $display_title,
                'description'=> $mat['description'],
                'file_count' => $file_count,
                'url'        => '../../materials_module/view_reviewer.php?groupid=' . $mat['groupid'],
                'icon'       => $icon
            ];
        }
        $stmt_materials->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Exam Results - <?php echo htmlspecialchars($exam['exam_name'] ?? 'LET PRO'); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css"/>
  <link rel="stylesheet" href="../../assets/css/theme.css">
  <link rel="stylesheet" href="flashcard.css"/>
  
  <style>
    :root {
        --safe-top: env(safe-area-inset-top, 0px);
        --safe-bottom: env(safe-area-inset-bottom, 0px);
        --header-h: 56px;
        --footer-h: 0px;
    }

    html, body {
        min-height: 100dvh;
    }

    .app, .page, main.app-main {
        min-height: 100dvh;
        box-sizing: border-box;
        padding-top: calc(var(--safe-top) + var(--header-h));
        padding-bottom: calc(var(--safe-bottom) + var(--footer-h));
    }

    body {
        overflow-y: auto;
        margin: 0;
        background: #f8f9fa;
    }
    .main-wrapper {
        display: flex;
        min-height: 100vh;
    }
    /* Sidebar Styles */
    .sidebar {
        background: transparent;
        color: #fff;
        min-height: 100vh;
        width: 220px;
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
    }

    .sidebar-lower {
        background: var(--primary-color);
        width: 100%;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 24px 0 20px;
    }

    .logo {
        margin: 24px 0 14px;
        text-align: center;
    }

    .logo img {
        width: 130px;
        margin-bottom: 0.2rem;
    }

    .profile-section {
        display: flex;
        align-items: center;
        width: 100%;
        padding: 0 24px;
        margin-bottom: 8px;
    }

    .profile-pic {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 10px;
        overflow: hidden;
    }

    .profile-pic i {
        font-size: 16px;
        color: var(--primary-color);
    }

    .profile-name {
        text-align: left;
        width: 100%;
        font-size: 1.08rem;
        color: #fff;
        letter-spacing: 0.2px;
        flex: 1;
        margin-left: 5px;
        text-decoration: none;
        cursor: pointer;
        transition: color 0.2s ease;
    }

    .profile-name:hover {
        color: #ffffff;
        text-decoration: underline;
    }

    .nav-divider {
        width: 80%;
        height: 1px;
        background: #e5e5e5;
        margin: 5px auto;
        border-radius: 2px;
    }

    .nav {
        width: 100%;
        flex: 1;
        margin-top: 18px;
    }

    .nav-link {
        color: #fff;
        font-size: 1.05rem;
        padding: 10px 24px;
        border-radius: 30px;
        margin: 0 auto 6px;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: background 0.2s, color 0.2s;
        width: 85%;
        text-decoration: none !important;
    }

    .nav-link.active, 
    .nav-link:hover {
        background: var(--secondary-color);
        color: #fff;
    }

    .nav-link .bi {
        font-size: 1rem;
    }

    .logout {
        width: 100%;
        padding: 20px 24px;
        color: #fff;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        margin-bottom: 8px;
        text-decoration: none;
    }

    .logout:hover {
        color: #ffffff;
        text-decoration: underline;
    }

    /* ================= MAIN CONTENT UPDATED FOR MORE SPACE ================= */

    .main-content {
        margin-left: 220px;
        margin-top: 0;
        padding: 20px 80px 40px;
        background: #ffffff;
        min-height: 100vh;
        overflow-y: auto;

        /* center the contents & occupy more space */
        display: flex;
        justify-content: center;
    }

    .result-wrapper {
        max-width: 1200px; /* wider container */
        margin: 0 auto;
    }

    /* ==================== EXAM RESULT SPECIFIC STYLES (BLUE & WHITE ONLY) ==================== */

    .result-header-title {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 0.2rem;
    }

    .result-header-subtitle {
        font-size: 0.9rem;
        color: #6b7a89;
        margin-bottom: 1rem;
    }

    .level-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--primary-color);
        color: #ffffff;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.95rem;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(3, 50, 74, 0.25);
    }

    .level-pill span.perc {
        font-weight: 700;
        opacity: 0.9;
    }

    .progress-bar-shell {
        width: 100%;
        height: 8px;
        border-radius: 999px;
        background: #e5e7eb;
        overflow: hidden;
        box-shadow: inset 0 0 0 1px rgba(3, 50, 74, 0.05);
    }

    .progress-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: var(--primary-color);
        transition: width 0.4s ease;
    }

    .topic-summary-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        margin-top: 16px;
        margin-bottom: 8px;
    }

    .topic-chip {
        border-radius: 12px;
        padding: 10px 12px;
        font-size: 0.88rem;
        background: #ffffff;
        border: 1px solid rgba(3, 50, 74, 0.12);
        box-shadow: 0 3px 8px rgba(3, 50, 74, 0.12);
        color: var(--primary-color);
    }

    .topic-chip strong {
        font-weight: 600;
    }

    .recommendation-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 28px 32px;
        box-shadow: 0 8px 20px rgba(3, 50, 74, 0.16);
        border: 1px solid rgba(3, 50, 74, 0.10);
        margin-top: 22px;
    }

    .rec-title {
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--primary-color);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .rec-title i {
        font-size: 1.4rem;
    }

    .rec-section {
        margin-bottom: 24px;
        padding-bottom: 20px;
        border-bottom: 1px solid #e5e7eb;
    }

    .rec-section:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }

    .rec-section-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rec-section-title i {
        font-size: 1.1rem;
    }

    .rec-section-content {
        font-size: 0.95rem;
        color: #374151;
        line-height: 1.6;
        padding-left: 28px;
    }

    .rec-text-main {
        font-size: 0.95rem;
        color: #374151;
        margin-bottom: 0.6rem;
    }

    .ai-insight-text {
        color: #374151;
        line-height: 1.7;
        margin: 0;
        padding-left: 28px;
        font-style: italic;
    }

    .topic-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .topic-badge {
        background: rgba(220, 38, 38, 0.2);
        color: #dc2626;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
        border: 1px solid rgba(220, 38, 38, 0.3);
    }

    .topic-badge.strong {
        background: #28a745;
        color: white;
    }

    /* Simple Study Now Section */
    .study-now-section {
        background: #f8fafc;
        border-radius: 8px;
        padding: 20px;
        margin-top: 20px;
        border: 1px solid #e0e7ef;
    }

    .study-now-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 16px;
    }

    .materials-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 12px;
        justify-items: center;
    }

    .material-card {
        background: #ffffff;
        border-radius: 8px;
        padding: 16px;
        border: 1px solid #e0e7ef;
        transition: border-color 0.2s;
        text-align: center;
        width: 100%;
        max-width: 350px;
    }

    .material-card:hover {
        border-color: var(--primary-color);
        cursor: pointer;
    }

    .material-icon-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        margin-bottom: 8px;
    }

    .material-icon {
        font-size: 1.5rem;
        color: var(--primary-color);
    }

    .material-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 8px;
    }

    .material-meta {
        font-size: 0.85rem;
        color: var(--secondary-color);
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .material-btn {
        background: var(--primary-color);
        color: #ffffff;
        border: none;
        border-radius: 6px;
        padding: 8px 16px;
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: background 0.2s;
    }

    .material-btn:hover {
        background: var(--secondary-color);
        color: #ffffff;
    }

    .no-materials-card {
        background: #fff9e6;
        border-radius: 8px;
        padding: 20px;
        text-align: center;
        border: 1px solid #ffd966;
    }

    .no-materials-card i {
        font-size: 2.5rem;
        color: #adb5bd;
        margin-bottom: 12px;
        display: block;
    }

    .no-materials-card p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
        line-height: 1.6;
    }

    @media (max-width: 768px) {
        .materials-grid {
            grid-template-columns: 1fr;
        }
    }

    .next-step-text {
        margin-top: 14px;
        font-size: 0.95rem;
        color: var(--primary-color);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .retake-btn-wrapper {
        margin-top: 20px;
        text-align: right;
    }

    .retake-btn {
        background: var(--primary-color);
        color: #ffffff;
        border: none;
        border-radius: 999px;
        padding: 10px 24px;
        font-size: 0.98rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 6px 16px rgba(3, 50, 74, 0.35);
    }

    .retake-btn:hover {
        filter: brightness(1.05);
    }

    .attempt-note {
        font-size: 0.8rem;
        color: #6b7280;
        margin-top: 6px;
        text-align: right;
    }

    .container-fluid {
        max-width: 1300px;
        width: 100%;
    }

    @media (max-width: 1200px) {
        .main-content {
            padding: 20px 40px;
        }
    }

    @media (max-width: 991.98px) {
        .sidebar {
            width: 70px;
            min-width: 70px;
        }

        .sidebar .profile-section,
        .sidebar .logo img,
        .sidebar .logout span {
            display: none;
        }

        .sidebar .nav-link {
            justify-content: center;
            padding: 18px 0;
            font-size: 1.3rem;
        }

        .main-content {
            margin-left: 70px;
            padding: 20px 20px;
        }
    }

    @media (max-width: 767.98px) {
        .sidebar {
            display: none;
        }
        .main-content {
            margin-left: 0;
            padding: 15px 10px;
        }
    }
    
    /* Modal Styles */
    .modal-content {
        border-radius: 12px;
        border: none;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    }
    .modal-header {
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        border-radius: 12px 12px 0 0;
        padding: 1.25rem 1.5rem;
    }
    .modal-title {
        color: var(--primary-color);
        font-weight: 600;
    }
    .modal-body {
        padding: 1.5rem;
    }
    .modal-body h6 {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }
    .list-group-item {
        border: 1px solid #e9ecef;
        margin-bottom: 8px;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    .list-group-item:hover {
        background: #f8f9fa;
        border-color: #007bff;
        transform: translateX(4px);
    }
    
    /* File viewer modal - prevent double scrollbar */
    #fileViewerModal .modal-dialog {
      margin: 0 !important;
      max-width: 100vw !important;
      width: 100vw !important;
      height: 100vh !important;
    }
    
    #fileViewerModal .modal-content {
      height: 100vh !important;
      border-radius: 0 !important;
    }
    
    #fileViewerModal .modal-body {
      overflow: hidden !important;
      padding: 0 !important;
      height: calc(100vh - 48px) !important;
      position: relative !important;
    }
    
    #fileViewerModal .modal-header {
      padding: 0.5rem 1rem !important;
      min-height: 48px !important;
      border-bottom: 1px solid rgba(255,255,255,0.1) !important;
    }
    
    #fileViewerModal .modal-title {
      font-size: 0.95rem !important;
      font-weight: 600 !important;
    }
    
    /* File viewer iframe styling */
    .file-viewer-iframe {
      display: block !important;
      width: 100% !important;
      height: 100% !important;
      border: 0 !important;
      outline: 0 !important;
      margin: 0 !important;
      padding: 0 !important;
      position: absolute !important;
      top: 0 !important;
      left: 0 !important;
    }
    
    /* Screenshot Protection for File Viewer */
    #fileViewerModal {
      -webkit-user-select: none !important;
      -moz-user-select: none !important;
      -ms-user-select: none !important;
      user-select: none !important;
      -webkit-touch-callout: none !important;
      -webkit-tap-highlight-color: transparent !important;
    }
    
    /* Disable right-click on file viewer */
    #fileViewerModal iframe {
      pointer-events: auto !important;
    }
    
    /* Screenshot warning overlay styling */
    #screenshotWarningOverlay {
      pointer-events: none !important;
      user-select: none !important;
    }
    
    /* Ensure iframe is below overlay */
    #fileViewerFrame {
      position: relative;
      z-index: 1;
    }
    
    /* Print protection for file viewer */
    @media print {
      #fileViewerModal {
        display: none !important;
      }
      
      .file-viewer-iframe {
        display: none !important;
      }
      
      #screenshotWarningOverlay {
        display: flex !important;
      }
    }
    
    /* Flashcard button styling */
    .flashcard-btn {
        background: var(--primary-color);
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        color: white;
    }
    
    .flashcard-btn:hover {
        background: var(--secondary-color);
        color: white;
    }
  </style>
</head>
<body>
  <?php if (!$isAdminViewing): ?>
  <div class="sidebar">
    <div class="sidebar-upper">
      <div class="logo">
        <img src="/assets/images/letpro.png" alt="LET PRO Logo" />
      </div>
    </div>
    <div class="sidebar-lower">
      <div class="profile-section">
        <div class="profile-pic">
          <?php if (!empty($studentInfo['profile'])): ?>
            <img src="../../get_profile_picture.php?id=<?php echo $studentId; ?>&type=<?php echo $user_type; ?>" 
                 alt="Profile Picture" 
                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
          <?php else: ?>
            <i class="bi bi-person"></i>
          <?php endif; ?>
        </div>
        <a class="profile-name" href="../../profile_module/profile.php">
          <?php 
            echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') :
                 (!empty($studentInfo) ? htmlspecialchars($studentInfo['fname'] . ' ' . $studentInfo['lname'], ENT_QUOTES, 'UTF-8') : 'User');
          ?>
        </a>
      </div>
      <div class="nav-divider"></div>
      <div class="nav flex-column w-100">
        <a class="nav-link" href="../../Student_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
        <a class="nav-link" href="../Student_Exam.php"><i class="bi bi-journal-text"></i> Exams</a>
        <a class="nav-link" href="../../transcript_module/Student_Transcript.php"><i class="bi bi-list-columns"></i> Transcript</a>
        <a class="nav-link" href="../../announcement_module/Student_Announcements.php"><i class="bi bi-megaphone"></i> Announcements</a>
        <a class="nav-link" href="../../faq_module/Student_FAQ.php"><i class="bi bi-question-circle"></i> FAQ</a>
        <a class="nav-link" href="../../settings_module/Student_Settings.php"><i class="bi bi-gear"></i> Settings</a>
      </div>
      <div class="nav-divider" style="margin-top:20px;"></div>

      <a class="logout mt-auto" href="logout.php">
        <i class="bi bi-box-arrow-left"></i>
        <span>LOG OUT</span>
      </a>
    </div>
  </div>
  <?php endif; ?>

  <div class="main-content" <?php if ($isAdminViewing): ?>style="margin-left: 0; padding: 2rem;"<?php endif; ?>>
    <div class="container-fluid p-4">
      <div class="result-wrapper">
        <!-- Header -->
        <div class="mb-4 d-flex justify-content-between align-items-center">
          <div>
            <h1 class="result-header-title mb-2">Exam Result Summary</h1>
            <p class="result-header-subtitle mb-0">
              Generated by LET PRO Prescriptive Analytics
              <?php if (!$recommendation): ?>
                <span class="badge bg-warning text-dark ms-2">
                  <i class="bi bi-hourglass-split"></i> Processing AI Recommendations...
                </span>
              <?php endif; ?>
            </p>
          </div>
          <div class="text-end">
            <?php if ($isAdminViewing): ?>
            <button onclick="window.close()" class="btn-close mb-2" aria-label="Close" style="font-size: 1.2rem;"></button>
            <?php endif; ?>
            <div class="text-muted small mb-1">Overall Score</div>
            <div class="fw-bold" style="font-size: 2.5rem; color: var(--primary-color); line-height: 1;"><?php echo (int)$overall_percentage; ?>%</div>
          </div>
        </div>

        <!-- Progress bar -->
        <div class="mb-4">
          <div class="progress-bar-shell">
            <div class="progress-bar-fill" style="width: <?php echo (int)$overall_percentage; ?>%;"></div>
          </div>
        </div>

        

        <!-- Recommendation Card -->
        <div class="recommendation-card">
          <h3 class="rec-title">
            <i class="bi bi-stars"></i>
            Personalized Recommendation
          </h3>

          <?php if ($recommendation): ?>
            <?php if (!empty($recommendation['recommendation_text'])): ?>
              <div class="rec-section">
                <div class="rec-section-title">
                  <i class="bi bi-lightbulb-fill"></i>
                  AI-Powered Insight
                </div>
                <p class="ai-insight-text"><?php echo nl2br(htmlspecialchars($recommendation['recommendation_text'])); ?></p>
              </div>
            <?php endif; ?>

            <div class="rec-section">
              <div class="rec-section-title">
                <i class="bi bi-graph-up-arrow"></i>
                Your Performance Level
              </div>
              <div class="rec-section-content">
                <strong> <?php echo (int)$overall_percentage; ?>% <?php echo htmlspecialchars($level_label); ?></strong>  
              </div>
            </div>

            <?php 
              $focus = array_merge($weak_topics, $developing_topics);
              if (!empty($focus)):
            ?>
            <div class="rec-section">
              <div class="rec-section-title">
                <i class="bi bi-arrow-up-circle"></i>
                Topics to Focus On
              </div>
              <div class="rec-section-content">
                <div class="topic-list">
                  <?php foreach ($focus as $topic): ?>
                    <span class="topic-badge"><?php echo htmlspecialchars($topic); ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($strong_topics)): ?>
            <div class="rec-section">
              <div class="rec-section-title">
                <i class="bi bi-trophy"></i>
                Strong Topics
              </div>
              <div class="rec-section-content">
                <div class="topic-list">
                  <?php foreach ($strong_topics as $topic): ?>
                    <span class="topic-badge strong"><?php echo htmlspecialchars($topic); ?></span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
            <?php endif; ?>
          <?php else: ?>
            <div class="alert alert-warning" style="border-radius: 8px;">
              <i class="bi bi-hourglass-split me-2"></i>
              <strong>AI Analysis in Progress</strong>
              <p class="mb-0 mt-2">
                Your exam results are being analyzed by our AI system using the official MPS (Mean Percentage Score) criteria. 
                Personalized recommendations will be available shortly. Please refresh this page in a few moments.
              </p>
              <button onclick="location.reload()" class="btn btn-sm btn-warning mt-3">
                <i class="bi bi-arrow-clockwise"></i> Refresh Page
              </button>
            </div>
          <?php endif; ?>

          <!-- Study Now Section -->
          <div class="study-now-section">
            <div class="study-now-title">📚 Recommended Study Materials</div>

            <?php if (!empty($materials)): ?>
              <div class="materials-grid">
                <?php foreach ($materials as $m): ?>
                  <div class="material-card" style="cursor: pointer;" 
                       data-groupid="<?php echo htmlspecialchars($m['groupid']); ?>"
                       data-title="<?php echo htmlspecialchars($m['title']); ?>"
                       data-description="<?php echo htmlspecialchars($m['description']); ?>"
                       data-topic="<?php echo htmlspecialchars($m['topic']); ?>"
                       onclick="showMaterialModal(this)">
                    <div class="material-icon-wrapper">
                      <i class="bi <?php echo htmlspecialchars($m['icon']); ?> material-icon"></i>
                    </div>
                    <div class="material-title"><?php echo htmlspecialchars($m['title']); ?></div>
                    <div class="material-meta">
                      <span>Topic: <?php echo htmlspecialchars($m['topic']); ?></span>
                    </div>
                    <?php if ($m['file_count'] > 1): ?>
                      <div style="text-align: center; margin-top: 4px;">
                        <span style="background: var(--primary-color); color: white; padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">
                          <?php echo (int)$m['file_count']; ?> files
                        </span>
                      </div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="no-materials-card">
                <i class="bi bi-inbox"></i>
                <p>
                  <strong>No materials available yet.</strong><br>
                  Check the Materials section or contact your instructor.
                </p>
              </div>
            <?php endif; ?>
          </div>

          <?php if (!$isAdminViewing): ?>
          <div class="next-step-text">
            <i class="bi bi-lightbulb"></i>
            <span>
              Review your exam questions with <strong>flashcards</strong> to reinforce your learning.
            </span>
          </div>

          <div class="retake-btn-wrapper">
            <button type="button" class="retake-btn" onclick="openFlashcardModal()">
              <i class="bi bi-card-text"></i>
              Review with Flashcards
            </button>
            <div class="attempt-note">
              Review all <?php echo (int)$total_items; ?> questions from your exam in an interactive flashcard format.
            </div>
          </div>
          <?php else: ?>
          <div class="retake-btn-wrapper">
            <button type="button" class="retake-btn" onclick="window.close()">
              <i class="bi bi-x-circle"></i>
              Close
            </button>
          </div>
          <?php endif; ?>
        </div>
      </div><!-- /.result-wrapper -->
    </div><!-- /.container-fluid -->
  </div><!-- /.main-content -->

  <!-- Material Details Modal -->
  <div class="modal fade" id="materialModal" tabindex="-1" aria-labelledby="materialModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalModalLabel">Material Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <h6 class="text-muted mb-2">Title</h6>
            <p id="modalTitle" class="fw-bold"></p>
          </div>
          <div class="mb-3">
            <h6 class="text-muted mb-2">Description</h6>
            <p id="modalDescription"></p>
          </div>
          <div class="mb-3">
            <h6 class="text-muted mb-2">Topic</h6>
            <span id="modalTopic" class="badge bg-primary"></span>
          </div>
          <div>
            <h6 class="text-muted mb-2">Files</h6>
            <div id="modalFilesList" class="list-group">
              <p class="text-center">Loading files...</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- File Viewer Modal with Screenshot Protection -->
  <div class="modal fade" id="fileViewerModal" tabindex="-1" aria-labelledby="fileViewerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
      <div class="modal-content">
        <div class="modal-header theme-modal-header" style="padding: 0.5rem 1rem; min-height: 48px;">
          <h5 class="modal-title" id="fileViewerModalLabel" style="font-size: 0.95rem; margin: 0; font-weight: 600;">
            <i class="bi bi-file-earmark" style="font-size: 1rem;"></i> <span id="fileViewerFileName">File Viewer</span>
          </h5>
          <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-0" style="position: relative;">
          <!-- Screenshot Warning Overlay (hidden by default) -->
          <div id="screenshotWarningOverlay" style="
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            z-index: 10000;
            display: none;
            justify-content: center;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
          ">
            <div style="
              text-align: center; 
              padding: 3rem;
              max-width: 600px;
              background: rgba(255, 255, 255, 0.05);
              border-radius: 20px;
              backdrop-filter: blur(10px);
              border: 1px solid rgba(255, 255, 255, 0.1);
              box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            ">
              <!-- Icon -->
              <div style="
                width: 80px;
                height: 80px;
                margin: 0 auto 1.5rem;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
              ">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M12 2C6.48 2 2 6.48 2 12C2 17.52 6.48 22 12 22C17.52 22 22 17.52 22 12C22 6.48 17.52 2 12 2ZM13 17H11V15H13V17ZM13 13H11V7H13V13Z" fill="white"/>
                </svg>
              </div>
              
              <!-- Title -->
              <h2 style="
                color: #ffffff;
                font-size: 1.75rem;
                font-weight: 600;
                margin-bottom: 1rem;
                letter-spacing: -0.5px;
              ">Content Protection Active</h2>
              
              <!-- Message -->
              <p style="
                color: #b8c5d6;
                font-size: 1.1rem;
                line-height: 1.6;
                margin-bottom: 1.5rem;
              ">
                This content is protected and cannot be captured or reproduced.
              </p>
              
              <!-- Info box -->
              <div style="
                background: rgba(255, 255, 255, 0.03);
                border-left: 3px solid #667eea;
                padding: 1rem 1.25rem;
                border-radius: 8px;
                text-align: left;
                margin-top: 1.5rem;
              ">
                <p style="
                  color: #8b98a9;
                  font-size: 0.9rem;
                  margin: 0;
                  line-height: 1.5;
                ">
                  <strong style="color: #a8b5c7;">Note:</strong> Screenshots, screen recording, and content capture are monitored and restricted for copyright protection.
                </p>
              </div>
            </div>
          </div>
          
          <iframe 
            id="fileViewerFrame" 
            class="file-viewer-iframe">
          </iframe>
        </div>
      </div>
    </div>
  </div>

  <?php if (!$isAdminViewing): ?>
  <!-- Flashcard Review Overlay -->
  <div id="flashcardOverlay" style="display: none;">
    <div id="flashcardContainer">
      <div class="text-center p-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-3">Loading flashcards...</p>
      </div>
    </div>
  </div>

  <!-- KaTeX for LaTeX rendering in flashcards -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css">
  <script src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js"></script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="flashcard.js"></script>
  <?php else: ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <?php endif; ?>
  <script>
    // Function to show material modal
    function showMaterialModal(cardElement) {
      const groupid = cardElement.getAttribute('data-groupid');
      const title = cardElement.getAttribute('data-title');
      const description = cardElement.getAttribute('data-description');
      const topic = cardElement.getAttribute('data-topic');
      
      // Set modal content
      document.getElementById('modalTitle').textContent = title;
      document.getElementById('modalDescription').textContent = description || 'No description available';
      document.getElementById('modalTopic').textContent = topic;
      document.getElementById('modalFilesList').innerHTML = '<p class="text-center">Loading files...</p>';
      
      // Show modal
      const modal = new bootstrap.Modal(document.getElementById('materialModal'));
      modal.show();
      
      // Fetch files for this group
      fetch('get_material_files.php?groupid=' + groupid)
        .then(response => {
          console.log('Response status:', response.status);
          if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
          }
          return response.text();
        })
        .then(text => {
          console.log('Raw response:', text);
          // Save raw response for error display
          window.lastRawResponse = text;
          
          // Check if response is empty
          if (!text || text.trim() === '') {
            throw new Error('Empty response from server');
          }
          
          // Check if response looks like HTML (common error page)
          if (text.trim().startsWith('<')) {
            throw new Error('Server returned HTML instead of JSON (possible PHP error page)');
          }
          
          try {
            const data = JSON.parse(text);
            
            // Validate the expected structure
            if (typeof data !== 'object') {
              throw new Error('Response is not a JSON object');
            }
            
            return data;
          } catch (e) {
            console.error('JSON Parse Error:', e);
            console.error('Response text:', text);
            
            // Try to identify the type of error
            let errorType = 'Invalid JSON response';
            
            if (text.includes('Fatal error')) {
              errorType = 'PHP Fatal Error';
            } else if (text.includes('Warning')) {
              errorType = 'PHP Warning';
            } else if (text.includes('Notice')) {
              errorType = 'PHP Notice';
            } else if (text.includes('Parse error')) {
              errorType = 'PHP Parse Error';
            } else if (text.includes('Unknown column')) {
              errorType = 'Database Error - Unknown Column';
            } else if (text.includes('Table') && text.includes('doesn\'t exist')) {
              errorType = 'Database Error - Table Does Not Exist';
            } else if (text.includes('Syntax error')) {
              errorType = 'SQL Syntax Error';
            } else if (e.message.includes('Unexpected token')) {
              errorType = 'JSON Syntax Error - ' + e.message;
            }
            
            throw new Error(errorType);
          }
        })
        .then(data => {
          console.log('Fetched files data:', data);
          const filesList = document.getElementById('modalFilesList');
          filesList.innerHTML = '';
          
          if (data.success && data.files && data.files.length > 0) {
            data.files.forEach(file => {
              const fileItem = document.createElement('a');
              fileItem.href = '../../materials_module/materials_backend/view_material.php?id=' + file.reviewerid;
              fileItem.target = '_blank';
              fileItem.className = 'list-group-item list-group-item-action d-flex align-items-center gap-3';
              
              // Determine file icon based on filename
              const filename = file.filename || '';
              const ext = filename.split('.').pop().toLowerCase();
              let icon = 'bi-file-earmark-text-fill';
              if (ext === 'pdf') icon = 'bi-file-earmark-pdf-fill';
              else if (['doc', 'docx'].includes(ext)) icon = 'bi-file-earmark-word-fill';
              else if (['ppt', 'pptx'].includes(ext)) icon = 'bi-file-earmark-slides-fill';
              else if (['mp4', 'avi', 'mov', 'webm'].includes(ext)) icon = 'bi-play-btn-fill';
              else if (['jpg', 'jpeg', 'png', 'gif'].includes(ext)) icon = 'bi-file-earmark-image-fill';
              
              // Make the file item clickable to open in protected viewer
              fileItem.onclick = function(e) {
                e.preventDefault();
                viewMaterialFile(file.reviewerid, filename);
              };
              
              fileItem.innerHTML = `
                <i class="bi ${icon}" style="font-size: 1.5rem; color: var(--primary-color);"></i>
                <div class="flex-grow-1">
                  <div class="fw-semibold">${filename}</div>
                  <small class="text-muted">Click to view with protection</small>
                </div>
                <i class="bi bi-box-arrow-up-right text-muted"></i>
              `;
              
              filesList.appendChild(fileItem);
            });
          } else {
            const message = data.message || 'No files found';
            console.log('No files or error:', message);
            filesList.innerHTML = `<p class="text-center text-muted">${message}</p>`;
          }
        })
        .catch(error => {
          console.error('Error fetching files:', error);
          console.error('Fetch URL was:', 'get_material_files.php?groupid=' + groupid);
          
          // Display detailed error with raw response if available
          let errorHtml = '<div class="text-center text-danger p-3">';
          errorHtml += '<h6>Error loading files: ' + error.message + '</h6>';
          
          // If there's a raw response in the logs, show it
          if (window.lastRawResponse) {
            errorHtml += '<div class="mt-3 text-start" style="max-height: 300px; overflow-y: auto;">';
            errorHtml += '<strong>Raw Response:</strong>';
            errorHtml += '<pre style="font-size: 0.85rem; background: #f5f5f5; padding: 10px; border-radius: 4px;">' + 
                         window.lastRawResponse + '</pre>';
            errorHtml += '</div>';
          }
          errorHtml += '</div>';
          
          document.getElementById('modalFilesList').innerHTML = errorHtml;
        });
    }
    
    // ============================================================
    // ADVANCED SCREENSHOT DETECTION SYSTEM
    // Multi-trigger heuristic with watermarking and server logging
    // ============================================================
    
    // Configuration constants
    const CONFIG = {
      TRIGGER_WINDOW_MS: 5000,        // Time window for multi-trigger detection (5 seconds)
      REQUIRED_TRIGGERS: 2,            // Minimum suspicious events before lockout
      WATERMARK_UPDATE_MS: 1000,      // Watermark refresh interval (1 second)
      RESIZE_THRESHOLD: 100,           // Minimum resize delta to be suspicious (pixels)
      BLUR_FOCUS_THRESHOLD_MS: 500,   // Max time between blur/focus to be suspicious
      CONTEXTMENU_THRESHOLD: 3,        // Number of right-clicks to be suspicious
      LOG_ENDPOINT: '../../materials_module/materials_backend/log_screenshot.php',
      SCREENSHOT_OVERLAY_MS: 5000     // How long (ms) to show the screenshot overlay
    };
    
    // State management
    const detectionState = {
      active: false,
      triggers: [],                    // Array of {type, timestamp}
      lastBlurTime: null,
      lastFocusTime: null,
      lastVisibilityChange: null,
      lastResize: { width: 0, height: 0, time: 0 },
      contextmenuCount: 0,
      contextmenuResetTimer: null,
      printScreenPressed: false,
      watermarkInterval: null,
      violationTriggered: false,
      currentReviewerId: null,
      studentId: null
    };
    
    /**
     * Records a suspicious trigger event
     * @param {string} triggerType - Type of suspicious event
     */
    function recordTrigger(triggerType) {
      const now = Date.now();
      
      // Add new trigger
      detectionState.triggers.push({
        type: triggerType,
        timestamp: now
      });
      
      // Clean old triggers outside the window
      detectionState.triggers = detectionState.triggers.filter(
        t => (now - t.timestamp) <= CONFIG.TRIGGER_WINDOW_MS
      );
      
      console.log(`📊 Trigger recorded: ${triggerType} | Active triggers in window: ${detectionState.triggers.length}`);
      
      // Check if we've hit the threshold
      if (detectionState.triggers.length >= CONFIG.REQUIRED_TRIGGERS && !detectionState.violationTriggered) {
        const reasons = detectionState.triggers.map(t => t.type).join(', ');
        triggerViolation(`multi_trigger: ${reasons}`);
      }
    }
    
    /**
     * Triggers full security lockout with server logging
     * @param {string} reason - Violation reason
     */
    function triggerViolation(reason) {
      if (detectionState.violationTriggered) return;

      detectionState.violationTriggered = true;
      console.error(`🚨 SECURITY VIOLATION: ${reason}`);

      // Log to server immediately
      logToServer(reason);

      // Only show the blackout overlay for screenshot-related reasons.
      // For non-screenshot suspicious events, we simply log the event.
      if (isScreenshotReason(reason)) {
        // Show full blackout overlay and stop watermark
        showViolationOverlay(reason);
        stopWatermark();

        // Auto-hide overlay after configured milliseconds and restore viewer
        if (detectionState.violationTimer) {
          clearTimeout(detectionState.violationTimer);
          detectionState.violationTimer = null;
        }

        detectionState.violationTimer = setTimeout(() => {
          hideViolationOverlay();
          // Restart watermark if needed
          try {
            startWatermark();
          } catch (e) {
            console.warn('Failed to restart watermark:', e);
          }
          detectionState.violationTriggered = false;
          detectionState.violationTimer = null;
        }, CONFIG.SCREENSHOT_OVERLAY_MS);
      } else {
        // Non-screenshot: do not block the viewer UI, just clear violation flag
        console.log('Non-screenshot violation logged (no overlay shown)');
        detectionState.violationTriggered = false;
      }
    }
    
    /**
     * Logs violation to server via Beacon API
     * @param {string} reason - Violation reason
     */
    function logToServer(reason) {
      if (!detectionState.currentReviewerId || !detectionState.studentId) {
        console.warn('Cannot log - missing reviewer ID or student ID');
        return;
      }
      
      const data = new URLSearchParams({
        id: detectionState.currentReviewerId,
        reason: reason,
        session_student_id: detectionState.studentId,
        timestamp: new Date().toISOString(),
        user_agent: navigator.userAgent
      });
      
      // Try Beacon API first (best for page unload scenarios)
      if (navigator.sendBeacon) {
        const sent = navigator.sendBeacon(CONFIG.LOG_ENDPOINT, data);
        console.log(`📤 Beacon sent: ${sent}`);
      } else {
        // Fallback to fetch with keepalive
        fetch(CONFIG.LOG_ENDPOINT, {
          method: 'POST',
          body: data,
          keepalive: true,
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          }
        }).catch(err => console.error('Logging failed:', err));
      }
    }
    
    /**
     * Shows the full security violation overlay
     * @param {string} reason - Violation reason for display
     */
    function showViolationOverlay(reason) {
      const overlay = document.getElementById('screenshotWarningOverlay');
      const frame = document.getElementById('fileViewerFrame');
      const watermark = document.getElementById('dynamicWatermark');
      
      if (!overlay || !frame) return;
      
      // Hide iframe completely
      frame.style.display = 'none';
      frame.style.visibility = 'hidden';
      frame.style.opacity = '0';
      
      // Hide watermark
      if (watermark) {
        watermark.style.display = 'none';
      }
      
      // Clear, consistent screenshot detected message
      overlay.innerHTML = `
        <div style="text-align:center; padding:40px 30px; max-width:720px;">
          <h1 style="color:#ffffff; font-size:2rem; font-weight:700; margin-bottom:12px;">Screenshot Detected</h1>
          <p style="color:#d0d8e0; font-size:1.05rem; line-height:1.6; margin-bottom:18px;">A screenshot of this protected content was detected. Unauthorized reproduction is prohibited.</p>
          <p style="color:#a8b5c7; font-size:0.95rem; margin-bottom:20px;">Reason: <span style="color:#ffffff;">${reason}</span></p>
          <div style="display:flex; gap:12px; justify-content:center;">
            <button onclick="location.reload()" style="background:#ffffff; color:#000; border:none; padding:10px 28px; font-weight:600; cursor:pointer;">Reload</button>
            <a href="mailto:admin@letpro.edu?subject=Security%20Review%20Request" style="color:#ffffff; border:1px solid rgba(255,255,255,0.2); padding:10px 24px; text-decoration:none; display:inline-block;">Contact Admin</a>
          </div>
        </div>
      `;
      
      overlay.style.display = 'flex';
      overlay.style.opacity = '1';
      overlay.style.visibility = 'visible';
      overlay.style.zIndex = '99999';
      overlay.style.background = '#000000';
    }
    
    /**
     * Determines whether a reason string corresponds to a screenshot event
     * @param {string} reason
     * @returns {boolean}
     */
    function isScreenshotReason(reason) {
      if (!reason || typeof reason !== 'string') return false;
      const r = reason.toLowerCase();
      // Common screenshot-related keywords
      return r.includes('printscreen') || r.includes('snipping') || r.includes('screenshot');
    }

    /**
     * Hide and clear the violation overlay and restore the viewer
     */
    function hideViolationOverlay() {
      const overlay = document.getElementById('screenshotWarningOverlay');
      const frame = document.getElementById('fileViewerFrame');
      const watermark = document.getElementById('dynamicWatermark');

      if (overlay) {
        overlay.style.display = 'none';
        overlay.style.opacity = '0';
        overlay.style.visibility = 'hidden';
        overlay.innerHTML = '';
      }

      if (frame) {
        frame.style.display = '';
        frame.style.visibility = '';
        frame.style.opacity = '';
      }

      if (watermark) {
        watermark.style.display = '';
      }
    }
    
    /**
     * Creates and manages dynamic watermark overlay
     */
    function createWatermark() {
      // Check if watermark already exists
      let watermark = document.getElementById('dynamicWatermark');
      if (!watermark) {
        watermark = document.createElement('div');
        watermark.id = 'dynamicWatermark';
        watermark.style.cssText = `
          position: absolute;
          top: 0;
          left: 0;
          width: 100%;
          height: 100%;
          pointer-events: none;
          z-index: 9999;
          overflow: hidden;
          user-select: none;
        `;
        
        const modalBody = document.querySelector('#fileViewerModal .modal-body');
        if (modalBody) {
          modalBody.appendChild(watermark);
        }
      }
      
      return watermark;
    }
    
    /**
     * Updates watermark content with current timestamp and student ID
     * Adds Batangas State University logo + text to each watermark tile
     */
    function updateWatermark() {
      const watermark = document.getElementById('dynamicWatermark');
      if (!watermark || !detectionState.active) return;

      // Single fixed timestamp at the moment the watermark is created
      const now = new Date();
      const timestamp = now.toLocaleString('en-US', { 
        month: 'short', 
        day: '2-digit', 
        year: 'numeric',
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit'
      });

      const studentId = detectionState.studentId || 'UNKNOWN';
      const watermarkText = `${studentId} • ${timestamp}`;

      // Static watermark grid (no randomness)
      const rows = 5;
      const cols = 3;
      const logoWidthPx = 48;
      const instituteOpacity = 0.22;
      const logoOpacity = 0.12;
      const stampOpacity = 0.10;
      const fontSize = '1.05rem';
      const extraText = 'PROPERTY OF BATANGAS STATE UNIVERSITY — FOR ACADEMIC USE ONLY';
      const logoSrc = '/assets/images/bsu_logo.png';
      const fallbackLogo = '/assets/images/logo_white.png';

      let pattern = '';

      for (let row = 0; row < rows; row++) {
        for (let col = 0; col < 3; col++) {
          const xPos = (col + 0.5) / cols * 100; // center each column cell
          const yPos = (row + 0.5) / rows * 100; // center each row cell
          const rotation = -20; // fixed slight rotation for all tiles

          pattern += `
            <div style="
              position: absolute;
              left: ${xPos}%;
              top: ${yPos}%;
              transform: translate(-50%, -50%) rotate(${rotation}deg);
              color: rgba(0,0,0,${instituteOpacity});
              font-size: ${fontSize};
              font-weight: 700;
              font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
              white-space: nowrap;
              display: flex;
              align-items: center;
              gap: 10px;
              letter-spacing: 0.6px;
              pointer-events: none;
            ">
              <img src="${logoSrc}" alt="BSU" onerror="this.onerror=null;this.src='${fallbackLogo}';" style="width:${logoWidthPx}px; height:auto; opacity:${logoOpacity}; display:inline-block; vertical-align:middle;">
              <div style="display:flex; flex-direction:column; line-height:1;">
                <span style="opacity:${instituteOpacity};">Batangas State University</span>
                <span style="opacity:${stampOpacity}; font-size:0.9rem; font-weight:600; margin-top:2px;">${watermarkText}</span>
                <span style="opacity:${stampOpacity}; font-size:0.8rem; font-weight:600; margin-top:2px;">${extraText}</span>
              </div>
            </div>
          `;
        }
      }

      watermark.innerHTML = pattern;
    }
    
    /**
     * Starts watermark auto-update
     */
    function startWatermark() {
      // Create and render watermark once (steady/static)
      createWatermark();
      updateWatermark();
      console.log('💧 Static watermark started');
    }
    
    /**
     * Stops watermark updates
     */
    function stopWatermark() {
      if (detectionState.watermarkInterval) {
        clearInterval(detectionState.watermarkInterval);
        detectionState.watermarkInterval = null;
      }
      
      const watermark = document.getElementById('dynamicWatermark');
      if (watermark) {
        watermark.remove();
      }
    }
    
    function initializeScreenshotDetection() {
      if (detectionState.active) return;
      detectionState.active = true;
      detectionState.violationTriggered = false;
      detectionState.triggers = [];
      
      console.log('🛡️ Screenshot protection initialized');
      startWatermark();
      
      const keydownHandler = function(e) {
        console.log('🔑 KEYDOWN EVENT:', {
          key: e.key,
          code: e.code,
          keyCode: e.keyCode,
          active: detectionState.active,
          modalShowing: document.getElementById('fileViewerModal')?.classList.contains('show')
        });
        
        const modal = document.getElementById('fileViewerModal');
        if (!modal?.classList.contains('show')) {
          console.log('❌ Modal not showing, ignoring key');
          return;
        }
        
        // PrintScreen key (keyCode 44) - IMMEDIATE LOCKOUT
        if (e.keyCode === 44 || e.key === 'PrintScreen' || e.code === 'PrintScreen') {
          console.log('🚨 PrintScreen detected - IMMEDIATE LOCKOUT!');
          detectionState.printScreenPressed = true;
          // Instant lockout for PrintScreen keypress
          triggerViolation('printscreen_immediate_block');
          return false;
        }
        
        // Windows Snipping Tool (Win + Shift + S) - IMMEDIATE LOCKOUT
        if ((e.metaKey || e.key === 'Meta') && e.shiftKey && (e.key === 'S' || e.key === 's' || e.keyCode === 83)) {
          console.log('🚨 SNIPPING TOOL BLOCKED - IMMEDIATE LOCKOUT!');
          triggerViolation('snipping_tool_immediate_block');
          return false;
        }
        
        // macOS screenshot shortcuts - IMMEDIATE LOCKOUT
        // Cmd + Shift + 3 (full screen)
        if (e.metaKey && e.shiftKey && (e.key === '3' || e.keyCode === 51)) {
          console.log('🚨 macOS FULL SCREENSHOT BLOCKED - IMMEDIATE LOCKOUT!');
          triggerViolation('macos_screenshot_full_immediate_block');
          return false;
        }
        
        // Cmd + Shift + 4 (selection) - IMMEDIATE LOCKOUT
        if (e.metaKey && e.shiftKey && (e.key === '4' || e.keyCode === 52)) {
          console.log('🚨 macOS SELECTION SCREENSHOT BLOCKED - IMMEDIATE LOCKOUT!');
          triggerViolation('macos_screenshot_selection_immediate_block');
          return false;
        }
        
        // Cmd + Shift + 5 (screenshot options) - IMMEDIATE LOCKOUT
        if (e.metaKey && e.shiftKey && (e.key === '5' || e.keyCode === 53)) {
          console.log('🚨 macOS SCREENSHOT OPTIONS BLOCKED - IMMEDIATE LOCKOUT!');
          triggerViolation('macos_screenshot_options_immediate_block');
          return false;
        }
        
        // Alt + PrintScreen (active window)
        if (e.altKey && (e.keyCode === 44 || e.key === 'PrintScreen')) {
          console.log('⚠️ Alt+PrintScreen detected');
          recordTrigger('alt_printscreen');
          return false;
        }
        
        // F12 (DevTools)
        if (e.keyCode === 123 || e.key === 'F12') {
          console.log('⚠️ F12 DevTools detected');
          e.preventDefault();
          recordTrigger('devtools_f12');
          return false;
        }
        
        // Ctrl+Shift+I (DevTools)
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 73 || e.key === 'I' || e.key === 'i')) {
          console.log('⚠️ Ctrl+Shift+I DevTools detected');
          e.preventDefault();
          recordTrigger('devtools_inspect');
          return false;
        }
        
        // Ctrl+Shift+C (Inspect Element)
        if (e.ctrlKey && e.shiftKey && (e.keyCode === 67 || e.key === 'C' || e.key === 'c')) {
          console.log('⚠️ Ctrl+Shift+C Inspect detected');
          e.preventDefault();
          recordTrigger('devtools_inspect_element');
          return false;
        }
      };
      
      const keyupHandler = function(e) {
        if (!fileViewerModal?.classList.contains('show')) return;

        // Release PrintScreen flag and fallback-trigger lockout on keyup
        if (e.keyCode === 44 || e.key === 'PrintScreen') {
          detectionState.printScreenPressed = false;
          // If keydown was missed, trigger the immediate lockout on keyup as well
          try { triggerViolation('printscreen_immediate_block_keyup'); } catch (err) { console.warn('triggerViolation not available on keyup:', err); }
        }
      };
      
      const beforePrintHandler = function(e) {
        if (!detectionState.active) return;
        
        console.log('⚠️ Print dialog detected');
        e.preventDefault();
        recordTrigger('print_dialog');
      };
      
      const afterPrintHandler = function(e) {
        if (!detectionState.active) return;
        console.log('Print dialog closed');
      };
      
      const contextmenuHandler = function(e) {
        if (!detectionState.active) return;
        
        e.preventDefault();
        e.stopPropagation();
        
        detectionState.contextmenuCount++;
        
        // Reset counter after 3 seconds
        if (detectionState.contextmenuResetTimer) {
          clearTimeout(detectionState.contextmenuResetTimer);
        }
        detectionState.contextmenuResetTimer = setTimeout(() => {
          detectionState.contextmenuCount = 0;
        }, 3000);
        
        // If user right-clicks multiple times quickly, it's suspicious
        if (detectionState.contextmenuCount >= CONFIG.CONTEXTMENU_THRESHOLD) {
          console.log('⚠️ Multiple context menu attempts');
          recordTrigger('contextmenu_spam');
          detectionState.contextmenuCount = 0; // Reset
        }
        
        return false;
      };
      
      const resizeHandler = function(e) {
        if (!detectionState.active) return;
        
        const now = Date.now();
        const currentWidth = window.innerWidth;
        const currentHeight = window.innerHeight;
        
        // Check if resize is significant
        const widthDelta = Math.abs(currentWidth - detectionState.lastResize.width);
        const heightDelta = Math.abs(currentHeight - detectionState.lastResize.height);
        const timeDelta = now - detectionState.lastResize.time;
        
        // Rapid significant resize (DevTools opening, snip tool)
        if (timeDelta > 0 && timeDelta < 1000 && 
            (widthDelta > CONFIG.RESIZE_THRESHOLD || heightDelta > CONFIG.RESIZE_THRESHOLD)) {
          console.log('⚠️ Suspicious window resize detected');
          recordTrigger('suspicious_resize');
        }
        
        detectionState.lastResize = {
          width: currentWidth,
          height: currentHeight,
          time: now
        };
      };
      
      const copyHandler = function(e) {
        if (!detectionState.active) return;
        
        console.log('⚠️ Copy attempt detected');
        e.preventDefault();
        e.stopPropagation();
        recordTrigger('copy_attempt');
        return false;
      };
      
      const cutHandler = function(e) {
        if (!detectionState.active) return;
        
        console.log('⚠️ Cut attempt detected');
        e.preventDefault();
        e.stopPropagation();
        recordTrigger('cut_attempt');
        return false;
      };
      
      // ========================================
      // Add blur detection for PrintScreen (fallback)
      // ========================================
      const blurHandler = function(e) {
        if (!detectionState.active) return;
        
        const now = Date.now();
        detectionState.lastBlurTime = now;
        
        console.log('👁️ Window blur detected (possible PrintScreen)');
        
        // If blur happens, assume possible screenshot attempt
        setTimeout(() => {
          if (document.hidden || !document.hasFocus()) {
            console.log('🚨 Suspicious blur pattern - possible screenshot');
            triggerViolation('suspicious_window_blur_screenshot_attempt');
          }
        }, 100);
      };
      
      const visibilityHandler = function(e) {
        if (!detectionState.active) return;
        
        if (document.hidden) {
          console.log('👁️ Document hidden (possible PrintScreen+Alt+Tab)');
          const now = Date.now();
          
          // If recently visible (rapid toggle = screenshot attempt)
          if (detectionState.lastVisibilityChange && 
              (now - detectionState.lastVisibilityChange) < 2000) {
            console.log('🚨 Rapid visibility change - possible screenshot');
            triggerViolation('rapid_visibility_change_screenshot_attempt');
          }
          
          detectionState.lastVisibilityChange = now;
        }
      };
      
      // ========================================
      // Register all event listeners
      // ========================================
      document.addEventListener('keydown', keydownHandler, true);
      document.addEventListener('keyup', keyupHandler, true);
      window.addEventListener('blur', blurHandler, true);
      document.addEventListener('visibilitychange', visibilityHandler, true);
      window.addEventListener('beforeprint', beforePrintHandler, true);
      window.addEventListener('afterprint', afterPrintHandler, true);
      document.addEventListener('contextmenu', contextmenuHandler, true);
      window.addEventListener('resize', resizeHandler, true);
      document.addEventListener('copy', copyHandler, true);
      document.addEventListener('cut', cutHandler, true);
      
      // Try to attach to iframe content if same-origin
      if (fileViewerFrame) {
        fileViewerFrame.addEventListener('load', function() {
          try {
            const iframeDoc = fileViewerFrame.contentDocument || fileViewerFrame.contentWindow.document;
            
            iframeDoc.addEventListener('keydown', keydownHandler, true);
            iframeDoc.addEventListener('keyup', keyupHandler, true);
            iframeDoc.addEventListener('contextmenu', contextmenuHandler, true);
            iframeDoc.addEventListener('copy', copyHandler, true);
            iframeDoc.addEventListener('cut', cutHandler, true);
            
            console.log('✓ Iframe content protection enabled');
          } catch (err) {
            console.log('Cannot access iframe content (cross-origin):', err.message);
          }
        });
      }
      
      // Store handlers for cleanup
      window.screenshotProtectionHandlers = {
        keydownHandler,
        keyupHandler,
        beforePrintHandler,
        afterPrintHandler,
        contextmenuHandler,
        resizeHandler,
        copyHandler,
        cutHandler
      };
      
      console.log('✅ Screenshot protection active (8 heuristics: keys, print, contextmenu, resize, copy, cut)');
    }
    
    /**
     * Disable screenshot detection and cleanup
     */
    function disableScreenshotDetection() {
      detectionState.active = false;
      detectionState.printScreenPressed = false;
      detectionState.triggers = [];
      
      console.log('🛡️ Screenshot detection deactivated');
      
      // Stop watermark
      stopWatermark();
      
      // Clear context menu reset timer
      if (detectionState.contextmenuResetTimer) {
        clearTimeout(detectionState.contextmenuResetTimer);
        detectionState.contextmenuResetTimer = null;
      }
      
      // Remove all event listeners
      if (window.screenshotProtectionHandlers) {
        const handlers = window.screenshotProtectionHandlers;
        
        if (handlers.keydownHandler) {
          document.removeEventListener('keydown', handlers.keydownHandler, true);
        }
        if (handlers.keyupHandler) {
          document.removeEventListener('keyup', handlers.keyupHandler, true);
        }
        if (handlers.beforePrintHandler) {
          window.removeEventListener('beforeprint', handlers.beforePrintHandler, true);
        }
        if (handlers.afterPrintHandler) {
          window.removeEventListener('afterprint', handlers.afterPrintHandler, true);
        }
        if (handlers.contextmenuHandler) {
          document.removeEventListener('contextmenu', handlers.contextmenuHandler, true);
        }
        if (handlers.resizeHandler) {
          window.removeEventListener('resize', handlers.resizeHandler, true);
        }
        if (handlers.copyHandler) {
          document.removeEventListener('copy', handlers.copyHandler, true);
        }
        if (handlers.cutHandler) {
          document.removeEventListener('cut', handlers.cutHandler, true);
        }
        
        window.screenshotProtectionHandlers = null;
      }
      
      // Reset overlay
      const screenshotOverlay = document.getElementById('screenshotWarningOverlay');
      if (screenshotOverlay) {
        screenshotOverlay.style.display = 'none';
        screenshotOverlay.innerHTML = ''; // Clear violation content if any
      }
      
      // Show iframe again
      const fileViewerFrame = document.getElementById('fileViewerFrame');
      if (fileViewerFrame) {
        fileViewerFrame.style.visibility = 'visible';
        fileViewerFrame.style.display = 'block';
        fileViewerFrame.style.opacity = '1';
      }
    }
    
    // File viewer function
    function viewMaterialFile(reviewerId, filename) {
      const fileViewerModal = new bootstrap.Modal(document.getElementById('fileViewerModal'));
      const fileViewerFrame = document.getElementById('fileViewerFrame');
      const fileViewerTitle = document.getElementById('fileViewerModalLabel');
      
      // Store reviewer ID and user ID for logging
      detectionState.currentReviewerId = reviewerId;
      detectionState.studentId = '<?php echo $user_id; ?>';
      
      // Set the iframe source to the view_material.php file with PDF optimization
      const viewerUrl = `../../materials_module/materials_backend/view_material.php?id=${encodeURIComponent(reviewerId)}#zoom=page-width&toolbar=0`;
      fileViewerFrame.src = viewerUrl;
      
      // Set title with filename - update just the filename span
      const fileNameSpan = document.getElementById('fileViewerFileName');
      if (fileNameSpan) {
        fileNameSpan.textContent = filename || 'File Viewer';
      } else {
        // Fallback if span not found
        fileViewerTitle.innerHTML = `<i class="bi bi-file-earmark" style="font-size: 1rem;"></i> <span>${filename || 'File Viewer'}</span>`;
      }

      // Show the modal first
      fileViewerModal.show();
      
      // Wait for modal to be fully shown before activating protection
      const modalElement = document.getElementById('fileViewerModal');
      modalElement.addEventListener('shown.bs.modal', function() {
        // Small delay to ensure everything is settled
        setTimeout(() => {
          initializeScreenshotDetection();
          console.log('🛡️ Screenshot protection active: PrintScreen triggers IMMEDIATELY');
        }, 100);
      }, { once: true });
      
      // Clean up when modal is hidden
      modalElement.addEventListener('hidden.bs.modal', function() {
        fileViewerFrame.src = '';
        disableScreenshotDetection();
        detectionState.currentReviewerId = null;
        detectionState.studentId = null;
      }, { once: true });
    }
    
    // Make function globally available
    window.viewMaterialFile = viewMaterialFile;
    
    // Console log AI recommendation status and materials
    console.log('=== EXAM RESULT DEBUG ===');
    console.log('User Type:', '<?php echo $user_type; ?>');
    console.log('User ID:', <?php echo $user_id; ?>);
    console.log('Is Outsider:', <?php echo $is_outsider ? 'true' : 'false'; ?>);
    console.log('AI Recommendation Available:', <?php echo $recommendation ? 'true' : 'false'; ?>);
    <?php if ($recommendation): ?>
    console.log('Predicted Band:', <?php echo json_encode($band_code ?? 'N/A'); ?>);
    console.log('Level Label:', <?php echo json_encode($level_label); ?>);
    console.log('Confidence Scores:', {
      weak: <?php echo $conf_weak ?? 0; ?>,
      developing: <?php echo $conf_developing ?? 0; ?>,
      strong: <?php echo $conf_strong ?? 0; ?>
    });
    <?php endif; ?>
    console.log('Weak Topics (< 75%):', <?php echo json_encode($weak_topics); ?>);
    console.log('Developing Topics:', <?php echo json_encode($developing_topics); ?>);
    console.log('Strong Topics (>= 75%):', <?php echo json_encode($strong_topics); ?>);
    console.log('Focus Topics (for materials):', <?php echo json_encode($focus_topics); ?>);
    console.log('Student Class IDs:', <?php echo json_encode($student_class_ids ?? []); ?>);
    console.log('User Course IDs:', <?php echo json_encode($user_course_ids ?? []); ?>);
    console.log('Total Material Groups Found:', <?php echo count($materials); ?>);
    console.log('Materials (grouped by groupid):', <?php echo json_encode($materials, JSON_PRETTY_PRINT); ?>);
    console.log('Note: Topics are analyzed using MPS criteria by predict_exam.py');
    console.log('========================');

    // Flashcard Overlay Functions
    let flashcardReviewer = null;

    function openFlashcardModal() {
      const attemptId = <?php echo (int)$attempt_id; ?>;
      const overlay = document.getElementById('flashcardOverlay');
      
      // Show overlay with animation
      overlay.style.display = 'flex';
      document.body.style.overflow = 'hidden'; // Prevent background scrolling

      // Show loading state
      document.getElementById('flashcardContainer').innerHTML = `
        <div class="text-center p-5">
          <div class="spinner-border" style="color: white; width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-3" style="color: white; font-size: 1.1rem;">Loading flashcards...</p>
        </div>
      `;

      // Fetch exam questions
      fetch('get_exam_questions.php?attempt_id=' + attemptId)
        .then(response => {
          console.log('Response status:', response.status);
          console.log('Response headers:', response.headers.get('Content-Type'));
          
          // First get the text to see what we're receiving
          return response.text().then(text => {
            console.log('Raw response:', text);
            
            // Try to parse as JSON
            try {
              const data = JSON.parse(text);
              return data;
            } catch (e) {
              console.error('JSON parse error:', e);
              throw new Error('Invalid JSON response. Server returned: ' + text.substring(0, 200));
            }
          });
        })
        .then(data => {
          console.log('Parsed data:', data);
          
          if (data.success && data.questions && data.questions.length > 0) {
            // Initialize flashcard reviewer
            flashcardReviewer = new FlashcardReviewer(data.questions, '#flashcardContainer');
          } else if (data.error) {
            // Show error from server
            document.getElementById('flashcardContainer').innerHTML = `
              <div class="text-center p-5" style="background: white; border-radius: 15px; max-width: 600px; margin: auto;">
                <i class="bi bi-exclamation-circle" style="font-size: 3rem; color: #ef4444;"></i>
                <h4 class="mt-3">Server Error</h4>
                <p>${data.error}</p>
                <button class="btn flashcard-btn mt-3" onclick="openFlashcardModal()">
                  <i class="bi bi-arrow-clockwise"></i> Try Again
                </button>
              </div>
            `;
          } else {
            document.getElementById('flashcardContainer').innerHTML = `
              <div class="text-center p-5" style="background: white; border-radius: 15px; max-width: 500px; margin: auto;">
                <i class="bi bi-exclamation-triangle" style="font-size: 3rem; color: #f59e0b;"></i>
                <h4 class="mt-3">No Questions Found</h4>
                <p>There are no questions available for this exam attempt.</p>
              </div>
            `;
          }
        })
        .catch(error => {
          console.error('Error loading flashcards:', error);
          document.getElementById('flashcardContainer').innerHTML = `
            <div class="text-center p-5" style="background: white; border-radius: 15px; max-width: 600px; margin: auto;">
              <i class="bi bi-x-circle" style="font-size: 3rem; color: #ef4444;"></i>
              <h4 class="mt-3">Error Loading Flashcards</h4>
              <p style="word-break: break-word;">${error.message}</p>
              <button class="btn flashcard-btn mt-3" onclick="openFlashcardModal()">
                <i class="bi bi-arrow-clockwise"></i> Try Again
              </button>
            </div>
          `;
        });
    }

    function closeFlashcardOverlay() {
      const overlay = document.getElementById('flashcardOverlay');
      overlay.style.display = 'none';
      document.body.style.overflow = ''; // Restore background scrolling
      
      // Clean up flashcard reviewer
      flashcardReviewer = null;
      document.getElementById('flashcardContainer').innerHTML = `
        <div class="text-center p-5">
          <div class="spinner-border" style="color: white; width: 3rem; height: 3rem;" role="status">
            <span class="visually-hidden">Loading...</span>
          </div>
          <p class="mt-3" style="color: white; font-size: 1.1rem;">Loading flashcards...</p>
        </div>
      `;
    }

    // Close overlay on Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        const overlay = document.getElementById('flashcardOverlay');
        if (overlay.style.display === 'flex') {
          closeFlashcardOverlay();
        }
      }
    });

    // Make functions globally available
    window.openFlashcardModal = openFlashcardModal;
    window.closeFlashcardOverlay = closeFlashcardOverlay;

    // Prevent going back to exam page
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }

    // Show celebration animation for passed exams (placeholder only)
    <?php if ($passed): ?>
    window.onload = function() {
        const duration = 3 * 1000;
        const animationEnd = Date.now() + duration;

        function randomInRange(min, max) {
            return Math.random() * (max - min) + min;
        }

        const interval = setInterval(function() {
            const timeLeft = animationEnd - Date.now();
            if (timeLeft <= 0) {
                return clearInterval(interval);
            }
            const particleCount = 50 * (timeLeft / duration);
            // You can plug in a confetti library here if you want
        }, 250);
    };
    <?php endif; ?>
  </script>
  <script src="../../assets/js/theme.js"></script>
</body>
</html>
```
 