<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
        header('Location: ../index.php');
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
    <style>
        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 20px 60px 0 60px;
            background: #fff;
            height: 100vh;
            overflow: auto;
        }

        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px; 
            background: #fff;
        }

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

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px;
            padding: 0 20px; 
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
                <img src="../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>

        <div class="sidebar-lower">
            <div class="profile-section" id="profileSection" style="cursor: pointer;">

                <div class="profile-pic" id="profilePicBtn" style="transition: all 0.3s ease;">
                    <i class="bi bi-person"></i>
                </div>

                <div class="profile-name">
                    <?php
                        require_once '../db_connect.php';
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
                <a class="nav-link" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link active" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                                <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownAccounts" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-gear"></i>
                                    <span class="ms-2">Settings</span>
                                </a>
                                <ul class="dropdown-menu" aria-labelledby="settingsDropdownAccounts" style="min-width:200px; background: #fff; border:none;">
                                    <li><a class="dropdown-item" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                                    <li><a class="dropdown-item" href="backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                                    <li><a class="dropdown-item" href="advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                                    <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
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
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Manage Accounts</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="d-flex justify-content-center align-items-center mb-2" style="max-width:1100px;margin:auto;">
            <form method="get" id="filterForm" class="d-flex gap-2 w-100 justify-content-center">
                <?php
                    $categoryOptions = [];
                    $statusOptions = [];
                    $institutionOptions = [];
                    
                    $catRes = $conn->query("SELECT DISTINCT role FROM account");
                    if ($catRes) {
                        while ($catRow = $catRes->fetch_assoc()) {
                            $categoryOptions[] = $catRow['role'];
                        }
                    }
                    $statusRes = $conn->query("SELECT DISTINCT status FROM account");
                    if ($statusRes) {
                        while ($statRow = $statusRes->fetch_assoc()) {
                            $statusOptions[] = $statRow['status'];
                        }
                    }
                    
                    // Get distinct institutions
                    $institutionRes = $conn->query("
                        SELECT DISTINCT institution FROM (
                            SELECT 'BatStateU - TNEU ARASOF-Nasugbu' as institution
                            UNION
                            SELECT DISTINCT f.institution as institution 
                            FROM faculty f 
                            WHERE f.institution IS NOT NULL AND f.institution != ''
                            UNION
                            SELECT DISTINCT o.organization as institution 
                            FROM outsider o 
                            WHERE o.organization IS NOT NULL AND o.organization != ''
                        ) AS institutions 
                        ORDER BY institution
                    ");
                    if ($institutionRes) {
                        while ($instRow = $institutionRes->fetch_assoc()) {
                            $institutionOptions[] = $instRow['institution'];
                        }
                    }
                ?>

                <select name="category" id="categoryFilter" class="form-select filter-input" style="background:#03324a;color:#fff;max-width:170px;font-size:0.85rem;">
                    <option value="">All Categories</option>
                    <?php foreach ($categoryOptions as $cat): ?>
                        <?php 
                        if (strtolower($cat) === 'outside faculty') {
                            continue;
                        }
                        $displayCat = $cat;
                        if (strtolower($cat) === 'outsider') {
                            $displayCat = 'External Reviewee';
                        }
                        ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php if(isset($_GET['category']) && $_GET['category']==$cat) echo 'selected'; ?>>
                            <?php echo htmlspecialchars(ucfirst($displayCat)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status" id="statusFilter" class="form-select filter-input" style="background:#03324a;color:#fff;max-width:130px;font-size:0.85rem;">
                    <option value="">All Status</option>
                    <?php foreach ($statusOptions as $stat): ?>
                        <?php if (strtolower($stat) !== 'pending'): ?>
                        <option value="<?php echo htmlspecialchars($stat); ?>" <?php if(isset($_GET['status']) && $_GET['status']==$stat) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($stat); ?>
                        </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>

                <select name="institution" id="institutionFilter" class="form-select filter-input" style="background:#03324a;color:#fff;max-width:200px;font-size:0.85rem;">
                    <option value="">All Institutions</option>
                    <?php foreach ($institutionOptions as $inst): ?>
                        <option value="<?php echo htmlspecialchars($inst); ?>" <?php if(isset($_GET['institution']) && $_GET['institution']==$inst) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($inst); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="input-group" style="max-width:150px;">
                    <span class="input-group-text" style="background:#03324a;color:#fff;font-size:0.4rem;"><i class="bi bi-calendar"></i></span>
                    <select name="year" id="yearFilter" class="form-select filter-input" style="font-size:0.8rem;">
                        <option value="">Year</option>
                        <?php
                        $currentYear = date('Y');
                        for ($y = $currentYear; $y >= 2000; $y--) {
                            $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                            echo "<option value=\"$y\" $selected>$y</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="input-group" style="max-width:100px;">
                    <select name="month" id="monthFilter" class="form-select filter-input" style="font-size:0.85rem;">
                        <option value="">Month</option>
                        <?php
                        for ($m = 1; $m <= 12; $m++) {
                            $val = str_pad($m, 2, '0', STR_PAD_LEFT);
                            $selected = (isset($_GET['month']) && $_GET['month'] == $val) ? 'selected' : '';
                            echo "<option value=\"$val\" $selected>" . date('F', mktime(0,0,0,$m,1)) . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="input-group" style="max-width:75px;">
                    <select name="day" id="dayFilter" class="form-select filter-input" style="font-size:0.85rem;">
                        <option value="">Day</option>
                        <?php
                        for ($d = 1; $d <= 31; $d++) {
                            $val = str_pad($d, 2, '0', STR_PAD_LEFT);
                            $selected = (isset($_GET['day']) && $_GET['day'] == $val) ? 'selected' : '';
                            echo "<option value=\"$val\" $selected>$val</option>";
                        }
                        ?>
                    </select>
                </div>

                <input type="text" name="search" id="searchInput" class="form-control filter-input" placeholder="Search by name" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" style="max-width:160px;font-size:0.85rem;">
                
                <select name="sort" id="sortFilter" class="form-select filter-input" style="background:#03324a;color:#fff;max-width:150px;font-size:0.85rem;">
                    <option value="">Sort By</option>
                    <option value="name_asc" <?php if(isset($_GET['sort']) && $_GET['sort']=='name_asc') echo 'selected'; ?>>Name A-Z</option>
                    <option value="name_desc" <?php if(isset($_GET['sort']) && $_GET['sort']=='name_desc') echo 'selected'; ?>>Name Z-A</option>
                    <option value="role_asc" <?php if(isset($_GET['sort']) && $_GET['sort']=='role_asc') echo 'selected'; ?>>Role A-Z</option>
                    <option value="role_desc" <?php if(isset($_GET['sort']) && $_GET['sort']=='role_desc') echo 'selected'; ?>>Role Z-A</option>
                    <option value="institution_asc" <?php if(isset($_GET['sort']) && $_GET['sort']=='institution_asc') echo 'selected'; ?>>Institution A-Z</option>
                    <option value="institution_desc" <?php if(isset($_GET['sort']) && $_GET['sort']=='institution_desc') echo 'selected'; ?>>Institution Z-A</option>
                    <option value="date_asc" <?php if(isset($_GET['sort']) && $_GET['sort']=='date_asc') echo 'selected'; ?>>Date (Oldest)</option>
                    <option value="date_desc" <?php if(isset($_GET['sort']) && $_GET['sort']=='date_desc') echo 'selected'; ?>>Date (Newest)</option>
                    <option value="status_asc" <?php if(isset($_GET['sort']) && $_GET['sort']=='status_asc') echo 'selected'; ?>>Status A-Z</option>
                    <option value="status_desc" <?php if(isset($_GET['sort']) && $_GET['sort']=='status_desc') echo 'selected'; ?>>Status Z-A</option>
                </select>
                
                <button class="btn" type="button" id="refreshFilters" style="background:#03324a;color:#fff;" title="Reset all filters"><i class="bi bi-arrow-clockwise"></i></button>
            </form>
        </div>

        <div id="loadingIndicator" class="text-center" style="display: none;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>

        <!-- Accounts Table -->
        <div class="position-relative" style="min-height: 500px;">
            <div class="table-responsive mt-2" style="max-height: 450px; overflow-y: auto;">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead style="background-color: #f2f2f2;">
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Institution</th>
                            <th>Creation Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="accountsTableBody">
                    <?php
                        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
                        $status = isset($_GET['status']) ? trim($_GET['status']) : '';
                        $institution = isset($_GET['institution']) ? trim($_GET['institution']) : '';
                        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
                        $year = isset($_GET['year']) ? trim($_GET['year']) : '';
                        $month = isset($_GET['month']) ? trim($_GET['month']) : '';
                        $day = isset($_GET['day']) ? trim($_GET['day']) : '';
                        $sort = isset($_GET['sort']) ? trim($_GET['sort']) : '';
                        $sql = "SELECT a.accountid, a.email, a.role, a.acc_date, a.status,
                                       ad.lname AS admin_lname, ad.fname AS admin_fname, ad.mi AS admin_mi,
                                       f.lname AS faculty_lname, f.fname AS faculty_fname, f.mi AS faculty_mi, f.institution AS faculty_institution,
                                       s.lname AS student_lname, s.fname AS student_fname, s.mi AS student_mi,
                                       o.lname AS outsider_lname, o.fname AS outsider_fname, o.mi AS outsider_mi, o.organization AS outsider_organization,
                                       a.password
                                FROM account a
                                LEFT JOIN admin ad ON a.accountid = ad.accountid
                                LEFT JOIN faculty f ON a.accountid = f.accountid
                                LEFT JOIN student s ON a.accountid = s.accountid
                                LEFT JOIN outsider o ON a.accountid = o.accountid";
                        $where = [];
                        $where[] = "(a.status = 'Active' OR a.status = 'Inactive')";
                        if ($category !== '') {
                            $categoryEsc = $conn->real_escape_string($category);
                            $where[] = "a.role = '$categoryEsc'";
                        }
                        if ($status !== '') {
                            $statusEsc = $conn->real_escape_string($status);
                            $where[] = "a.status = '$statusEsc'";
                        }
                        if ($institution !== '') {
                            $institutionEsc = $conn->real_escape_string($institution);
                            $where[] = "("
                                . "(a.role IN ('Admin', 'Student') AND '$institutionEsc' = 'BatStateU - TNEU ARASOF-Nasugbu')"
                                . " OR (a.role IN ('Faculty', 'Outside Faculty') AND f.institution = '$institutionEsc')"
                                . " OR (a.role = 'Outsider' AND o.organization = '$institutionEsc')"
                                . ")";
                        }
                        if ($year !== '' || $month !== '' || $day !== '') {
                            $dateParts = [];
                            if ($year !== '') $dateParts[] = $year;
                            if ($month !== '') $dateParts[] = $month;
                            if ($day !== '') $dateParts[] = $day;
                            $datePattern = implode('-', $dateParts);
                            $where[] = "a.acc_date LIKE '" . $conn->real_escape_string($datePattern) . "%'";
                        }
                        if ($search !== '') {
                            $searchEsc = $conn->real_escape_string($search);
                            $where[] = "("
                                . "CONCAT_WS(' ', ad.fname, ad.mi, ad.lname) LIKE '%$searchEsc%'"
                                . " OR CONCAT_WS(' ', f.fname, f.mi, f.lname) LIKE '%$searchEsc%'"
                                . " OR CONCAT_WS(' ', s.fname, s.mi, s.lname) LIKE '%$searchEsc%'"
                                . " OR CONCAT_WS(' ', o.fname, o.mi, o.lname) LIKE '%$searchEsc%'"
                                . ")";
                        }
                        if (count($where) > 0) {
                            $sql .= " WHERE " . implode(' AND ', $where);
                        }
                        
                        // Add sorting
                        $orderBy = " ORDER BY ";
                        switch ($sort) {
                            case 'name_asc':
                                $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) ASC, COALESCE(ad.lname, f.lname, s.lname, o.lname) ASC";
                                break;
                            case 'name_desc':
                                $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) DESC, COALESCE(ad.lname, f.lname, s.lname, o.lname) DESC";
                                break;
                            case 'role_asc':
                                $orderBy .= "a.role ASC";
                                break;
                            case 'role_desc':
                                $orderBy .= "a.role DESC";
                                break;
                            case 'institution_asc':
                                $orderBy .= "CASE 
                                    WHEN a.role IN ('Admin', 'Student') THEN 'BatStateU - TNEU ARASOF-Nasugbu'
                                    WHEN a.role IN ('Faculty', 'Outside Faculty') THEN COALESCE(f.institution, 'Not specified')
                                    WHEN a.role = 'Outsider' THEN COALESCE(o.organization, 'Not specified')
                                    ELSE 'Unknown'
                                END ASC";
                                break;
                            case 'institution_desc':
                                $orderBy .= "CASE 
                                    WHEN a.role IN ('Admin', 'Student') THEN 'BatStateU - TNEU ARASOF-Nasugbu'
                                    WHEN a.role IN ('Faculty', 'Outside Faculty') THEN COALESCE(f.institution, 'Not specified')
                                    WHEN a.role = 'Outsider' THEN COALESCE(o.organization, 'Not specified')
                                    ELSE 'Unknown'
                                END DESC";
                                break;
                            case 'date_asc':
                                $orderBy .= "a.acc_date ASC";
                                break;
                            case 'date_desc':
                                $orderBy .= "a.acc_date DESC";
                                break;
                            case 'status_asc':
                                $orderBy .= "a.status ASC";
                                break;
                            case 'status_desc':
                                $orderBy .= "a.status DESC";
                                break;
                            default:
                                $orderBy .= "COALESCE(ad.fname, f.fname, s.fname, o.fname) ASC, COALESCE(ad.lname, f.lname, s.lname, o.lname) ASC";
                        }
                        if ($sort !== '') {
                            $sql .= $orderBy;
                        }
                        
                        $result = $conn->query($sql);
                        if ($result && $result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                // Determine name based on role
                                $name = '';
                                $institution = '';
                                $role = strtolower($row['role']);
                                if ($role === 'admin') {
                                    $mi = $row['admin_mi'] ? $row['admin_mi'] . '.' : '';
                                    $name = trim($row['admin_fname'] . ' ' . $mi . ' ' . $row['admin_lname']);
                                    $institution = 'BatStateU - TNEU ARASOF-Nasugbu';
                                } 
                                
                                elseif ($role === 'faculty' || $role === 'outside faculty') {
                                    $mi = $row['faculty_mi'] ? $row['faculty_mi'] . '.' : '';
                                    $name = trim($row['faculty_fname'] . ' ' . $mi . ' ' . $row['faculty_lname']);
                                    $institution = $row['faculty_institution'] ?: 'Not specified';
                                } 
                                
                                elseif ($role === 'student') {
                                    $mi = $row['student_mi'] ? $row['student_mi'] . '.' : '';
                                    $name = trim($row['student_fname'] . ' ' . $mi . ' ' . $row['student_lname']);
                                    $institution = 'BatStateU - TNEU ARASOF-Nasugbu';
                                } 
                                
                                elseif ($role === 'outsider') {
                                    $mi = $row['outsider_mi'] ? $row['outsider_mi'] . '.' : '';
                                    $name = trim($row['outsider_fname'] . ' ' . $mi . ' ' . $row['outsider_lname']);
                                    $institution = $row['outsider_organization'] ?: 'Not specified';
                                } 
                                
                                else {
                                    $name = $row['email'];
                                    $institution = 'Unknown';
                                }
                                $row_status = $row['status'];
                                
                                // Determine display role
                                $displayRole = $row['role'];
                                if (strtolower($row['role']) === 'outsider') {
                                    $displayRole = 'External Reviewee';
                                }
                                
                                echo "<tr style='cursor:pointer;' class='user-row' data-userid='" . $row['accountid'] . "' data-role='" . strtolower($row['role']) . "'>
                                    <td>" . htmlspecialchars($name) . "</td>
                                    <td>" . htmlspecialchars(ucfirst($displayRole)) . "</td>
                                    <td>" . htmlspecialchars($institution) . "</td>
                                    <td>" . htmlspecialchars($row['acc_date']) . "</td>
                                    <td>" . htmlspecialchars($row_status) . "</td>
                                </tr>";
                            }
                        } 
                        
                        else {
                            echo '<tr><td colspan="5" class="text-center">No accounts found.</td></tr>';
                        }
                    ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center gap-3"
                 style="position: absolute; left: 0; right: 0; bottom: 0; margin-bottom: 10px;">
                <a href="accounts_extension/assign_faculty.php" class="btn btn-primary px-4" style="background:#03324a;border:none;">Assign Faculty</a>
                <a href="accounts_extension/pending_request.php" class="btn btn-primary px-4" style="background:#03324a;border:none;">Pending Request</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let debounceTimer;
            const loadingIndicator = document.getElementById('loadingIndicator');
            const tableBody = document.getElementById('accountsTableBody');
            
            function performSearch() {
                const formData = new FormData(document.getElementById('filterForm'));
                const params = new URLSearchParams(formData);
                
                loadingIndicator.style.display = 'block';
                tableBody.style.opacity = '0.5';
                
                fetch('accounts_backend/sort_accounts.php?' + params.toString())
                    .then(response => response.text())
                    .then(html => {
                        tableBody.innerHTML = html;
                        loadingIndicator.style.display = 'none';
                        tableBody.style.opacity = '1';
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        loadingIndicator.style.display = 'none';
                        tableBody.style.opacity = '1';
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Error loading accounts. Please try again.</td></tr>';
                    });
            }

            document.querySelectorAll('.filter-input').forEach(input => {
                if (input.type === 'text') {
                    input.addEventListener('input', function() {
                        clearTimeout(debounceTimer);
                        debounceTimer = setTimeout(performSearch, 300); 
                    });
                } else {
                    input.addEventListener('change', performSearch);
                }
            });

            document.getElementById('refreshFilters').addEventListener('click', function() {

                document.querySelectorAll('.filter-input').forEach(input => {
                    if (input.type === 'text') {
                        input.value = '';
                    } else {
                        input.selectedIndex = 0;
                    }
                });
             
                performSearch();
            });

            // Handle row clicks for user details modal
            function handleRowClick(event) {
                const row = event.target.closest('.user-row');
                if (row) {
                    const userid = row.getAttribute('data-userid');
                    const role = row.getAttribute('data-role');
                    showUserDetails(userid, role);
                }
            }

            // Add click event listeners to existing rows
            document.querySelectorAll('.user-row').forEach(row => {
                row.addEventListener('click', handleRowClick);
            });

            // Add click event listener to table body for dynamically loaded rows
            document.getElementById('accountsTableBody').addEventListener('click', handleRowClick);

            function showUserDetails(userid, role) {
                fetch(`accounts_backend/get_user_details.php?userid=${userid}&role=${role}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log('API Response:', data);
                        if (data.success) {
                            console.log('User data:', data.data);
                            populateModal(data.data);
                            // store current userid on deactivate button
                            const deactivateBtn = document.getElementById('deactivateAccountBtn');
                            deactivateBtn.setAttribute('data-userid', userid);
                            const modal = new bootstrap.Modal(document.getElementById('userDetailsModal'));
                            modal.show();
                        } else {
                            alert('Error loading user details: ' + (data.error || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error loading user details');
                    });
            }

            // Deactivate account flow
            document.addEventListener('click', function (e) {
                if (e.target && e.target.id === 'deactivateAccountBtn') {
                    const btn = e.target;
                    const userid = btn.getAttribute('data-userid');
                    if (!userid) return;

                    Swal.fire({
                        title: 'Deactivate account?',
                        text: 'This will deactivate the account. Continue?',
                        icon: 'warning',
                        showCancelButton: true, 
                        confirmButtonText: 'Yes, deactivate',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch(`accounts_backend/deactivate_account.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ userid: userid })
                            })
                            .then(r => r.json())
                            .then(resp => {
                                if (resp.success) {
                                    Swal.fire('Deactivated', 'Account Deactivated.', 'success');
                                    // update status in modal and table row if present
                                    document.getElementById('modalStatus').textContent = 'Inactive';
                                    const row = document.querySelector(`.user-row[data-userid="${userid}"]`);
                                    if (row) {
                                        row.querySelectorAll('td')[4].textContent = 'Inactive';
                                    }
                                } else {
                                    Swal.fire('Error', resp.error || 'Could not deactivate account', 'error');
                                }
                            })
                            .catch(err => {
                                console.error(err);
                                Swal.fire('Error', 'Request failed', 'error');
                            });
                        }
                    });
                }

                // Delete account flow
                document.addEventListener('click', function (e) {
                    if (e.target && (e.target.id === 'deleteAccountBtn' || e.target.closest('#deleteAccountBtn'))) {
                        const btn = document.getElementById('deleteAccountBtn');
                        const userid = document.getElementById('deactivateAccountBtn').getAttribute('data-userid');
                        if (!userid) return;

                        Swal.fire({
                            title: 'Delete account?',
                            text: 'This will permanently delete the account and all related records. This action cannot be undone.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Yes, delete',
                            confirmButtonColor: '#d33'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                fetch('accounts_backend/delete_account.php', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ userid: userid })
                                })
                                .then(r => r.json())
                                .then(resp => {
                                    if (resp.success) {
                                        Swal.fire('Deleted', resp.message || 'Account deleted.', 'success');
                                        // remove modal and row
                                        const modal = bootstrap.Modal.getInstance(document.getElementById('userDetailsModal'));
                                        if (modal) modal.hide();
                                        const row = document.querySelector(`.user-row[data-userid="${userid}"]`);
                                        if (row) row.remove();
                                    } else {
                                        Swal.fire('Error', resp.error || 'Could not delete account', 'error');
                                    }
                                })
                                .catch(err => { console.error(err); Swal.fire('Error', 'Request failed', 'error'); });
                            }
                        });
                    }
                });
            });

            function populateModal(userData) {
                // Handle profile image from DB (base64)
                const modalProfileContainer = document.getElementById('modalProfileContainer');
                const modalProfileImg = document.getElementById('modalProfileImg');
                // Reset
                modalProfileImg.style.display = 'none';
                modalProfileImg.src = '';
                modalProfileContainer.style.display = 'none';

                // Show profile image only if exists
                if (userData.profile && userData.profile.trim && userData.profile.trim() !== '' && userData.profile !== 'null') {
                    modalProfileImg.src = userData.profile.startsWith('data:') ? userData.profile : ('data:image/jpeg;base64,' + userData.profile);
                    modalProfileImg.style.display = 'block';
                    modalProfileContainer.style.display = 'block';
                }

                // Basic info
                document.getElementById('modalName').textContent = `${userData.fname || ''} ${userData.mi || ''} ${userData.lname || ''}`.trim();
                document.getElementById('modalEmail').textContent = userData.email || 'N/A';
                document.getElementById('modalInstitution').textContent = userData.institution || 'N/A';
                document.getElementById('modalDate').textContent = userData.acc_date || 'N/A';
                document.getElementById('modalStatus').textContent = userData.status || 'N/A';
                
                // Display role (convert outsider/outside faculty to "Others")
                let displayRole = userData.role || 'N/A';
                if (displayRole.toLowerCase() === 'outsider' || displayRole.toLowerCase() === 'outside faculty') {
                    displayRole = 'Others';
                }
                document.getElementById('modalRole').textContent = displayRole;
                
                // Student/Outsider specific fields
                const studentFields = document.getElementById('studentFields');
                if (userData.role && (userData.role.toLowerCase() === 'student' || userData.role.toLowerCase() === 'outsider')) {
                    studentFields.style.display = 'block';
                    document.getElementById('modalSex').textContent = userData.sex || 'N/A';
                    document.getElementById('modalSchoolId').textContent = userData.schoolid || 'N/A';
                    document.getElementById('modalProgram').textContent = userData.program || 'N/A';
                    document.getElementById('modalSpecialization').textContent = userData.specialization || 'N/A';
                } else {
                    studentFields.style.display = 'none';
                }
            }

            // Fix modal backdrop issue - clean up when modal is hidden
            document.getElementById('userDetailsModal').addEventListener('hidden.bs.modal', function () {
                // Remove any remaining backdrop
                const backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) {
                    backdrop.remove();
                }
                
                // Reset body styles that might be affected
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            });
        });
    </script>

    <!-- User Details Modal -->
    <div class="modal fade" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background:#03324a;color:#fff;">
                    <h5 class="modal-title" id="userDetailsModalLabel">User Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Profile image (shown only when DB provides one) -->
                    <div class="text-center mb-4" id="modalProfileContainer" style="display: none;">
                        <img id="modalProfileImg" src="" alt="Profile" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover; border: 3px solid #03324a; display: none;">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <!-- Other-table details (name, role, institution, student-specific) -->
                            <p><strong>Name:</strong> <span id="modalName"></span></p>
                            <p><strong>Role:</strong> <span id="modalRole"></span></p>
                            <p><strong>Institution:</strong> <span id="modalInstitution"></span></p>
                            
                            <!-- Student/Outsider specific fields -->
                            <div id="studentFields" style="display: none;">
                                <p><strong>Sex:</strong> <span id="modalSex"></span></p>
                                <p><strong>Sr-Code:</strong> <span id="modalSchoolId"></span></p>
                                <p><strong>Program:</strong> <span id="modalProgram"></span></p>
                                <p><strong>Specialization:</strong> <span id="modalSpecialization"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <!-- Account table details (email, creation date, status) -->
                            <p><strong>Email:</strong> <span id="modalEmail"></span></p>
                            <p><strong>Creation Date:</strong> <span id="modalDate"></span></p>
                            <p><strong>Status:</strong> <span id="modalStatus"></span></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" id="deactivateAccountBtn" class="btn btn-danger">Deactivate Account</button>
                    <button type="button" id="deleteAccountBtn" class="btn btn-outline-danger" title="Delete Account">
                        <i class="bi bi-trash"></i> Delete
                    </button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <?php include 'includes/admin_profile_modal.php'; ?>
</body>
</html>
