<?php
session_start();
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    header('Location: Admin_login.php');
    exit();
}

// Import database connection
require_once '../db_connect.php';

// Get admin information
$adminInfo = [];
try {
    $stmt = $conn->prepare("SELECT fname, mi, lname FROM admin WHERE accountid = ?");
    $stmt->bind_param("i", $_SESSION['admin_accountid']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $adminInfo = $result->fetch_assoc();
    }
    $stmt->close();
} catch (Exception $e) {
    // Handle error silently
}

// Get all courses (admin can access all)
$userCourses = [];
try {
    $stmt = $conn->prepare("SELECT courseid, course_name 
                           FROM course
                           ORDER BY course_name");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $userCourses[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    // Handle error silently
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>LET‑PRO • Admin — Announcements</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
  <style>
    :root{--maroon:#7a0026;--gold:#f2c14e;--navy:#0b2a4a;--bg:#f7f8fb;--green:#19a46d;--amber:#ff9f1c;--red:#e63946;--primary-color:#03324a}
    body{background:var(--bg)}
    
    .materials-title-card {
      background: #fff;
      border: 5px solid #03324a;
      border-radius: 10px;
      padding: 15px 450px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }
    
    .materials-title {
      font-size: 1.5rem;
      font-weight: 500;
      color: var(--primary-color);
      letter-spacing: 0.5px;
      text-align: center;
      margin: 0;
    }
    .card{border:0;border-radius:1rem;box-shadow:0 8px 30px rgba(11,42,74,.08)}
    .chip{border:1px dashed #d4dce6;border-radius:999px;padding:.25rem .6rem;background:#fff}
    .badge-soft{background:#f3f6fb;color:#123}
    .status-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:.4rem}
    
    /* Filter styling improvements */
    .filter-section {
      background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
      border-radius: 12px;
      padding: 1rem 1.25rem;
      box-shadow: 0 2px 12px rgba(3, 50, 74, 0.06);
      margin-bottom: 0.75rem;
      border: 1px solid rgba(233, 236, 239, 0.5);
    }
    
    .filter-container {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
    }
    
    .filter-controls {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      align-items: center;
    }
    
    .chip {
      border: 1px solid rgba(3, 50, 74, 0.15);
      border-radius: 8px;
      padding: 0.4rem 0.75rem;
      background: #ffffff;
      display: flex;
      align-items: center;
      min-width: fit-content;
      box-shadow: 0 1px 4px rgba(3, 50, 74, 0.04);
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      position: relative;
    }
    
    .chip:hover {
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(3, 50, 74, 0.08);
      border-color: rgba(3, 50, 74, 0.25);
    }
    
    .chip i {
      color: #03324a;
      margin-right: 0.5rem;
      font-size: 0.9rem;
      opacity: 0.8;
      pointer-events: none;
    }
    
    .chip select,
    .chip input {
      background: transparent !important;
      border: none !important;
      outline: none !important;
      color: #2c3e50;
      font-size: 0.85rem;
      font-weight: 500;
      min-width: 120px;
      cursor: pointer;
      position: relative;
      z-index: 2;
    }
    
    .chip input {
      cursor: text;
    }
    
    .chip select:focus,
    .chip input:focus {
      box-shadow: none !important;
    }
    
    /* Improved dropdown options styling */
    .chip select {
      appearance: none;
      -webkit-appearance: none;
      -moz-appearance: none;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
      background-position: right 0.75rem center;
      background-repeat: no-repeat;
      background-size: 1.2em 1.2em;
      padding-right: 2.75rem;
      border-radius: 8px;
      border: 1px solid rgba(3, 50, 74, 0.1);
      transition: all 0.3s ease;
    }
    
    .chip select:hover {
      border-color: rgba(3, 50, 74, 0.3);
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2303324a' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
    }
    
    .chip select:focus {
      border-color: #03324a;
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2303324a' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
      box-shadow: 0 0 0 3px rgba(3, 50, 74, 0.1);
    }
    
    .chip select option {
      padding: 0.875rem 1.25rem;
      background: white;
      color: #374151;
      border: none;
      font-weight: 500;
      font-size: 0.9rem;
      line-height: 1.4;
      transition: all 0.2s ease;
      border-bottom: 1px solid rgba(229, 231, 235, 0.8);
      margin: 0;
    }
    
    .chip select option:first-child {
      border-top-left-radius: 8px;
      border-top-right-radius: 8px;
      font-weight: 600;
      color: #6b7280;
      background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
    }
    
    .chip select option:last-child {
      border-bottom-left-radius: 8px;
      border-bottom-right-radius: 8px;
      border-bottom: none;
    }
    
    .chip select option:hover {
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      color: #03324a;
      transform: translateX(2px);
    }
    
    .chip select option:checked,
    .chip select option:selected {
      background: linear-gradient(135deg, #03324a 0%, #1e40af 100%);
      color: white;
      font-weight: 600;
      box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.1);
    }
    
    /* Modern dropdown container styling */
    .chip select::-webkit-scrollbar {
      width: 8px;
    }
    
    .chip select::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 4px;
    }
    
    .chip select::-webkit-scrollbar-thumb {
      background: linear-gradient(135deg, #cbd5e1 0%, #94a3b8 100%);
      border-radius: 4px;
    }
    
    .chip select::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(135deg, #94a3b8 0%, #64748b 100%);
    }
    
    /* Enhanced input styling */
    .chip input {
      border-radius: 8px;
      transition: all 0.2s ease;
    }
    
    .chip input:focus {
      color: #03324a;
      background: rgba(3, 50, 74, 0.02) !important;
    }
    
    .chip input::placeholder {
      color: #9ca3af;
      font-weight: 400;
    }
    
    .clear-filter-btn {
      background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
      border: none;
      border-radius: 8px;
      padding: 0.4rem 1rem;
      color: white;
      font-weight: 500;
      font-size: 0.85rem;
      height: 36px;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 1px 4px rgba(108, 117, 125, 0.12);
    }
    
    .clear-filter-btn:hover {
      background: linear-gradient(135deg, #5a6268 0%, #495057 100%);
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(108, 117, 125, 0.2);
      color: white;
    }
    
    .clear-filter-btn i {
      font-size: 0.85rem;
    }
    
    @media (max-width: 768px) {
      .filter-section {
        padding: 1rem;
        margin-bottom: 0.75rem;
      }
      
      .filter-container {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
      }
      
      .filter-controls {
        justify-content: center;
        gap: 0.5rem;
      }
      
      .chip {
        padding: 0.5rem 0.8rem;
        min-width: auto;
      }
      
      .chip select,
      .chip input {
        min-width: 100px;
        font-size: 0.85rem;
      }
      
      .clear-filter-btn {
        align-self: center;
        padding: 0.5rem 1rem;
        height: 40px;
      }
    }
    
    /* Multi-select styling */
    select[multiple] {
      min-height: 120px;
    }
    
    select[multiple] option {
      padding: 0.375rem 0.75rem;
      border-radius: 0.25rem;
      margin-bottom: 0.125rem;
    }
    
    select[multiple] option:checked {
      background: linear-gradient(0deg, #03324a 0%, #0056b3 100%);
      color: white;
    }
    
    /* Checkbox container styling */
    .form-check {
      transition: background-color 0.2s ease;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
    }
    
    .form-check:hover {
      background-color: rgba(3, 50, 74, 0.05);
    }
    
    .form-check-input:checked {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
    }
    
    .form-check-input:focus {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
    }
    
    /* Custom Dropdown with Checkboxes */
    .dropdown-checkbox-container {
      position: relative;
      width: 100%;
    }
    
    .dropdown-checkbox-header {
      background: white;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
      padding: 0.375rem 0.75rem;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .dropdown-checkbox-header:hover {
      border-color: var(--primary-color);
    }
    
    .dropdown-checkbox-header.active {
      border-color: var(--primary-color);
      box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
    }
    
    .dropdown-checkbox-header i {
      transition: transform 0.2s ease;
    }
    
    .dropdown-checkbox-header.active i {
      transform: rotate(180deg);
    }
    
    .dropdown-checkbox-menu {
      position: absolute;
      top: 100%;
      left: 0;
      right: 0;
      background: white;
      border: 1px solid #ced4da;
      border-top: none;
      border-radius: 0 0 0.375rem 0.375rem;
      max-height: 200px;
      overflow-y: auto;
      z-index: 1000;
      display: none;
      box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .dropdown-checkbox-menu.show {
      display: block;
    }
    
    .dropdown-checkbox-item {
      padding: 0.5rem 0.75rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      cursor: pointer;
      transition: background-color 0.2s ease;
      border-bottom: 1px solid #f8f9fa;
    }
    
    .dropdown-checkbox-item:hover {
      background-color: #f8f9fa;
    }
    
    .dropdown-checkbox-item:last-child {
      border-bottom: none;
    }
    
    .dropdown-checkbox-item.all-classes {
      font-weight: 600;
      color: var(--primary-color);
      border-bottom: 2px solid #e9ecef;
    }
    
    .dropdown-checkbox-item label {
      margin: 0;
      cursor: pointer;
      flex: 1;
    }
    
    .dropdown-checkbox-item input[type="checkbox"] {
      margin-left: 0.5rem;
    }
    
    /* Three dots menu styling */
    .action-dropdown {
      position: relative;
      display: inline-block;
    }
    
    .action-dropdown-btn {
      background: none;
      border: none;
      cursor: pointer;
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      transition: background-color 0.2s ease;
    }
    
    .action-dropdown-btn:hover {
      background-color: #f8f9fa;
    }
    
    .action-dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border: 1px solid #dee2e6;
      border-radius: 0.375rem;
      box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
      z-index: 1000;
      min-width: 150px;
      display: none;
    }
    
    .action-dropdown-menu.dropup {
      top: auto;
      bottom: 100%;
      margin-bottom: 2px;
    }
    
    .action-dropdown-menu.show {
      display: block;
    }
    
    .action-dropdown-item {
      display: block;
      width: 100%;
      padding: 0.5rem 0.75rem;
      color: #212529;
      text-decoration: none;
      background: none;
      border: none;
      text-align: left;
      cursor: pointer;
      transition: background-color 0.2s ease;
      font-size: 0.875rem;
    }
    
    .action-dropdown-item:hover {
      background-color: #f8f9fa;
    }
    
    .action-dropdown-item i {
      width: 16px;
      margin-right: 0.5rem;
    }
    
    /* Main content offset for sidebar */
    .main-content{margin-left:250px;padding:20px 60px 0 60px;background:#fff;height:100vh;overflow:auto}
    @media (max-width: 991.98px){.main-content{margin-left:70px;padding:20px 10px 32px}}
    @media (max-width: 767.98px){.main-content{margin-left:0;padding:16px 8px 28px}}
    
    /* Social media-style post preview */
    .fb-post-preview {
      background: white;
      border-radius: 12px;
      border: 1px solid #dee2e6;
      padding: 20px;
      font-family: system-ui, -apple-system, sans-serif;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    
    .post-header .post-avatar {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      overflow: hidden;
      margin-right: 14px;
      background: #f8f9fa;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 2px solid #e9ecef;
    }
    
    .post-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .default-avatar {
      color: #6c757d;
      font-size: 22px;
    }
    
    .post-info {
      flex: 1;
    }
    
    .post-author {
      font-weight: 600;
      font-size: 16px;
      color: #212529;
      line-height: 1.4;
    }
    
    .post-meta {
      font-size: 14px;
      color: #6c757d;
      display: flex;
      align-items: center;
      gap: 6px;
      margin-top: 2px;
    }
    
    .post-meta i {
      font-size: 13px;
    }
    
    .post-actions button {
      border: none;
      background: none;
      color: #6c757d;
      padding: 8px;
      border-radius: 8px;
      transition: background-color 0.2s;
    }
    
    .post-actions button:hover {
      background-color: #f8f9fa;
    }
    
    .post-title {
      font-size: 20px;
      font-weight: 700;
      color: #495057;
      margin-bottom: 12px;
      line-height: 1.3;
    }
    
    .post-content {
      font-size: 16px;
      color: #495057;
      line-height: 1.5;
      margin-bottom: 16px;
      white-space: pre-wrap;
    }
    
    .post-image {
      margin: 16px -20px;
      border-radius: 0;
    }
    
    .post-image img {
      width: 100%;
      height: auto;
      max-height: 450px;
      object-fit: cover;
      display: block;
    }
    
    .post-footer {
      margin-top: 16px;
      padding-top: 12px;
      border-top: 1px solid #f1f3f4;
    }
    
    .post-timestamp {
      font-size: 13px;
      color: #6c757d;
    }
    
    .post-timestamp i {
      margin-right: 4px;
    }
    
    /* Modal adjustments for modern style */
    #previewModal .modal-body {
      padding: 20px;
      background: #f8f9fa;
    }
    
    #previewModal .modal-header {
      background: white;
      border-bottom: 1px solid #dee2e6;
    }
    
    #previewModal .modal-footer {
      background: white;
      border-top: 1px solid #dee2e6;
    }
  </style>
</head>
<body>
  <!-- Sidebar -->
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
            $adminName = '';
            if (!empty($adminInfo)) {
              $miFormatted = !empty($adminInfo['mi']) ? $adminInfo['mi'] . '.' : '';
              $adminName = htmlspecialchars(trim($adminInfo['fname'] . ' ' . $miFormatted . ' ' . $adminInfo['lname']));
            }
            echo $adminName;
          ?>
        </div>
      </div>
      <div class="nav-divider"></div>
      <div class="nav flex-column w-100">
        <a class="nav-link" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
        <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
        <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
        <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
        <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
        <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
        <a class="nav-link active" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
        <div class="w-100">
          <div class="dropdown">
            <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-gear"></i>
              <span class="ms-2">Settings</span>
            </a>
            <ul class="dropdown-menu" aria-labelledby="settingsDropdown" style="min-width:200px; background: #fff; border:none;">
              <li><a class="dropdown-item" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
              <li><a class="dropdown-item" href="backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
              <li><a class="dropdown-item" href="advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
              <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-earmark-text me-2"></i>Terms and Agreements</a></li>
              <li><a class="dropdown-item" href="policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
            </ul>
          </div>
        </div>
      </div>

      <div class="nav-divider" style="margin-top:20px;"></div>
      <a class="logout mt-auto" href="../index.php">
        <i class="bi bi-box-arrow-left"></i>
        <span>LOG OUT</span>
      </a>
    </div>
  </div>

  <div class="main-content">
    <!-- Header -->
    <div class="materials-header">
      <div class="materials-title-card">
        <div class="materials-title">Announcements</div>
      </div>
    </div>

    <!-- Toolbar / Filters -->
    <div class="container-fluid container-xxl py-3">
      <div class="filter-section">
        <div class="filter-container">
          <div class="filter-controls">
            <div class="chip">
              <i class="bi bi-journal-text"></i>
              <select class="form-select form-select-sm" id="courseSelect" onchange="loadClassesForFilter(this.value)">
                <option selected value="all">All Courses</option>
                <?php foreach ($userCourses as $course): ?>
                  <option value="<?php echo $course['courseid']; ?>">
                    <?php echo htmlspecialchars($course['course_name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="chip">
              <i class="bi bi-people"></i>
              <select class="form-select form-select-sm" id="sectionSelect">
                <option selected value="all">All Classes</option>
              </select>
            </div>
            <div class="chip">
              <i class="bi bi-funnel"></i>
              <select class="form-select form-select-sm" id="statusSelect">
                <option selected>All Status</option>
                <option>Draft</option>
                <option>Published</option>
                <option>Archived</option>
              </select>
            </div>
            <div class="chip">
              <i class="bi bi-search"></i>
              <input id="searchInput" class="form-control form-control-sm" placeholder="Search title or content…">
            </div>
          </div>
          <div>
            <button class="clear-filter-btn" id="clearFilters">
              <i class="bi bi-arrow-clockwise"></i>
              Clear
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Content -->
    <main class="container-fluid container-xxl pb-4">
      <div class="row g-3">
        <!-- Left: Compose -->
        <div class="col-12 col-xxl-5">
          <div class="card h-100">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 mb-0">Compose Announcement</h2>
                <div class="small text-muted">Auto-saves as Draft</div>
              </div>
              <form id="announceForm" class="vstack gap-3" onkeydown="return handleFormKeydown(event)">
                <div>
                  <label class="form-label">Title</label>
                  <input class="form-control" id="aTitle" name="title" placeholder="">
                </div>
                <div>
                  <label class="form-label">Audience</label>
                  <div class="row g-2">
                    <div class="col-md-6">
                      <label class="form-label small mb-1">Course</label>
                      <select class="form-select" id="aCourse" name="courseid" onchange="loadClassesByCourse(this.value)">
                        <option value="">Select Course</option>
                        <?php foreach ($userCourses as $course): ?>
                          <option value="<?php echo $course['courseid']; ?>">
                            <?php echo htmlspecialchars($course['course_name']); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small mb-1">Classes</label>
                      <div class="dropdown-checkbox-container">
                        <div class="dropdown-checkbox-header" onclick="toggleDropdown()" id="classDropdownHeader">
                          <span id="selectedClassText">Select Course First</span>
                          <i class="bi bi-chevron-down"></i>
                        </div>
                        <div class="dropdown-checkbox-menu" id="classDropdownMenu">
                          <div class="text-muted text-center py-2">Select Course First</div>
                        </div>
                      </div>
                      
                    </div>
                  </div>
                </div>
                <div>
                  <label class="form-label">Content</label>
                  <textarea class="form-control" id="aContent" name="content" rows="5" placeholder="Write your announcement…" onkeydown="handleTextareaKeydown(event)"></textarea>
                </div>
               
                <div class="d-flex flex-wrap gap-2">
                  <label class="btn btn-outline-secondary btn-sm position-relative">
                    <i class="bi bi-image me-1"></i>
                    <input type="file" class="visually-hidden" id="aFiles" name="picture" accept="image/*">
                  </label>
                 
                </div>

                <!-- Hidden fields for additional options -->
                <input type="hidden" id="aVisibility" name="visibility" value="visible">
                <input type="hidden" id="aPin" name="pinned" value="0">
                <input type="hidden" id="aNotify" name="notify" value="1">
                <input type="hidden" id="aPublishAt" name="publish_at" value="">

                <div class="d-flex flex-wrap gap-2 justify-content-end">
                  <button type="button" class="btn btn-outline-secondary" id="btnSaveDraft"><i class="bi bi-save me-1"></i>Save Draft</button>
                  <button type="button" class="btn btn-dark" id="btnPublish"><i class="bi bi-send me-1"></i>Publish</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Right: List -->
        <div class="col-12 col-xxl-7">
          <div class="card h-100">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="h6 mb-0">Announcements</h2>
                <div class="small text-muted">Newest first</div>
              </div>
              <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                <table class="table table-sm align-middle">
                  <thead>
                    <tr>
                      <th>Title</th>
                      <th>Status</th>
                      <th>Date</th>
                      <th width="30"></th>
                    </tr>
                  </thead>
                  <tbody id="listBody"><!-- rows injected --></tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Preview Modal -->
  <div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title">Preview Announcement</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body pt-2">
          <!-- Facebook-style post preview -->
          <div class="fb-post-preview">
            <!-- Post header -->
            <div class="post-header">
              <div class="d-flex align-items-center mb-3">
                <div class="post-avatar">
                  <div class="default-avatar"><i class="bi bi-person-fill"></i></div>
                </div>
                <div class="post-info flex-grow-1">
                  <div class="post-author">
                    <?php 
                    if (!empty($adminInfo)) {
                      $miFormatted = !empty($adminInfo['mi']) ? $adminInfo['mi'] . '.' : '';
                      $adminName = trim($adminInfo['fname'] . ' ' . $miFormatted . ' ' . $adminInfo['lname']);
                      echo !empty($adminName) ? htmlspecialchars($adminName) : 'Administrator';
                    } else {
                      echo 'Administrator';
                    }
                    ?>
                  </div>
                </div>
                <div class="post-actions">
                  <button class="btn btn-link text-muted p-1">
                    <i class="bi bi-three-dots"></i>
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Post title (if exists) -->
            <div class="post-title" id="pTitle" style="display: none;"></div>
            
            <!-- Post content -->
            <div class="post-content" id="pContent"></div>
            
            <!-- Post image -->
            <div id="pImageContainer" class="post-image" style="display: none;">
              <img id="pImage" alt="Announcement Image">
            </div>
            
            <!-- Post footer -->
            <div class="post-footer">
              <div class="post-timestamp">
                <small class="text-muted">
                  <i class="bi bi-clock"></i> 
                  <span id="pTimestamp">Just posted</span>
                </small>
              </div>
            </div>
          </div>
          
          <!-- Files info (outside the post preview) -->
          <div id="pFiles" class="small text-muted mt-3"></div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-dark" id="pPublish"><i class="bi bi-send me-1"></i>Publish</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    // --- Load real data from backend ---
    let announcements = [];
    
    // Handle textarea keydown to prevent form submission on Enter
    function handleTextareaKeydown(event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        // Allow Enter for new lines, prevent form submission
        event.stopPropagation();
      }
    }
    
    // Handle form keydown to prevent submission on Enter
    function handleFormKeydown(event) {
      if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA' && event.target.type !== 'submit') {
        event.preventDefault();
        return false;
      }
      return true;
    }
    
    // Load announcements from database
    function loadAnnouncements() {
      return fetch('announcement_backend/get_announcements.php')
        .then(response => {
          return response.json();
        })
        .then(data => {
          
          if (data.success) {
            // Add fresh cache busting to all picture URLs
            announcements = data.announcements.map(announcement => {
              if (announcement.picture) {
                // For data URLs (base64), don't add cache busting
                if (!announcement.picture.startsWith('data:')) {
                  // Remove any existing timestamp and cache_bust parameters
                  let freshPictureUrl = announcement.picture.replace(/[&?]t=\d+/g, '').replace(/[&?]cache_bust=[\d.]+/g, '');
                  
                  // Clean up any trailing & or ? characters
                  freshPictureUrl = freshPictureUrl.replace(/[&?]+$/, '');
                  
                  // Add fresh timestamp and cache bust
                  const separator = freshPictureUrl.includes('?') ? '&' : '?';
                  const timestamp = Date.now();
                  const cacheBust = Math.random();
                  freshPictureUrl += `${separator}t=${timestamp}&cache_bust=${cacheBust}`;
                  
                  return {
                    ...announcement,
                    picture: freshPictureUrl
                  };
                }
              }
              return announcement;
            });
            
            fillTable();
          } else {
            
            throw new Error(data.message || 'Failed to load announcements');
          }
        })
        .catch(error => {
          
          throw error;
        });
    }

    const statusColor = (s)=>{
      if(s==='Published') return '<span class="status-dot" style="background:var(--green)"></span>'+s;
      if(s==='Scheduled') return '<span class="status-dot" style="background:var(--gold)"></span>'+s;
      if(s==='Draft') return '<span class="status-dot" style="background:var(--amber)"></span>'+s;
      return '<span class="status-dot" style="background:var(--red)"></span>'+s; // Archived
    };

    function fillTable(announcementsToShow = announcements){
      const tb=document.getElementById('listBody'); tb.innerHTML='';
      announcementsToShow.forEach(a=>{
        const tr=document.createElement('tr');
        tr.innerHTML=`
          <td><div class="fw-semibold">${a.title}${a.pinned? ' <span class=\"badge bg-warning-subtle text-warning ms-1\">Pinned</span>':''}</div></td>
          <td>${statusColor(a.status)}</td>
          <td><span class="small text-muted">${a.publishAt || '—'}</span></td>
          <td class="text-center">
            <div class="action-dropdown">
              <button class="action-dropdown-btn" onclick="toggleActionMenu(${a.id}, event)">
                <i class="bi bi-three-dots-vertical"></i>
              </button>
              <div class="action-dropdown-menu" id="actionMenu${a.id}">
                <button class="action-dropdown-item" onclick="edit(${a.id})">
                  <i class="bi bi-pencil"></i> Edit
                </button>
                <button class="action-dropdown-item" onclick="preview(${a.id})">
                  <i class="bi bi-eye"></i> Preview
                </button>
                ${a.status === 'Archived' ? 
                  `<button class="action-dropdown-item" onclick="republish(${a.id})">
                    <i class="bi bi-arrow-up-circle"></i> Publish
                  </button>` : 
                  `<button class="action-dropdown-item" onclick="archive(${a.id})">
                    <i class="bi bi-archive"></i> Archive
                  </button>`
                }
                <button class="action-dropdown-item text-danger" onclick="deleteAnnouncement(${a.id})">
                  <i class="bi bi-trash"></i> Delete
                </button>
              </div>
            </div>
          </td>`;
        tb.appendChild(tr);
      });
    }

    // Filter announcements based on current filter values
    function filterAnnouncements() {
      const courseFilter = document.getElementById('courseSelect').value;
      const sectionFilter = document.getElementById('sectionSelect').value;
      const statusFilter = document.getElementById('statusSelect').value;
      const searchFilter = document.getElementById('searchInput').value.toLowerCase().trim();
      
      const filtered = announcements.filter(announcement => {
        // Course filter
        if (courseFilter !== 'all' && announcement.course != courseFilter) {
          return false;
        }
        
        // Status filter
        if (statusFilter !== 'All Status' && announcement.status !== statusFilter) {
          return false;
        }
        
        // Section filter
        if (sectionFilter !== 'All Sections' && sectionFilter !== 'all') {
          // Check if the announcement's section includes this section
          if (announcement.section !== 'all') {
            const announcementSections = announcement.section.split(',');
            if (!announcementSections.includes(sectionFilter)) {
              return false;
            }
          }
        }
        
        // Search filter (search in title and content)
        if (searchFilter) {
          const titleMatch = announcement.title.toLowerCase().includes(searchFilter);
          const contentMatch = announcement.content.toLowerCase().includes(searchFilter);
          if (!titleMatch && !contentMatch) {
            return false;
          }
        }
        
        return true;
      });
      
      fillTable(filtered);
    }

    // Toggle action menu for table rows
    function toggleActionMenu(id, event) {
      event.stopPropagation();
      
      // Close all other open menus
      document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
        if (menu.id !== `actionMenu${id}`) {
          menu.classList.remove('show');
          menu.classList.remove('dropup');
        }
      });
      
      // Toggle the clicked menu
      const menu = document.getElementById(`actionMenu${id}`);
      const isShowing = menu.classList.contains('show');
      
      if (isShowing) {
        menu.classList.remove('show');
        menu.classList.remove('dropup');
      } else {
        // Check if dropdown would be cut off
        const button = event.target.closest('.action-dropdown-btn');
        const tableContainer = button.closest('.table-responsive');
        const buttonRect = button.getBoundingClientRect();
        const containerRect = tableContainer.getBoundingClientRect();
        
        // Estimate dropdown height (about 120px for 3 items)
        const dropdownHeight = 120;
        const spaceBelow = containerRect.bottom - buttonRect.bottom;
        const spaceAbove = buttonRect.top - containerRect.top;
        
        // If not enough space below but enough space above, show as dropup
        if (spaceBelow < dropdownHeight && spaceAbove > dropdownHeight) {
          menu.classList.add('dropup');
        } else {
          menu.classList.remove('dropup');
        }
        
        menu.classList.add('show');
      }
    }

    // Close action menus when clicking outside
    document.addEventListener('click', function(event) {
      if (!event.target.closest('.action-dropdown')) {
        document.querySelectorAll('.action-dropdown-menu').forEach(menu => {
          menu.classList.remove('show');
          menu.classList.remove('dropup');
        });
      }
    });

    // Load classes by user course ID for filters
    function loadClassesForFilter(userCourseId) {
      const sectionSelect = document.getElementById('sectionSelect');
      
      // Reset section dropdown
      sectionSelect.innerHTML = '<option value="all">All Classes</option>';
      
      if (!userCourseId || userCourseId === 'all') {
        // Trigger filtering when course is changed to "all"
        filterAnnouncements();
        return;
      }
      
      fetch(`announcement_backend/get_classes_by_course.php?courseid=${userCourseId}`)
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            data.classes.forEach(cls => {
              const option = document.createElement('option');
              option.value = cls.classlistid;
              option.textContent = cls.classname; // Show only class name
              sectionSelect.appendChild(option);
            });
            // Trigger filtering after loading classes
            filterAnnouncements();
          } else {
            console.error('Error loading classes for filter:', data.message);
          }
        })
        .catch(error => {
          console.error('Network error:', error);
        });
    }

    // Load classes by user course ID
    function loadClassesByCourse(userCourseId) {
      
      const dropdownMenu = document.getElementById('classDropdownMenu');
      const headerText = document.getElementById('selectedClassText');
      
      // Reset dropdown menu
      dropdownMenu.innerHTML = '<div class="text-muted text-center py-2">Loading...</div>';
      headerText.textContent = 'Loading...';
      
      if (!userCourseId) {
        dropdownMenu.innerHTML = '<div class="text-muted text-center py-2">Select Course First</div>';
        headerText.textContent = 'Select Course First';
        return;
      }
      
      // Fetch classes for this user course
      fetch(`announcement_backend/get_classes_by_course.php?courseid=${userCourseId}`)
        .then(response => response.json())
        .then(data => {
          
          if (data.success) {
            let dropdownHTML = '';
            
            // Add "All Classes" option
            dropdownHTML += `
              <div class="dropdown-checkbox-item all-classes" onclick="handleDropdownItemClick(event, 'all')">
                <label>All Classes</label>
                <input type="checkbox" name="class" value="all" id="class_all" onchange="toggleAllClasses(this)">
              </div>
            `;
            
            // Add individual class checkboxes
            data.classes.forEach(cls => {
              dropdownHTML += `
                <div class="dropdown-checkbox-item" onclick="handleDropdownItemClick(event, '${cls.classlistid}')">
                  <label>${cls.classname}</label>
                  <input type="checkbox" name="class" value="${cls.classlistid}" id="class_${cls.classlistid}" class="class-checkbox" onchange="handleClassSelection()">
                </div>
              `;
            });
            
            dropdownMenu.innerHTML = dropdownHTML;
            headerText.textContent = 'Select Classes';
          } else {
            dropdownMenu.innerHTML = '<div class="text-danger text-center py-2">Error loading classes</div>';
            headerText.textContent = 'Error loading classes';
            console.error('Error loading classes:', data.message);
          }
        })
        .catch(error => {
          dropdownMenu.innerHTML = '<div class="text-danger text-center py-2">Error loading classes</div>';
          headerText.textContent = 'Error loading classes';
          console.error('Network error:', error);
        });
    }

    // Toggle dropdown visibility
    function toggleDropdown() {
      const header = document.getElementById('classDropdownHeader');
      const menu = document.getElementById('classDropdownMenu');
      
      header.classList.toggle('active');
      menu.classList.toggle('show');
    }

    // Handle dropdown item clicks
    function handleDropdownItemClick(event, value) {
      event.stopPropagation();
      const checkbox = event.currentTarget.querySelector('input[type="checkbox"]');
      if (event.target.tagName !== 'INPUT') {
        checkbox.checked = !checkbox.checked;
        checkbox.dispatchEvent(new Event('change'));
      }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
      const container = document.querySelector('.dropdown-checkbox-container');
      if (container && !container.contains(event.target)) {
        const header = document.getElementById('classDropdownHeader');
        const menu = document.getElementById('classDropdownMenu');
        if (header && menu) {
          header.classList.remove('active');
          menu.classList.remove('show');
        }
      }
    });

    // Update header text based on selections
    function updateHeaderText() {
      const headerText = document.getElementById('selectedClassText');
      const allCheckbox = document.getElementById('class_all');
      const classCheckboxes = document.querySelectorAll('.class-checkbox:checked');
      
      if (allCheckbox && allCheckbox.checked) {
        headerText.textContent = 'All Classes';
      } else if (classCheckboxes.length === 0) {
        headerText.textContent = 'Select Classes';
      } else if (classCheckboxes.length === 1) {
        headerText.textContent = `${classCheckboxes[0].closest('.dropdown-checkbox-item').querySelector('label').textContent}`;
      } else {
        headerText.textContent = `${classCheckboxes.length} Classes Selected`;
      }
    }

    // Handle "All Classes" checkbox toggle
    function toggleAllClasses(allCheckbox) {
      const classCheckboxes = document.querySelectorAll('.class-checkbox');
      classCheckboxes.forEach(checkbox => {
        checkbox.checked = allCheckbox.checked;
      });
      updateHeaderText();
    }

    // Handle individual class selection
    function handleClassSelection() {
      const allCheckbox = document.getElementById('class_all');
      const classCheckboxes = document.querySelectorAll('.class-checkbox');
      const checkedClasses = document.querySelectorAll('.class-checkbox:checked');
      
      // If all individual classes are selected, check "All Classes"
      if (checkedClasses.length === classCheckboxes.length && classCheckboxes.length > 0) {
        allCheckbox.checked = true;
      } else {
        allCheckbox.checked = false;
      }
      updateHeaderText();
    }

    // --- Compose actions ---
    function getFormData(){
      // Get selected classes from checkboxes
      const allClassCheckbox = document.getElementById('class_all');
      const classCheckboxes = document.querySelectorAll('.class-checkbox:checked');
      
      let selectedSections = [];
      if (allClassCheckbox && allClassCheckbox.checked) {
        selectedSections = ['all'];
      } else {
        selectedSections = Array.from(classCheckboxes).map(checkbox => checkbox.value);
      }
      
      return {
        title: document.getElementById('aTitle').value.trim(),
        course: document.getElementById('aCourse').value,
        section: selectedSections, // Array of selected class IDs
        content: document.getElementById('aContent').value,
        publishAt: document.getElementById('aPublishAt').value,
        visibility: document.getElementById('aVisibility').value,
        pinned: document.getElementById('aPin').checked,
        notify: document.getElementById('aNotify').checked,
        files: Array.from(document.getElementById('aFiles').files).map(f=>f.name)
      };
    }

    function preview(id){
      
      // If we have an ID, fetch fresh data from server to ensure we have latest version
      if (id) {
        fetch(`announcement_backend/get_announcement_by_id.php?id=${id}`)
          .then(response => {
            return response.json();
          })
          .then(response => {
            if (response.success) {
              var data = response.announcement;
              displayPreview(data, id);
            } else {
              console.error('Error fetching announcement:', response.message);
              // Fallback to cached data
              var data = announcements.find(x => x.id === id);
              if (data) {
                displayPreview(data, id);
              } else {
                alert('Unable to load announcement for preview');
              }
            }
          })
          .catch(error => {
            console.error('Network error fetching announcement:', error);
            // Fallback to cached data
            var data = announcements.find(x => x.id === id);
            if (data) {
              displayPreview(data, id);
            } else {
              alert('Unable to load announcement for preview');
            }
          });
      } else {
        var data = getFormData();
        displayPreview(data, null);
      }
    }
    
    function displayPreview(data, id) {
      
      // Update title - show only if it exists and is meaningful
      const titleElement = document.getElementById('pTitle');
      if (data.title && data.title.trim() && data.title.trim() !== '(Untitled)') {
        titleElement.textContent = data.title;
        titleElement.style.display = 'block';
      } else {
        titleElement.style.display = 'none';
      }
      
      // Update content
      const contentElement = document.getElementById('pContent');
      contentElement.textContent = data.content || 'This announcement has no content.';
      
      // Handle image display
      const imageContainer = document.getElementById('pImageContainer');
      const imageElement = document.getElementById('pImage');
      
      if (data.picture) {
        
        // Handle data URLs (base64) differently from regular URLs
        let imageUrl = data.picture;
        
        if (!imageUrl.startsWith('data:')) {
          // Only add cache busting for regular URLs, not data URLs
          // Remove any existing timestamp and cache_bust parameters
          imageUrl = imageUrl.replace(/[&?]t=\d+/g, '').replace(/[&?]cache_bust=[\d.]+/g, '');
          
          // Clean up any trailing & or ? characters
          imageUrl = imageUrl.replace(/[&?]+$/, '');
          
          // Add fresh timestamp and cache bust
          const separator = imageUrl.includes('?') ? '&' : '?';
          const timestamp = Date.now();
          const cacheBust = Math.random();
          imageUrl += `${separator}t=${timestamp}&cache_bust=${cacheBust}`;
        }
        
        
        // Force complete image reload
        imageElement.onload = function() {
          
        };
        
        imageElement.onerror = function() {
          console.error('Preview image failed to load:', imageUrl);
        };
        
        // Clear the current src first to force reload
        imageElement.src = '';
        
        // Use a longer timeout to ensure browser processes the empty src
        setTimeout(() => {
          imageElement.src = imageUrl;
        }, 50);
        
        imageContainer.style.display = 'block';
      } else {
        imageContainer.style.display = 'none';
      }
      
      // Update timestamp with real data
      const timestampElement = document.getElementById('pTimestamp');
      if (id && data.publishAt) {
        // Use real published date
        timestampElement.textContent = `Published ${data.publishAt}`;
      } else if (id && data.createdAt) {
        // Use creation date if available
        timestampElement.textContent = `Created ${data.createdAt}`;
      } else if (id) {
        // Draft or other status
        const statusText = data.status === 'Draft' ? 'Draft created' : 'Posted';
        timestampElement.textContent = statusText;
      } else {
        // Preview of new announcement
        timestampElement.textContent = 'Will be published when submitted';
      }
      
      // Update files info (keep this simple for now)
      const filesElement = document.getElementById('pFiles');
      if (data.files && data.files.length) {
        filesElement.textContent = `📎 Attachments: ${data.files.join(', ')}`;
        filesElement.style.display = 'block';
      } else {
        filesElement.style.display = 'none';
      }
      
      // Handle publish button visibility and functionality
      const publishBtn = document.getElementById('pPublish');
      if (id && data.status === 'Published') {
        // Hide publish button for already published announcements
        publishBtn.style.display = 'none';
      } else if (id && data.status === 'Draft') {
        // Show publish button for draft announcements
        publishBtn.style.display = 'inline-block';
        publishBtn.onclick = () => publishDraftAnnouncement(id);
      } else {
        // Hide for form preview (new announcements)
        publishBtn.style.display = 'none';
      }
      
      const modal = new bootstrap.Modal('#previewModal'); 
      modal.show();
    }

    function publishDraftAnnouncement(id) {
      const publishBtn = document.getElementById('pPublish');
      const originalText = publishBtn.innerHTML;
      publishBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Publishing...';
      publishBtn.disabled = true;
      
      // Create form data for publishing
      const formData = new FormData();
      formData.append('action', 'publish');
      formData.append('announcementId', id);
      
      fetch('announcement_backend/publish_announcement.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Published!',
            text: 'Announcement has been published successfully!',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a',
            timer: 3000,
            timerProgressBar: true
          });
          
          // Close preview modal
          const modal = bootstrap.Modal.getInstance(document.getElementById('previewModal'));
          if (modal) modal.hide();
          
          // Reload announcements to reflect changes
          loadAnnouncements();
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data.message || 'Failed to publish announcement',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a'
          });
        }
      })
      .catch(error => {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Network Error',
          text: 'Unable to connect to server. Please check your connection and try again.',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
      })
      .finally(() => {
        // Restore button state
        publishBtn.innerHTML = originalText;
        publishBtn.disabled = false;
      });
    }

    function edit(id){
      const a = announcements.find(x=>x.id===id); if(!a) return;
      
      
      // Populate form with announcement data
      document.getElementById('aTitle').value = a.title || '';
      document.getElementById('aContent').value = a.content || '';
      document.getElementById('aVisibility').value = a.visibility || 'visible';
      document.getElementById('aPin').checked = !!a.pinned;
      document.getElementById('aNotify').checked = true;
      
      // Set course first - use 'course' field from the data structure
      const courseSelect = document.getElementById('aCourse');
      const currentCourseValue = a.course || '';
      courseSelect.value = currentCourseValue;
      
      
      
      
      // Reset class dropdown immediately
      const headerText = document.getElementById('selectedClassText');
      headerText.textContent = 'Loading...';
      
      // Trigger change event to ensure the course selection is properly handled
      courseSelect.dispatchEvent(new Event('change'));
      
      // Load classes for the selected course and then select the appropriate class
      if (currentCourseValue) {
        // Manually call loadClassesByCourse to ensure it's triggered
        loadClassesByCourse(currentCourseValue);
        
        // Wait for classes to load, then select the correct class(es)
        setTimeout(() => {
          
          // Reset all checkboxes first
          const allCheckbox = document.getElementById('class_all');
          const classCheckboxes = document.querySelectorAll('.class-checkbox');
          
          if (allCheckbox) allCheckbox.checked = false;
          classCheckboxes.forEach(cb => cb.checked = false);
          
          // Handle class selection based on section data (comma-separated IDs or 'all')
          if (a.section) {
            if (a.section === 'all') {
              // All classes selected
              if (allCheckbox) {
                allCheckbox.checked = true;
              }
              classCheckboxes.forEach(cb => cb.checked = true);
            } else {
              // Parse comma-separated class IDs
              const classIds = a.section.split(',').map(id => id.trim());
              
              classIds.forEach(classId => {
                const classCheckbox = document.getElementById(`class_${classId}`);
                if (classCheckbox) {
                  classCheckbox.checked = true;
                } else {
                  
                }
              });
            }
          }
          
          // Update header text
          updateHeaderText();
        }, 1200); // Give even more time for AJAX to complete
      } else {
        headerText.textContent = 'Select Course First';
      }
      
      // Load and display existing picture if available
      if (a.picture) {
        const fileLabel = document.querySelector('label[for="aFiles"]') || document.querySelector('input[name="picture"]').closest('label');
        if (fileLabel) {
          // Create picture preview
          let picturePreview = document.getElementById('picturePreview');
          if (!picturePreview) {
            picturePreview = document.createElement('div');
            picturePreview.id = 'picturePreview';
            picturePreview.style.cssText = 'margin-top: 10px; position: relative; display: inline-block;';
            fileLabel.parentNode.insertBefore(picturePreview, fileLabel.nextSibling);
          }
          
          picturePreview.innerHTML = `
            <div style="position: relative; display: inline-block; margin-right: 10px;">
              <img src="${a.picture}" alt="Current Image" style="max-width: 100px; max-height: 100px; border-radius: 8px; border: 1px solid #ddd;">
              <button type="button" onclick="removePicturePreview()" style="position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; cursor: pointer;">×</button>
            </div>
            <small class="text-muted d-block">Current image (will be replaced if you upload a new one)</small>
          `;
          
          // Update button text
          const textNode = fileLabel.childNodes[fileLabel.childNodes.length - 1];
          textNode.textContent = ' Change Picture';
        }
      }
      
      // Change buttons to edit mode
      const publishBtn = document.getElementById('btnPublish');
      const saveDraftBtn = document.getElementById('btnSaveDraft');
      
      publishBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Save Changes';
      publishBtn.className = 'btn btn-success';
      publishBtn.onclick = () => saveChanges(id);
      
      // Show Save Draft as Cancel button in edit mode
      saveDraftBtn.innerHTML = '<i class="bi bi-x-lg me-1"></i>Cancel';
      saveDraftBtn.className = 'btn btn-outline-secondary';
      saveDraftBtn.style.display = 'inline-block';
      saveDraftBtn.onclick = () => cancelEdit();
      
      // Store original state for reset
      window.editingAnnouncementId = id;
      
      window.scrollTo({top:0,behavior:'smooth'});
    }
    
    // Function to cancel editing
    function cancelEdit() {
      Swal.fire({
        title: 'Cancel Editing?',
        text: 'Any unsaved changes will be lost.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#03324a',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, cancel',
        cancelButtonText: 'Keep editing'
      }).then((result) => {
        if (result.isConfirmed) {
          // Reset form and buttons
          const form = document.getElementById('announceForm');
          form.reset();
          resetFormButtons();
          
          // Clear class dropdown
          const headerText = document.getElementById('selectedClassText');
          headerText.textContent = 'Select Course First';
          const dropdownMenu = document.getElementById('classDropdownMenu');
          dropdownMenu.innerHTML = '<div class="text-muted text-center py-2">Select Course First</div>';
        }
      });
    }
    
    function submitAnnouncement(status) {
      const form = document.getElementById('announceForm');
      const formData = new FormData(form);
      
      // Add status to form data
      formData.append('status', status);
      
      // Get selected classes - check for both individual classes and "all" option
      const selectedClasses = [];
      const allClassesCheckbox = document.getElementById('class_all');
      
      if (allClassesCheckbox && allClassesCheckbox.checked) {
        selectedClasses.push('all');
      } else {
        // Get individual class selections - try multiple selectors for compatibility
        const classCheckboxes = document.querySelectorAll('.class-checkbox:checked, input[name="class"]:checked:not(#class_all)');
        classCheckboxes.forEach(checkbox => {
          if (checkbox.value !== 'all') {
            selectedClasses.push(checkbox.value);
          }
        });
      }
      
      
      if (selectedClasses.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Class Selection Required',
          text: 'Please select at least one class for your announcement.',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
        return;
      }
      
      // Add classes as JSON
      formData.append('classes', JSON.stringify(selectedClasses));
      
      // Show loading state
      const btn = (status === 'draft') ? document.getElementById('btnSaveDraft') : document.getElementById('btnPublish');
      const originalText = btn.innerHTML;
      btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Saving...';
      btn.disabled = true;
      
      // Submit to backend
      fetch('announcement_backend/create_announcement.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: status === 'draft' ? 'Announcement saved as draft!' : 'Announcement published successfully!',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a',
            timer: 3000,
            timerProgressBar: true
          });
          
          // Reset form
          form.reset();
          resetFormButtons();
          
          // Reload announcements
          loadAnnouncements();
          
          // Close any open modals
          const modals = document.querySelectorAll('.modal.show');
          modals.forEach(modal => {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) bsModal.hide();
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data.message || 'Failed to save announcement',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a'
          });
        }
      })
      .catch(error => {
        
        Swal.fire({
          icon: 'error',
          title: 'Network Error',
          text: 'Unable to connect to server. Please check your connection and try again.',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
      })
      .finally(() => {
        // Restore button state
        btn.innerHTML = originalText;
        btn.disabled = false;
      });
    }

    function saveChanges(id) {
      
      const form = document.getElementById('announceForm');
      const formData = new FormData(form);
      
      // Add the announcement ID and action
      formData.append('action', 'update');
      formData.append('announcementId', id);
      
      
      // Get selected classes
      const selectedClasses = [];
      const allClassesCheckbox = document.getElementById('class_all');
      
      if (allClassesCheckbox && allClassesCheckbox.checked) {
        selectedClasses.push('all');
      } else {
        const classCheckboxes = document.querySelectorAll('.class-checkbox:checked');
        classCheckboxes.forEach(checkbox => {
          selectedClasses.push(checkbox.value);
        });
      }
      
      if (selectedClasses.length === 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Class Selection Required',
          text: 'Please select at least one class for your announcement.',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
        return;
      }
      
      // Add classes as JSON
      formData.append('classes', JSON.stringify(selectedClasses));
      
      // Show loading state
      const btn = document.getElementById('btnPublish');
      const originalText = btn.innerHTML;
      btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Updating...';
      btn.disabled = true;
      
      // Submit to backend
      fetch('announcement_backend/update_announcement.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        return response.json();
      })
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Updated!',
            text: 'Announcement has been updated successfully!',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a',
            timer: 3000,
            timerProgressBar: true
          });
          
          // Reset buttons first, then form
          resetFormButtons();
          form.reset();
          
          // Clear class dropdown
          const headerText = document.getElementById('selectedClassText');
          headerText.textContent = 'Select Course First';
          const dropdownMenu = document.getElementById('classDropdownMenu');
          dropdownMenu.innerHTML = '<div class="text-muted text-center py-2">Select Course First</div>';
          
          // Reload announcements and wait for completion
          loadAnnouncements().then(() => {
          }).catch(error => {
            console.error('Error reloading announcements:', error);
          });
          
          // Close any open modals
          const modals = document.querySelectorAll('.modal.show');
          modals.forEach(modal => {
            const bsModal = bootstrap.Modal.getInstance(modal);
            if (bsModal) bsModal.hide();
          });
        } else {
          // Check if it's a "no changes" error to restore buttons
          const isNoChangesError = data.message && data.message.includes('No changes were made');
          
          Swal.fire({
            icon: isNoChangesError ? 'info' : 'error',
            title: isNoChangesError ? 'No Changes' : 'Error',
            text: data.message || 'Failed to update announcement',
            confirmButtonText: 'OK',
            confirmButtonColor: '#03324a'
          }).then(() => {
            // If no changes were made, restore the original buttons
            if (isNoChangesError) {
              resetFormButtons();
            }
          });
        
          // Restore button state on error
          btn.innerHTML = originalText;
          btn.disabled = false;
        }
      })
      .catch(error => {
        
        Swal.fire({
          icon: 'error',
          title: 'Network Error',
          text: 'Unable to connect to server. Please check your connection and try again.',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
        
        // Restore button state on network error
        btn.innerHTML = originalText;
        btn.disabled = false;
      });
      // Note: Removed .finally() block to prevent button state conflicts
    }    function resetFormButtons() {
      const publishBtn = document.getElementById('btnPublish');
      const saveDraftBtn = document.getElementById('btnSaveDraft');
      
      publishBtn.innerHTML = '<i class="bi bi-send me-1"></i>Publish';
      publishBtn.className = 'btn btn-dark';
      publishBtn.disabled = false; // Explicitly enable the button
      publishBtn.onclick = () => submitAnnouncement('published');
      
      // Reset Save Draft button to original state
      saveDraftBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save Draft';
      saveDraftBtn.className = 'btn btn-outline-secondary';
      saveDraftBtn.disabled = false; // Explicitly enable the button
      saveDraftBtn.style.display = 'inline-block';
      saveDraftBtn.onclick = () => submitAnnouncement('draft');
      
      // Clear picture preview
      const picturePreview = document.getElementById('picturePreview');
      if (picturePreview) {
        picturePreview.remove();
      }
      
      // Reset file button text
      const fileLabel = document.querySelector('label[for="aFiles"]') || document.querySelector('input[name="picture"]').closest('label');
      if (fileLabel) {
        const textNode = fileLabel.childNodes[fileLabel.childNodes.length - 1];
        textNode.textContent = ' Attach Picture';
      }
      
      // Clear editing state
      window.editingAnnouncementId = null;
      
    }
    
    // Function to remove picture preview
    function removePicturePreview() {
      const picturePreview = document.getElementById('picturePreview');
      if (picturePreview) {
        picturePreview.remove();
      }
      
      // Reset file button text
      const fileLabel = document.querySelector('label[for="aFiles"]') || document.querySelector('input[name="picture"]').closest('label');
      if (fileLabel) {
        const textNode = fileLabel.childNodes[fileLabel.childNodes.length - 1];
        textNode.textContent = ' Attach Picture';
      }
    }

    function quickToggle(id){
      const a = announcements.find(x=>x.id===id); if(!a) return;
      a.status = (a.status==='Published')? 'Archived' : 'Published';
      fillTable();
    }
    function archive(id){
      // Show confirmation dialog
      Swal.fire({
        title: 'Archive Announcement?',
        text: 'This announcement will be moved to archived status.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#6c757d',
        cancelButtonColor: '#03324a',
        confirmButtonText: 'Yes, archive it',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading state
          Swal.fire({
            title: 'Archiving...',
            text: 'Please wait while we archive the announcement.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });
          
          // Send archive request to backend
          const formData = new FormData();
          formData.append('action', 'archive');
          formData.append('announcementId', id);
          
          fetch('announcement_backend/update_announcement.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Archived!',
                text: 'Announcement has been archived successfully.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a',
                timer: 3000,
                timerProgressBar: true
              });
              
              // Reload announcements to reflect changes
              loadAnnouncements();
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to archive announcement',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a'
              });
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire({
              icon: 'error',
              title: 'Network Error',
              text: 'Unable to connect to server. Please check your connection and try again.',
              confirmButtonText: 'OK',
              confirmButtonColor: '#03324a'
            });
          });
        }
      });
    }

    function republish(id){
      // Show confirmation dialog
      Swal.fire({
        title: 'Republish Announcement?',
        text: 'This announcement will be published and visible to students again.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#19a46d',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, publish it',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading state
          Swal.fire({
            title: 'Publishing...',
            text: 'Please wait while we publish the announcement.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });
          
          // Send republish request to backend
          const formData = new FormData();
          formData.append('action', 'republish');
          formData.append('announcementId', id);
          
          fetch('announcement_backend/update_announcement.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Published!',
                text: 'Announcement has been published successfully.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a',
                timer: 3000,
                timerProgressBar: true
              });
              
              // Reload announcements to reflect changes
              loadAnnouncements();
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to publish announcement',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a'
              });
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire({
              icon: 'error',
              title: 'Network Error',
              text: 'Unable to connect to server. Please check your connection and try again.',
              confirmButtonText: 'OK',
              confirmButtonColor: '#03324a'
            });
          });
        }
      });
    }

    function deleteAnnouncement(id){
      // Show confirmation dialog
      Swal.fire({
        title: 'Delete Announcement?',
        text: 'This action cannot be undone. The announcement will be permanently deleted.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e63946',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading state
          Swal.fire({
            title: 'Deleting...',
            text: 'Please wait while we delete the announcement.',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });
          
          // Send delete request to backend
          const formData = new FormData();
          formData.append('action', 'delete');
          formData.append('announcementId', id);
          
          fetch('announcement_backend/update_announcement.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: 'Announcement has been deleted successfully.',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a',
                timer: 3000,
                timerProgressBar: true
              });
              
              // Reload announcements to reflect changes
              loadAnnouncements();
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.message || 'Failed to delete announcement',
                confirmButtonText: 'OK',
                confirmButtonColor: '#03324a'
              });
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire({
              icon: 'error',
              title: 'Network Error',
              text: 'Unable to connect to server. Please check your connection and try again.',
              confirmButtonText: 'OK',
              confirmButtonColor: '#03324a'
            });
          });
        }
      });
    }

    // Note: Button click handlers are set dynamically in resetFormButtons() and edit() functions
    // No static event listeners needed here to avoid conflicts

    // init
    loadAnnouncements();
    
    // Set initial button states
    resetFormButtons();
    
    // Add filter event listeners
    document.getElementById('courseSelect').addEventListener('change', filterAnnouncements);
    document.getElementById('sectionSelect').addEventListener('change', filterAnnouncements);
    document.getElementById('statusSelect').addEventListener('change', filterAnnouncements);
    document.getElementById('searchInput').addEventListener('input', filterAnnouncements);
    
    // Clear filters button
    document.getElementById('clearFilters').addEventListener('click', function() {
      document.getElementById('courseSelect').value = 'all';
      document.getElementById('sectionSelect').value = 'all';
      document.getElementById('statusSelect').value = 'All Status';
      document.getElementById('searchInput').value = '';
      filterAnnouncements();
    });
    
    // Picture file validation
    document.getElementById('aFiles').addEventListener('change', function(e) {
      const files = Array.from(e.target.files);
      const invalidFiles = files.filter(file => !file.type.startsWith('image/'));
      
      if (invalidFiles.length > 0) {
        Swal.fire({
          icon: 'warning',
          title: 'Invalid File Type',
          text: 'Please select only picture files (JPG, PNG, GIF, etc.)',
          confirmButtonText: 'OK',
          confirmButtonColor: '#03324a'
        });
        e.target.value = ''; // Clear the selection
        return;
      }
      
      // Remove existing picture preview when new file is selected
      const picturePreview = document.getElementById('picturePreview');
      if (picturePreview) {
        picturePreview.remove();
      }
      
      // Update button text to show file count
      const label = e.target.closest('label');
      const icon = label.querySelector('i');
      const textNode = label.childNodes[label.childNodes.length - 1];
      
      if (files.length > 0) {
        textNode.textContent = ` New Picture Selected`;
        
        // Show preview of the new selected file
        if (files[0]) {
          const reader = new FileReader();
          reader.onload = function(event) {
            // Create new picture preview
            const newPicturePreview = document.createElement('div');
            newPicturePreview.id = 'picturePreview';
            newPicturePreview.style.cssText = 'margin-top: 10px; position: relative; display: inline-block;';
            newPicturePreview.innerHTML = `
              <div style="position: relative; display: inline-block; margin-right: 10px;">
                <img src="${event.target.result}" alt="New Image Preview" style="max-width: 100px; max-height: 100px; border-radius: 8px; border: 1px solid #ddd;">
                <button type="button" onclick="removePicturePreview()" style="position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border: none; border-radius: 50%; width: 20px; height: 20px; font-size: 12px; cursor: pointer;">×</button>
              </div>
              <small class="text-muted d-block">New image (will replace current image when saved)</small>
            `;
            label.parentNode.insertBefore(newPicturePreview, label.nextSibling);
          };
          reader.readAsDataURL(files[0]);
        }
      } else {
        textNode.textContent = ' Attach Picture';
      }
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
