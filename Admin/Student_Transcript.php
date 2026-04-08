<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: Student_Login.php');
    exit();
}

require_once('../db_connect.php');

$student_id = $_SESSION['student_id'];

// Fetch student's exam attempts
$exam_attempts = [];
$stmt = $conn->prepare('
    SELECT 
        a.attemptid,
        a.examid,
        a.score,
        a.total_items,
        a.percentage,
        a.attempt_date,
        e.exam_name
    FROM attempt a
    JOIN exam e ON a.examid = e.examid
    WHERE a.studentid = ?
    ORDER BY a.attempt_date DESC
');
$stmt->bind_param('i', $student_id);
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&display=swap" rel="stylesheet">
  <style>
    body, html {
      height: 100%;
      margin: 0;
      background: #fff;
      overflow: hidden; /* Prevent scrolling */
    }
    .sidebar {
      background: transparent; /* Change to transparent, we'll use gradients/sections */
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
      background: #03324a;
      width: 100%;
      flex: 1 1 auto;
      display: flex;
      flex-direction: column;
      align-items: center;
      border-top-left-radius: 0;
      border-top-right-radius: 0;
      min-height: 0;
      position: relative;
      padding-top: 32px; /* Added for extra height at the top */
      padding-bottom: 24px; /* Added for extra height at the bottom */
    }
    .sidebar .logo {
      margin-top: 32px;
      margin-bottom: 18px;
      text-align: center;
    }
    .sidebar .logo img {
      width: 150px;
      margin-bottom: 0.2rem;
    }
    .sidebar .logo .subtitle {
      display: none;
    }
    .sidebar .profile-section {
      display: flex;
      align-items: center;
      gap: 12px;
      width: 100%;
      padding: 0;
      margin-bottom: 12px;
      margin-top: 0;
      justify-content: center;
    }
    
    .sidebar .profile-pic {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      border: none;
    }
    .sidebar .profile-pic i {
      font-size: 1.2rem;
      color: #03324a;
    }
    .sidebar .profile-name {
      font-size: 1.08rem;
      color: #fff;
      font-weight: 600;
      letter-spacing: 0.2px;
      flex: 1 1 auto;
      margin: 0;
      padding: 0;
      text-align: left;
      display: block;
    }
    .sidebar .profile-name-blue {
      display: none;
    }
    .sidebar .divider {
      width: 85%;
      height: 1px;
      background: #e5e5e5;
      margin: 10px auto 10px auto;
      border-radius: 2px;
    }
    .sidebar .nav {
      width: 100%;
      flex: 1 1 auto;
      margin-top: 18px;
    }
    .sidebar .nav-divider {
      width: 85%;
      height: 1px;
      background: #e5e5e5;
      margin: 18px auto 18px auto;
      border-radius: 2px;
    }
    .sidebar .nav-link {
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
    }
    .sidebar .nav-link.active, .sidebar .nav-link:hover {
      background: #7c929f;
      color: #fff;
      font-weight: 600;
      border-radius: 30px;
    }
    .sidebar .nav-link .bi {
      font-size: 1.2rem;
    }
    .sidebar .logout {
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
      text-decoration: none; /* Add this line */
    }
    .sidebar .logout:hover {
      color: #b36a2e;
    }
    .sidebar .logout-divider {
      display: none;
    }
    .main-content {
      margin-left: 250px;
      margin-top: 15px;
      padding: 20px 40px 0 40px;
      background: #fff;
      height: 100vh;
      overflow-y: auto;
    }
    /* Professional Transcript Styles */
    .transcript-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 30px 40px;
      padding-bottom: 80px;
      background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
      min-height: calc(100vh - 60px);
    }

    .transcript-header {
      text-align: center;
      margin-bottom: 50px;
      padding: 40px 0;
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
      border-radius: 15px;
      color: white;
      box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }

    .transcript-header h1 {
      font-family: 'Playfair Display', serif;
      font-size: 3.2rem;
      font-weight: 700;
      margin-bottom: 15px;
      text-shadow: 0 2px 4px rgba(0,0,0,0.1);
      letter-spacing: -0.5px;
      color: #ffffff;
    }

    .transcript-subtitle {
      font-size: 1.1rem;
      opacity: 0.9;
      margin: 0;
      font-weight: 300;
      color: #ffffff;
    }

    .exam-section {
      background: white;
      border-radius: 15px;
      box-shadow: 0 5px 30px rgba(0,0,0,0.08);
      padding: 0;
      margin-bottom: 30px;
      overflow: hidden;
      border: 1px solid #e9ecef;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .exam-section:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 40px rgba(0,0,0,0.12);
    }

    .section-title {
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
      color: white;
      padding: 20px 30px;
      margin: 0;
      font-weight: 600;
      font-size: 1.1rem;
      letter-spacing: 0.5px;
      display: flex;
      align-items: center;
      text-transform: uppercase;
    }

    /* Bootstrap Table Customizations */
    .table {
      margin-bottom: 0;
      border-collapse: separate;
      border-spacing: 0;
      width: 100%;
      table-layout: fixed;
    }

    .table thead th {
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      color: #495057;
      font-weight: 600;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      padding: 15px 12px;
      border-bottom: 2px solid #dee2e6;
    }

    .table thead th:nth-child(1) { width: 35%; }
    .table thead th:nth-child(2) { width: 18%; }
    .table thead th:nth-child(3) { width: 12%; }
    .table thead th:nth-child(4) { width: 25%; }
    .table thead th:nth-child(5) { width: 10%; }

    .exam-row {
      transition: all 0.3s ease;
      border-left: 4px solid transparent;
    }

    .exam-row:hover {
      background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
      border-left: 4px solid var(--accent-color);
      transform: translateX(5px);
      box-shadow: 0 3px 15px rgba(0,0,0,0.1);
    }

    .exam-row td {
      padding: 15px 12px;
      vertical-align: middle;
    }

    .exam-icon {
      font-size: 1.2rem;
    }

    .progress {
      background-color: #e9ecef;
      border: 1px solid #dee2e6;
    }

    .progress-bar {
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
      font-size: 0.8rem;
      font-weight: 600;
      color: white;
      text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }

    .badge {
      font-size: 0.85rem;
      padding: 6px 10px;
    }

    .bg-light.text-dark {
      background-color: #f8f9fa !important;
      color: #495057 !important;
      border: 1px solid #dee2e6 !important;
    }

    .bg-primary {
      background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
      border: none !important;
    }

    .stats-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }

    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.08);
      text-align: center;
      border: 1px solid #e9ecef;
      transition: transform 0.3s ease;
    }

    .stat-card:hover {
      transform: translateY(-5px);
    }

    .stat-number {
      font-size: 2.5rem;
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 10px;
    }

    .stat-label {
      color: #6c757d;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      font-size: 0.9rem;
    }

    .exam-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px solid #E8E8E8;
      cursor: pointer;
      transition: all 0.3s ease;
      border-radius: 5px;
      margin: 0 -10px;
      padding-left: 10px;
      padding-right: 10px;
    }

    .exam-item:hover {
      background-color: #f8f9fa;
      transform: translateX(5px);
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }

    .exam-item:last-child {
      border-bottom: none;
    }

    .exam-item.clickable {
      cursor: pointer;
    }

    .exam-item.clickable:hover .exam-name {
      color: var(--accent-color);
      font-weight: 600;
    }

    .exam-name {
      flex: 1;
    }

    .exam-date {
      margin: 0 20px;
      color: #666;
      font-size: 0.9rem;
    }

    .exam-progress {
      width: 200px;  /* Increased from 150px */
      height: 8px;
      background: #E8E8E8;
      border-radius: 4px;
      margin: 0 20px;
    }

    .progress-bar,
    .completed-bar {
      height: 100%;
      background: #002642;
      border-radius: 4px;
    }

    .exam-time {
      width: 80px;
      text-align: right;
      color: #666;
      font-size: 0.9rem;
    }

    .completed-bar {
      background: #03324a;
    }

    /* Theme Variations */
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

    /* Apply theme colors */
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

    /* Add !important to theme-sensitive elements */
    .sidebar .logout:hover {
        color: var(--accent-color) !important;
    }

    .transcript-header h1 {
        color: #ffffff !important;
    }

    .section-title {
        background: var(--primary-color) !important;
    }

    .progress-bar,
    .completed-bar {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%) !important;
    }

    .exam-name {
        color: var(--primary-color);
    }

    .exam-section {
        border: 1px solid var(--secondary-color);
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="sidebar-upper">
      <div class="logo">
        <img src="../assets/images/letpro.png" alt="LET PRO Logo" />
      </div>
    </div>
    <div class="sidebar-lower">
      <div class="profile-section">
        <div class="profile-pic">
          <i class="bi bi-person"></i>
        </div>
        <div class="profile-name"><?php 
          echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') : '';
      ?></div>
      </div>
      <div class="nav-divider"></div>
      <div class="nav flex-column w-100">
        <a class="nav-link" href="Student_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
        <a class="nav-link" href="Student_Exam.php"><i class="bi bi-journal-text"></i> Exams</a>
        <a class="nav-link active" href="#"><i class="bi bi-list-columns"></i> Transcript</a>
        <a class="nav-link" href="Student_Leaderboard.php"><i class="bi bi-star"></i> Leaderboard</a>
        <a class="nav-link" href="Student_Settings.php"><i class="bi bi-gear"></i> Settings</a>
        <div class="nav-divider" style="margin-top:20px;"></div>
      </div>

        <a class="logout mt-auto" href="Student_Login.php">
            <i class="bi bi-box-arrow-left"></i>
            <span>LOG OUT</span>
        </a>
    </div>
  </div>

  <div class="main-content">
    <div class="transcript-container">
      <div class="transcript-header">
        <h1>Academic Transcript</h1>
        <p class="transcript-subtitle">Review your exam performance and academic progress</p>
      </div>

      <?php if (!empty($exam_attempts)): ?>
        <!-- Statistics Summary -->
        <div class="stats-summary">
          <div class="stat-card">
            <div class="stat-number"><?php echo count($exam_attempts); ?></div>
            <div class="stat-label">Exams Completed</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo number_format(array_sum(array_column($exam_attempts, 'percentage')) / count($exam_attempts), 1); ?>%</div>
            <div class="stat-label">Average Score</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo number_format(max(array_column($exam_attempts, 'percentage')), 1); ?>%</div>
            <div class="stat-label">Highest Score</div>
          </div>
          <div class="stat-card">
            <div class="stat-number"><?php echo count(array_filter($exam_attempts, function($attempt) { return $attempt['percentage'] >= 75; })); ?></div>
            <div class="stat-label">Passed (75%+)</div>
          </div>
        </div>
      <?php endif; ?>
      
      <div class="exam-section">
        <div class="section-title">
          <i class="bi bi-journal-check me-2"></i>
          COMPLETED EXAMINATIONS
        </div>
        
        <?php if (!empty($exam_attempts)): ?>
          <table class="table table-hover align-middle">
              <thead class="table-light">
                <tr>
                  <th scope="col" class="border-0">
                    <i class="bi bi-journal-text me-2"></i>Examination
                  </th>
                  <th scope="col" class="text-center border-0">
                    <i class="bi bi-calendar-date me-1"></i>Date
                  </th>
                  <th scope="col" class="text-center border-0">
                    <i class="bi bi-clock me-1"></i>Time
                  </th>
                  <th scope="col" class="text-center border-0">
                    <i class="bi bi-graph-up me-1"></i>Performance
                  </th>
                  <th scope="col" class="text-center border-0">
                    <i class="bi bi-trophy me-1"></i>Score
                  </th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($exam_attempts as $attempt): ?>
                  <tr class="exam-row" onclick="viewExamResult(<?php echo $attempt['examid']; ?>, <?php echo $attempt['attemptid']; ?>, <?php echo $attempt['score']; ?>, <?php echo $attempt['total_items']; ?>, <?php echo $attempt['percentage']; ?>)" style="cursor: pointer;">
                    <td class="fw-medium">
                      <div class="d-flex align-items-center">
                        <span class="exam-icon me-2">📋</span>
                        <?php echo htmlspecialchars($attempt['exam_name']); ?>
                      </div>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-light text-dark border">
                        <?php echo date('M d, Y', strtotime($attempt['attempt_date'])); ?>
                      </span>
                    </td>
                    <td class="text-center">
                      <span class="badge bg-light text-dark border">
                        <?php echo date('H:i', strtotime($attempt['attempt_date'])); ?>
                      </span>
                    </td>
                    <td class="text-center">
                      <div class="progress mx-2" style="height: 20px;">
                        <div class="progress-bar progress-bar-striped" 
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
                      <span class="badge bg-primary fs-6">
                        <?php echo $attempt['score']; ?>/<?php echo $attempt['total_items']; ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
        <?php else: ?>
          <div class="text-center py-5">
            <i class="bi bi-journal-x text-muted" style="font-size: 3rem;"></i>
            <h4 class="text-muted mt-3">No Examinations Completed</h4>
            <p class="text-muted">You haven't taken any exams yet. Visit the <a href="Student_Exam.php" class="text-decoration-none">Exams</a> section to get started.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('colorTheme') || 'default';
    document.body.className = `theme-${savedTheme}`;
});

function viewExamResult(examId, attemptId, score, totalItems, percentage) {
    const url = `exam_backend/exam_result.php?id=${examId}&attempt=${attemptId}&score=${score}&total=${totalItems}&percentage=${percentage}`;
    window.location.href = url;
}
</script>
</body>
</html>