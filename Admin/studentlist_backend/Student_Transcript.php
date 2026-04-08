<?php
session_start();

// Check if admin is viewing or if it's the actual student/outsider
$isAdminViewing = isset($_SESSION['admin_id']) && isset($_GET['studentid']);

if (!$isAdminViewing && !isset($_SESSION['student_id']) && !isset($_SESSION['outsider_id'])) {
    header('Location: ../login_module/Student_Login.php');
    exit();
}

// Determine user type and ID
if ($isAdminViewing) {
    $userId = intval($_GET['studentid']);
    $userType = 'student'; // Admin can only view students from StudentList
} else {
    $userId = isset($_SESSION['student_id']) ? $_SESSION['student_id'] : $_SESSION['outsider_id'];
    $userType = isset($_SESSION['student_id']) ? 'student' : 'outsider';
}

require_once('../../db_connect.php');

// Get user information (student or outsider)
$userInfo = [];
try {
    if ($userType === 'student') {
        $stmt = $conn->prepare("SELECT s.studentid as userid, s.fname, s.lname, s.mi, s.profile, a.email 
                               FROM student s 
                               LEFT JOIN account a ON s.accountid = a.accountid 
                               WHERE s.studentid = ?");
    } else {
        $stmt = $conn->prepare("SELECT o.outsiderid as userid, o.fname, o.lname, o.mi, o.profile, o.organization, a.email 
                               FROM outsider o 
                               LEFT JOIN account a ON o.accountid = a.accountid 
                               WHERE o.outsiderid = ?");
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $userInfo = $result->fetch_assoc();
    }
    $stmt->close();
} catch (Exception $e) {
    // Handle error silently
}

// Set the user's full name for display (backward compatibility)
if (!empty($userInfo)) {
    $_SESSION['user_name'] = $userInfo['fname'] . ' ' . $userInfo['lname'];
}

// For backward compatibility
$studentId = $userId;
$studentInfo = $userInfo;

// Fetch user's exam attempts with more exam details
$exam_attempts = [];
$userIdColumn = ($userType === 'student') ? 'a.studentid' : 'a.outsiderid';
$stmt = $conn->prepare("
    SELECT 
        a.attemptid,
        a.examid,
        a.score,
        a.total_items,
        a.percentage,
        a.attempt_date,
        e.exam_name,
        e.duration,
        e.status,
        e.date_uploaded,
        e.visibleto,
        CASE 
            WHEN e.facultyid IS NULL THEN 'Admin'
            ELSE 'Faculty'
        END as exam_type,
        CASE
            WHEN uc.courseid = 1 THEN 'General Education'
            WHEN uc.courseid = 2 THEN 'Professional Education' 
            WHEN uc.courseid = 3 THEN 'Specialization'
            ELSE 'Other'
        END as category,
        ROW_NUMBER() OVER (PARTITION BY a.examid ORDER BY a.attemptid ASC) as attempt_number
    FROM attempt a
    JOIN exam e ON a.examid = e.examid
    LEFT JOIN user_course uc ON e.usercourseid = uc.usercourseid
    WHERE $userIdColumn = ?
    ORDER BY a.attempt_date DESC
");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $exam_attempts[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>LET PRO Student Exam</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css"/>
  <link rel="stylesheet" href="../Student_Dashboard.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      /* fallback if theme var is not set */
      --primary-color: #03324a;
    }

    body, html {
      height: 100%;
      margin: 0;
      background: #f4f7fb; /* very light blue/white */
      overflow: hidden;
      color: #071927; /* dark blue-ish text */
    }

    .main-content {
      margin-left: 220px;
      margin-top: 15px;
      padding: 24px 20px 24px 20px;
      background: #f8f9fa;
      min-height: 100vh;
      overflow-y: auto;
    }

    /* MAIN CARD */
    .transcript-container {
      max-width: 95%;
      margin: 0 auto 32px auto;
      background: #ffffff;
      border-radius: 16px;
      padding: 0 24px 26px 24px;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.10);
      border: 1px solid #e3e8f0;
    }

    /* HEADER */
    .transcript-header {
      width: 77%;
      max-width: 1000px;
      margin: 0 auto 1.5rem auto;
      padding: 0;
      box-sizing: border-box;
      text-align: center;
      position: relative;
      z-index: 1;
      margin-top: -5px;
    }

    .transcript-title-group h1 {
      font-size: 1.6rem;
      font-weight: 700;
      color: #03324a;
      margin: 0;
      letter-spacing: 0.5px;
      background: white;
      border: 2px solid #03324a;
      border-radius: 12px;
      padding: 15px 30px;
      box-shadow: 0 3px 10px rgba(3, 50, 74, 0.08);
      transition: all 0.3s ease;
    }

    .transcript-title-group h1:hover {
      box-shadow: 0 5px 15px rgba(3, 50, 74, 0.12);
      transform: translateY(-1px);
    }

    .transcript-subtitle {
      display: none;
    }

    .transcript-controls {
      display: flex;
      justify-content: space-between;
      align-items: center;
      width: 77%;
      max-width: 1000px;
      margin: 0 auto 1.5rem auto;
      padding: 0;
      gap: 16px;
    }

    .controls-left {
      display: flex;
      gap: 16px;
      flex: 1;
      align-items: center;
    }

    .transcript-search {
      flex: 1;
      max-width: none;
    }

    .transcript-search input {
      width: 100%;
      border-radius: 12px;
      border: 2px solid #03324a;
      padding: 10px 16px;
      font-size: 0.95rem;
      background: #fff;
      color: #03324a;
      box-shadow: 0 2px 6px rgba(3, 50, 74, 0.08);
      transition: all 0.3s ease;
    }

    .transcript-search input:focus {
      outline: none;
      box-shadow: 0 4px 12px rgba(3, 50, 74, 0.15);
      border-color: #03324a;
    }

    .transcript-filter {
      display: flex;
      gap: 12px;
      align-items: center;
      flex-shrink: 0;
    }

    .filter-select {
      border-radius: 12px;
      border: 2px solid #03324a;
      padding: 10px 16px;
      font-size: 0.95rem;
      background: #fff;
      color: #03324a;
      box-shadow: 0 2px 6px rgba(3, 50, 74, 0.08);
      transition: all 0.3s ease;
      cursor: pointer;
      min-width: 200px;
      white-space: nowrap;
    }

    .filter-select:focus {
      outline: none;
      box-shadow: 0 4px 12px rgba(3, 50, 74, 0.15);
    }



    /* STATS - SIMPLE, CLEAN */
    .stats-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
      margin-bottom: 20px;
      margin-top: 20px;
    }

    .stat-card {
      background: #f7f9fc;
      border-radius: 12px;
      padding: 12px 14px;
      border: 1px solid #dde3ee;
    }

    .stat-label {
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #6b7c92;
      margin-bottom: 4px;
    }

    .stat-number {
      font-size: 1.6rem;
      font-weight: 700;
      color: var(--primary-color);
      line-height: 1.1;
    }

    .stat-note {
      font-size: 0.78rem;
      color: #6b7c92;
      margin-top: 2px;
    }

    /* EXAM SECTION */
    .exam-section {
      background: #ffffff;
      border-radius: 12px;
      border: 1px solid #dde3ee;
      box-shadow: 0 8px 20px rgba(0,0,0,0.06);
      overflow: hidden;
    }

    .section-title {
      padding: 10px 16px;
      background: var(--primary-color);
      color: #ffffff;
      font-size: 0.9rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .section-title i {
      font-size: 1.1rem;
    }

    .exam-table-wrapper {
      padding: 10px 14px 14px 14px;
    }

    /* TABLE */
    .table {
      margin-bottom: 0;
      border-collapse: separate;
      border-spacing: 0;
    }

    .table thead th {
      border-bottom: 1px solid #dde3ee;
      background: #f7f9fc;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      font-weight: 600;
      color: #4a6074;
      padding: 8px 10px;
    }

    .table tbody tr.exam-row {
      transition: background 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    }

    .table tbody tr.exam-row:nth-child(even) {
      background-color: #fcfdff;
    }

    .table tbody tr.exam-row:hover {
      background: #f2f6fd;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      transform: translateY(-1px);
    }

    .table tbody td {
      padding: 10px;
      border-top: 1px solid #edf1f7;
      vertical-align: middle;
      font-size: 0.9rem;
      color: #223549;
    }

    .exam-name-text {
      font-weight: 500;
      color: #1c3044;
    }

    .exam-name-text small {
      display: block;
      font-size: 0.75rem;
      color: #6b7c92;
    }

    /* DATE/TIME PILL */
    .pill-soft {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 10px;
      border-radius: 999px;
      background: #f2f6fd;
      border: 1px solid #dde3ee;
      font-size: 0.8rem;
      color: #23405a;
    }

    .pill-soft i {
      font-size: 0.9rem;
      color: var(--primary-color);
    }

    /* PROGRESS */
    .progress {
      height: 14px;
      border-radius: 999px;
      background-color: #e3e9f5;
      box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);
    }

    .progress-bar {
      background-color: var(--primary-color);
      font-size: 0.75rem;
      font-weight: 600;
      color: #ffffff;
    }

    /* SCORE BADGE */
    .score-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 6px 12px;
      border-radius: 999px;
      background-color: var(--primary-color);
      color: #ffffff;
      font-weight: 600;
      font-size: 0.9rem;
      box-shadow: 0 6px 16px rgba(0,0,0,0.20);
    }

    /* EMPTY STATE */
    .empty-state {
      padding: 32px 20px;
      text-align: center;
    }

    .empty-icon {
      font-size: 2.5rem;
      display: inline-flex;
      width: 70px;
      height: 70px;
      border-radius: 50%;
      align-items: center;
      justify-content: center;
      margin-bottom: 10px;
      background: #f2f6fd;
      color: var(--primary-color);
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }

    .empty-state h4 {
      margin-top: 6px;
      font-weight: 600;
      color: #1c3044;
    }

    .empty-state p {
      margin: 4px 0 0 0;
      font-size: 0.9rem;
      color: #4a6074;
    }

    .empty-state a {
      color: var(--primary-color);
      text-decoration: underline;
      font-weight: 500;
    }

    /* THEME SUPPORT (for sidebar + overall system) – same blue as sidebar */
    .theme-default {
      --primary-color: #03324a;
      --secondary-color: #7c929f;
      --accent-color: #b36a2e;
    }

    .theme-blue {
      --primary-color: #1a4b84;
      --secondary-color: #4682b4;
      --accent-color: #00bfff;
    }

    .theme-green {
      --primary-color: #2e5339;
      --secondary-color: #588157;
      --accent-color: #90a955;
    }

    .theme-purple {
      --primary-color: #4a266a;
      --secondary-color: #7b4b94;
      --accent-color: #9f86c0;
    }

    /* Apply theme colors to SIDEBAR ONLY (unchanged behavior) */
    .sidebar-lower {
      background: var(--primary-color) !important;
    }

    .sidebar .nav-link.active, 
    .sidebar .nav-link:hover {
      background: var(--secondary-color) !important;
    }

    .sidebar .profile-pic i {
      color: var(--primary-color) !important;
    }

    .sidebar .logout:hover {
      color: var(--accent-color) !important;
    }

    /* RESPONSIVE */
    @media (max-width: 768px) {
      .main-content {
        margin-left: 0;
        padding: 16px;
      }

      .transcript-container {
        padding: 16px 14px 20px 14px;
      }

      .transcript-header {
        width: 95%;
      }

      .transcript-title-group h1 {
        font-size: 1.3rem;
        padding: 12px 20px;
      }

      .transcript-controls {
        width: 95%;
        flex-direction: column;
        gap: 12px;
      }

      .controls-left {
        width: 100%;
        flex-direction: column;
      }

      .transcript-search {
        max-width: 100%;
      }

      .transcript-filter {
        width: 100%;
        flex-direction: column;
      }

      .filter-select {
        width: 100%;
      }

      .table thead {
        display: none;
      }

      .table tbody tr.exam-row {
        display: block;
      }

      .table tbody td {
        display: block;
        border-top: none;
        border-bottom: 1px solid #edf1f7;
      }

      .table tbody tr.exam-row td:last-child {
        border-bottom: none;
      }
    }
  </style>
</head>
<body>
  <?php if (!$isAdminViewing): ?>
  <!-- SIDEBAR (Only show for student/outsider viewing their own) -->
  <div class="sidebar">
    <div class="sidebar-upper">
      <div class="logo">
        <img src="/assets/images/letpro.png" alt="LET PRO Logo" />
      </div>
    </div>
    <div class="sidebar-lower">
      <div class="profile-section">
        <div class="profile-pic">
          <?php if (!empty($userInfo['profile'])): ?>
            <img src="../get_profile_picture.php?id=<?php echo $userId; ?>&type=<?php echo $userType; ?>" 
                 alt="Profile Picture" 
                 style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
          <?php else: ?>
            <i class="bi bi-person"></i>
          <?php endif; ?>
        </div>
        <a class="profile-name" href="../profile_module/profile.php"><?php 
          echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') : '';
        ?></a>
      </div>
      <div class="nav-divider"></div>
      <div class="nav flex-column w-100">
        <a class="nav-link" href="../Student_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
        <a class="nav-link" href="../exam_module/Student_Exam.php"><i class="bi bi-journal-text"></i> Exams</a>
        <a class="nav-link active" href="Student_Transcript.php"><i class="bi bi-list-columns"></i> Transcript</a>
        <a class="nav-link" href="../announcement_module/Student_Announcements.php"><i class="bi bi-megaphone"></i> Announcements</a>
        <a class="nav-link" href="../faq_module/Student_FAQ.php"><i class="bi bi-question-circle"></i> FAQ</a>
        <a class="nav-link" href="../setting_module/Student_Settings.php"><i class="bi bi-gear"></i> Settings</a>
      </div>
      <div class="nav-divider" style="margin-top:20px;"></div>

      <a class="logout mt-auto" href="../logout.php">
        <i class="bi bi-box-arrow-left"></i>
        <span>LOG OUT</span>
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- MAIN CONTENT (NEW DESIGN) -->
  <div class="main-content" <?php if ($isAdminViewing): ?>style="margin-left: 0; padding: 2rem;"<?php endif; ?>>
    <!-- Header outside card -->
    <div class="transcript-header">
      <div class="transcript-title-group">
        <h1>Academic Transcript</h1>
      </div>
    </div>

    <!-- Search and Filter Controls -->
    <div class="transcript-controls">
      <div class="controls-left">
        <div class="transcript-search">
          <input type="text" id="transcriptSearch" placeholder="Search by exam name..." />
        </div>
        <div class="transcript-filter">
          <select id="categoryFilter" class="filter-select">
            <option value="all">All Categories</option>
            <option value="General Education">General Education</option>
            <option value="Professional Education">Professional Education</option>
            <option value="Specialization">Specialization</option>
          </select>
          <select id="statusFilter" class="filter-select">
            <option value="all">All Results</option>
            <option value="passed">Passed</option>
            <option value="failed">Failed</option>
          </select>
        </div>
      </div>
    </div>

    <div class="transcript-container">
      
      <?php if (!empty($exam_attempts)): ?>
        <div class="stats-summary">
          <div class="stat-card">
            <div class="stat-label">Exams Completed</div>
            <div class="stat-number"><?php echo count($exam_attempts); ?></div>
            <div class="stat-note">Total attempts recorded</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Average Score</div>
            <div class="stat-number">
              <?php echo number_format(array_sum(array_column($exam_attempts, 'percentage')) / count($exam_attempts), 1); ?>%
            </div>
            <div class="stat-note">Across all completed exams</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Highest Score</div>
            <div class="stat-number">
              <?php echo number_format(max(array_column($exam_attempts, 'percentage')), 1); ?>%
            </div>
            <div class="stat-note">Your best exam performance</div>
          </div>
          <div class="stat-card">
            <div class="stat-label">Passed (75%+)</div>
            <div class="stat-number">
              <?php echo count(array_filter($exam_attempts, function($attempt) { return $attempt['percentage'] >= 75; })); ?>
            </div>
            <div class="stat-note">Exams meeting the passing mark</div>
          </div>
        </div>
      <?php endif; ?>

      <div class="exam-section">
        <div class="section-title">
          <i class="bi bi-journal-check"></i>
          <span>Completed Examinations</span>
        </div>
        <div class="exam-table-wrapper">
          <?php if (!empty($exam_attempts)): ?>
            <div class="table-responsive">
              <table class="table align-middle">
                <thead>
                  <tr>
                    <th scope="col">
                      <i class="bi bi-journal-text me-1"></i> Examination
                    </th>
                    <th scope="col" class="text-center">
                      <i class="bi bi-tag me-1"></i> Category
                    </th>
                    <th scope="col" class="text-center">
                      <i class="bi bi-clock me-1"></i> Duration
                    </th>
                    <th scope="col" class="text-center">
                      <i class="bi bi-calendar-date me-1"></i> Date Taken
                    </th>
                    <th scope="col" class="text-center">
                      <i class="bi bi-graph-up me-1"></i> Performance
                    </th>
                    <th scope="col" class="text-center">
                      <i class="bi bi-trophy me-1"></i> Score
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($exam_attempts as $attempt): ?>
                    <tr class="exam-row"
                        data-exam-name="<?php echo htmlspecialchars($attempt['exam_name']); ?>"
                        data-category="<?php echo htmlspecialchars($attempt['category'] ?? 'Other'); ?>"
                        data-passed="<?php echo $attempt['percentage'] >= 75 ? 'true' : 'false'; ?>"
                        onclick="viewExamResult(<?php echo $attempt['examid']; ?>, <?php echo $attempt['attemptid']; ?>, <?php echo $attempt['score']; ?>, <?php echo $attempt['total_items']; ?>, <?php echo $attempt['percentage']; ?>)"
                        style="cursor: pointer;">
                      <td>
                        <div class="d-flex flex-column">
                          <span class="exam-name-text">
                            <?php echo htmlspecialchars($attempt['exam_name']); ?>
                          </span>
                          <small><?php echo htmlspecialchars($attempt['exam_type'] ?? 'Unknown'); ?> Exam • Attempt #<?php echo $attempt['attempt_number']; ?></small>
                        </div>
                      </td>
                      <td class="text-center">
                        <span class="pill-soft">
                          <i class="bi bi-bookmark"></i>
                          <?php echo htmlspecialchars($attempt['category'] ?? 'Other'); ?>
                        </span>
                      </td>
                      <td class="text-center">
                        <span class="pill-soft">
                          <i class="bi bi-stopwatch"></i>
                          <?php 
                          if (!empty($attempt['duration'])) {
                              $duration = $attempt['duration'];
                              // Handle both "HH:MM:SS" and minute formats
                              if (strpos($duration, ':') !== false) {
                                  $parts = explode(':', $duration);
                                  $hours = (int)$parts[0];
                                  $minutes = (int)$parts[1];
                                  if ($hours > 0) {
                                      echo $hours . 'h ' . $minutes . 'm';
                                  } else {
                                      echo $minutes . ' min';
                                  }
                              } else {
                                  echo $duration . ' min';
                              }
                          } else {
                              echo 'N/A';
                          }
                          ?>
                        </span>
                      </td>
                      <td class="text-center">
                        <span class="pill-soft">
                          <i class="bi bi-calendar-event"></i>
                          <?php echo date('M d, Y', strtotime($attempt['attempt_date'])); ?>
                        </span>
                      </td>
                      <td class="text-center">
                        <div class="progress mx-auto" style="max-width: 220px;">
                          <div class="progress-bar"
                               role="progressbar"
                               style="width: <?php echo $attempt['percentage']; ?>%"
                               aria-valuenow="<?php echo $attempt['percentage']; ?>"
                               aria-valuemin="0"
                               aria-valuemax="100">
                            <?php echo number_format($attempt['percentage'], 1); ?>%
                          </div>
                        </div>
                      </td>
                      <td class="text-center">
                        <span class="score-badge">
                          <?php echo $attempt['score']; ?>/<?php echo $attempt['total_items']; ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="empty-state">
              <div class="empty-icon">
                <i class="bi bi-journal-x"></i>
              </div>
              <h4>No Examinations Completed</h4>
              <p>
                You haven’t taken any exams yet. Visit the
                <a href="Student_Exam.php">Exams</a> section to get started.
              </p>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // keep your theme selector working
    document.addEventListener('DOMContentLoaded', function() {
        const savedTheme = localStorage.getItem('colorTheme') || 'default';
        document.body.className = `theme-${savedTheme}`;

        // Search and Filter functionality
        const searchInput = document.getElementById('transcriptSearch');
        const categoryFilter = document.getElementById('categoryFilter');
        const statusFilter = document.getElementById('statusFilter');
        const examRows = document.querySelectorAll('.exam-row');

        function filterExams() {
            const searchTerm = searchInput.value.toLowerCase();
            const selectedCategory = categoryFilter.value;
            const selectedStatus = statusFilter.value;

            examRows.forEach(row => {
                const examName = row.getAttribute('data-exam-name').toLowerCase();
                const category = row.getAttribute('data-category');
                const passed = row.getAttribute('data-passed') === 'true';

                // Check search match
                const matchesSearch = examName.includes(searchTerm);

                // Check category filter
                const matchesCategory = selectedCategory === 'all' || category === selectedCategory;

                // Check status filter
                let matchesStatus = true;
                if (selectedStatus === 'passed') {
                    matchesStatus = passed;
                } else if (selectedStatus === 'failed') {
                    matchesStatus = !passed;
                }

                // Show/hide row based on all filters
                if (matchesSearch && matchesCategory && matchesStatus) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });

            // Check if any rows are visible in each section
            document.querySelectorAll('.exam-section').forEach(section => {
                const visibleRows = section.querySelectorAll('.exam-row[style=""], .exam-row:not([style*="display: none"])');
                const noResultsMsg = section.querySelector('.no-results-message');
                
                if (visibleRows.length === 0) {
                    if (!noResultsMsg) {
                        const msg = document.createElement('tr');
                        msg.className = 'no-results-message';
                        msg.innerHTML = '<td colspan="5" class="text-center text-muted" style="padding: 30px;">No exams match your search criteria.</td>';
                        section.querySelector('tbody').appendChild(msg);
                    }
                } else {
                    if (noResultsMsg) {
                        noResultsMsg.remove();
                    }
                }
            });
        }

        // Add event listeners
        if (searchInput) searchInput.addEventListener('input', filterExams);
        if (categoryFilter) categoryFilter.addEventListener('change', filterExams);
        if (statusFilter) statusFilter.addEventListener('change', filterExams);
    });

    function viewExamResult(examId, attemptId, score, totalItems, percentage) {
        <?php if ($isAdminViewing): ?>
        // Admin viewing - open exam result in new window/tab
        const studentId = <?php echo $userId; ?>;
        window.open(`exam_result.php?studentid=${studentId}&examid=${examId}`, '_blank');
        <?php else: ?>
        // Student viewing their own - navigate to exam result
        window.location.href = `../exam_module/exam_backend/exam_result.php?id=${examId}&attempt=${attemptId}&score=${score}&total=${totalItems}&percentage=${percentage}`;
        <?php endif; ?>
    }
  </script>
</body>
</html>
