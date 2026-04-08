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
            padding: 15px 440px;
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

            /* Value cards: transparent, blue left border, dropdown-like shadow */
            .stat-card {
                background: transparent;
                border: none;
                padding: 18px 18px 18px 14px;
                border-radius: 6px;
                position: relative;
                /* left-only border */
                box-shadow: 0 6px 18px rgba(3,50,74,0.04); /* subtle dropdown shadow */
            }
            .stat-card::before {
                content: '';
                position: absolute;
                left: 0;
                top: 6px;
                bottom: 6px;
                width: 6px;
                background: #03324a; /* primary blue left border */
                border-radius: 4px 0 0 4px;
            }
            .stat-title { color: #03324a; font-weight:600; font-size:0.95rem; }
            .stat-value { font-size:1.6rem; font-weight:700; color:#03324a; margin-top:6px; }
            .stat-sub { font-size:0.85rem; color: #6c757d; margin-top:6px; }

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

        #chart-gender-distribution {
            max-height: 340px !important;
            height: 340px !important;
        }

        #chart-students-program {
            max-height: 340px !important;
            height: 340px !important;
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
                <a class="nav-link active" href="Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                            <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownDashboard" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-gear"></i>
                                <span class="ms-2">Settings</span>
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="settingsDropdownDashboard" style="min-width:200px; background: #fff; border:none;">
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
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Admin Dashboard</div>
            </div>
        </div>

        <!-- Filters removed -->

        <!-- Summary cards -->
        <div class="row mb-4 justify-content-center">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-title">Total Accounts</div>
                    <div class="stat-value" id="stat-total-accounts">—</div>
                    <div class="stat-sub">
                        <span style="color: #03324a; font-weight: 600;">●</span> <span id="stat-active-accounts">—</span> Active &nbsp;
                        <span style="color: #dc3545; font-weight: 600;">●</span> <span id="stat-inactive-accounts">—</span> Inactive
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-title">Total Students</div>
                    <div class="stat-value" id="stat-total-students">—</div>
                    <div class="stat-sub">
                        <span style="color: #03324a; font-weight: 600;">●</span> <span id="stat-enrolled-students">—</span> Enrolled &nbsp;
                        <span style="color: #dc3545; font-weight: 600;">●</span> <span id="stat-unenrolled-students">—</span> Unenrolled
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-title">Total Faculty</div>
                    <div class="stat-value" id="stat-total-faculty">—</div>
                    <div class="stat-sub">Active faculty members</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-title">Total External Reviewees</div>
                    <div class="stat-value" id="stat-total-outsiders">—</div>
                    <div class="stat-sub">
                        <span style="color: #03324a; font-weight: 600;">●</span> <span id="stat-active-outsiders">—</span> Active &nbsp;
                        <span style="color: #6c757d; font-weight: 600;">●</span> <span id="stat-inactive-outsiders">—</span> Inactive
                    </div>
                    <div class="stat-sub">
                        <span id="pending-badge" style="display: inline-block; background: #dc3545; color: white; font-size: 0.7em; padding: 4px 10px; border-radius: 12px; margin-left: 0; vertical-align: middle;">
                            <i class="bi bi-exclamation-circle-fill" style="color: white; margin-right: 4px;"></i><span id="pending-badge-count">—</span> Pending
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts grid -->
        <div class="row g-3">
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <div class="chart-header">Student Distribution by Gender</div>
                                <canvas id="chart-gender-distribution"></canvas>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="chart-card">
                                <div class="chart-header">Students by Program</div>
                                <canvas id="chart-students-program"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3" style="margin-top:32px;">
                        <div class="col-12">
                            <div class="chart-card">
                                <div class="chart-header">Fail and Passing Rate of Students</div>
                                <canvas id="chart-pass-fail-rate" height="180" width="1150"></canvas>
                            </div>
                        </div>
                    </div>

        </div>

        <div style="height:40px;"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/theme.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    (function(){
        // Simple dashboard sample renderer using Chart.js and fake data
        if (typeof window === 'undefined') return;

        const charts = {};

        function createChart(id, cfg){
            const el = document.getElementById(id);
            if (!el || typeof Chart === 'undefined') return null;
            if (charts[id]) charts[id].destroy();
            charts[id] = new Chart(el, cfg);
            return charts[id];
        }

        function sampleData(){
            return {
                genderDistribution: { labels: ['Male','Female'], data: [95, 145] },
                studentsByProgram: { labels: ['General Education','Professional Education','Specialization'], data: [130, 85, 25] },
                enrollmentTrend: { labels: ['2021-2022','2022-2023','2023-2024','2024-2025'], data: [170, 190, 210, 240] },
                examPerformance: { labels: ['Gen Ed','Prof Ed','Spec'], data: [78, 82, 74] },
                recentRegs: [ ['student@gmail.com','Student','2025-07-01'], ['outsider@gmail.com','Outsider','2025-07-09'], ['faculty2@gmail.com','Faculty','2025-07-15'] ],
                topPrograms: [ ['General Education', 45], ['Professional Education', 39], ['Specialization', 18] ]
            };
        }

        async function loadDashboardStats() {
            try {
                const response = await fetch('dashboard_backend/get_stats.php');
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('stat-total-accounts').textContent = data.total_accounts;
                    document.getElementById('stat-active-accounts').textContent = data.active_accounts;
                    document.getElementById('stat-inactive-accounts').textContent = data.inactive_accounts;
                    document.getElementById('stat-total-students').textContent = data.total_students;
                    document.getElementById('stat-enrolled-students').textContent = data.enrolled_students;
                    document.getElementById('stat-unenrolled-students').textContent = data.unenrolled_students;
                    document.getElementById('stat-total-faculty').textContent = data.total_faculty;
                    document.getElementById('stat-total-outsiders').textContent = data.total_outsiders;
                    document.getElementById('stat-active-outsiders').textContent = data.active_outsiders;
                    document.getElementById('stat-inactive-outsiders').textContent = data.inactive_outsiders;
                    const pendingBadge = document.getElementById('pending-badge');
                    const pendingBadgeCount = document.getElementById('pending-badge-count');
                    if (data.pending_outsiders > 0) {
                        pendingBadge.style.display = 'inline-block';
                        pendingBadgeCount.textContent = data.pending_outsiders;
                    } else {
                        pendingBadge.style.display = 'none';
                    }
                } else {
                    console.error('Error loading stats:', data.message);
                }
            } catch (error) {
                console.error('Error fetching stats:', error);
            }
        }

        async function loadStudentsByCourse() {
            try {
                const response = await fetch('dashboard_backend/get_students_by_course.php');
                const data = await response.json();
                console.log('Students by Course data:', data); // Debug log
                if (data.success) {
                    // Students by course (bar)
                    createChart('chart-students-program', {
                        type: 'bar',
                        data: { 
                            labels: data.labels, 
                            datasets: [{ 
                                label: 'Students', 
                                data: data.data, 
                                backgroundColor: ['#03324a','#7c929f','#b0bfc6'] 
                            }] 
                        },
                        options: { 
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins:{ legend:{ display:false } } 
                        }
                    });
                } else {
                    console.error('Error loading students by course:', data.message);
                }
            } catch (error) {
                console.error('Error fetching students by course:', error);
            }
        }

        async function loadGenderDistribution() {
            try {
                console.log('Fetching gender distribution...');
                const response = await fetch('dashboard_backend/get_gender_distribution.php');
                const data = await response.json();
                console.log('Gender distribution data:', data);
                
                if (data.success) {
                    // Gender distribution (pie)
                    createChart('chart-gender-distribution', {
                        type: 'pie',
                        data: { 
                            labels: data.labels, 
                            datasets: [{ 
                                data: data.data, 
                                backgroundColor: ['#03324a','#7c929f'] 
                            }] 
                        },
                        options: { 
                            responsive: true,
                            maintainAspectRatio: false
                        }
                    });
                } else {
                    console.error('Error loading gender distribution:', data.message);
                }
            } catch (error) {
                console.error('Error fetching gender distribution:', error);
            }
        }

        function renderAllSamples(){
            const s = sampleData();

            // Gender distribution chart is loaded from real data via loadGenderDistribution()

            // Enrollment trend (line)
            createChart('chart-enrollment-trend', {
                type: 'line',
                data: { labels: s.enrollmentTrend.labels, datasets: [{ label: 'Enrolled', data: s.enrollmentTrend.data, borderColor:'#03324a', backgroundColor:'rgba(3,50,74,0.06)', fill:true }] },
                options: { responsive:true }
            });

            // Exam performance (bar)
            createChart('chart-exam-performance', {
                type: 'bar',
                data: { labels: s.examPerformance.labels, datasets: [{ label: 'Average Score', data: s.examPerformance.data, backgroundColor: ['#03324a','#7c929f','#b0bfc6'] }] },
                options: { responsive:true }
            });

            // Recent registrations
            const regUl = document.getElementById('recent-registrations'); regUl.innerHTML = '';
            s.recentRegs.forEach(r => { const li = document.createElement('li'); li.textContent = `${r[0]} — ${r[1]} — ${r[2]}`; regUl.appendChild(li); });

            // Top programs
            const topOl = document.getElementById('top-programs-activity'); topOl.innerHTML = '';
            s.topPrograms.forEach(t => { const li = document.createElement('li'); li.textContent = `${t[0]} — ${t[1]} exams`; topOl.appendChild(li); });
        }

        async function applyFilters() {
            const month = document.getElementById('filter-month').value;
            const year = document.getElementById('filter-year').value;
            
            const params = new URLSearchParams();
            if (month) params.append('month', month);
            if (year) params.append('year', year);
            
            try {
                console.log('Applying filters:', { month, year });
                const response = await fetch('dashboard_backend/filter_dashboard.php?' + params.toString());
                const data = await response.json();
                console.log('Filter response:', data);
                
                if (data.success) {
                    // Update stat cards
                    document.getElementById('stat-total-accounts').textContent = data.total_accounts;
                    document.getElementById('stat-active-accounts').textContent = data.active_accounts;
                    document.getElementById('stat-inactive-accounts').textContent = data.inactive_accounts;
                    // document.getElementById('stat-total-students').textContent = data.total_students; // Removed to avoid override
                    document.getElementById('stat-total-faculty').textContent = data.total_faculty;
                    document.getElementById('stat-total-outsiders').textContent = data.total_outsiders;
                    document.getElementById('stat-active-outsiders').textContent = data.active_outsiders;
                    document.getElementById('stat-pending-outsiders').textContent = data.pending_outsiders;
                    document.getElementById('stat-inactive-outsiders').textContent = data.inactive_outsiders;
                    
                    const pendingBadge = document.getElementById('pending-badge');
                    const pendingBadgeCount = document.getElementById('pending-badge-count');
                    if (data.pending_outsiders > 0) {
                        pendingBadge.style.display = 'inline-block';
                        pendingBadgeCount.textContent = data.pending_outsiders;
                    } else {
                        pendingBadge.style.display = 'none';
                    }
                    
                    // Update gender distribution chart
                    createChart('chart-gender-distribution', {
                        type: 'pie',
                        data: { 
                            labels: data.gender_distribution.labels, 
                            datasets: [{ 
                                data: data.gender_distribution.data, 
                                backgroundColor: ['#03324a','#7c929f'] 
                            }] 
                        },
                        options: { 
                            responsive: true,
                            maintainAspectRatio: false
                        }
                    });
                    
                    // Update students by program chart
                    createChart('chart-students-program', {
                        type: 'bar',
                        data: { 
                            labels: data.students_by_program.labels, 
                            datasets: [{ 
                                label: 'Students', 
                                data: data.students_by_program.data, 
                                backgroundColor: ['#03324a','#7c929f','#b0bfc6'] 
                            }] 
                        },
                        options: { 
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins:{ legend:{ display:false } } 
                        }
                    });
                } else {
                    console.error('Error applying filters:', data.message);
                }
            } catch (error) {
                console.error('Error fetching filtered data:', error);
            }
        }

        async function loadTotalStudents() {
            try {
                const response = await fetch('dashboard_backend/get_enrollment_status_data.php');
                const data = await response.json();
                if (data.success) {
                    document.getElementById('stat-total-students').textContent = data.total_students;
                }
            } catch (error) {
                // fallback: leave as —
            }
        }

        // Init
        document.addEventListener('DOMContentLoaded', function(){
                        // Fixed horizontal bar chart for pass/fail (sample data)
                        // Fetch pass/fail data from backend and render chart
                        fetch('dashboard_backend/get_pass_fail_data.php')
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    createChart('chart-pass-fail-rate', {
                                        type: 'bar',
                                        data: {
                                            labels: ['Pass', 'Fail'],
                                            datasets: [{
                                                label: 'Number of Students',
                                                data: [data.pass, data.fail],
                                                backgroundColor: ['#03324a', '#dc3545'], // blue for Pass, red for Fail
                                                barThickness: 40 // fixed bar thickness
                                            }]
                                        },
                                        options: {
                                            indexAxis: 'y', // horizontal bars
                                            responsive: false,
                                            maintainAspectRatio: false,
                                            aspectRatio: 2.5,
                                            plugins: { legend: { display: false } },
                                            scales: {
                                                x: {
                                                    beginAtZero: true,
                                                    max: 150
                                                },
                                                y: {
                                                    ticks: { font: { size: 16 } }
                                                }
                                            }
                                        }
                                    });
                                } else {
                                    // fallback to static data if backend fails
                                    createChart('chart-pass-fail-rate', {
                                        type: 'bar',
                                        data: {
                                            labels: ['Pass', 'Fail'],
                                            datasets: [{
                                                label: 'Number of Students',
                                                data: [120, 45],
                                                backgroundColor: ['#03324a', '#dc3545'],
                                                barThickness: 40
                                            }]
                                        },
                                        options: {
                                            indexAxis: 'y',
                                            responsive: false,
                                            maintainAspectRatio: false,
                                            aspectRatio: 2.5,
                                            plugins: { legend: { display: false } },
                                            scales: {
                                                x: {
                                                    beginAtZero: true,
                                                    max: 150
                                                },
                                                y: {
                                                    ticks: { font: { size: 16 } }
                                                }
                                            }
                                        }
                                    });
                                }
                            })
                            .catch(() => {
                                // fallback to static data if fetch fails
                                createChart('chart-pass-fail-rate', {
                                    type: 'bar',
                                    data: {
                                        labels: ['Pass', 'Fail'],
                                        datasets: [{
                                            label: 'Number of Students',
                                            data: [120, 45],
                                            backgroundColor: ['#03324a', '#dc3545'],
                                            barThickness: 40
                                        }]
                                    },
                                    options: {
                                        indexAxis: 'y',
                                        responsive: false,
                                        maintainAspectRatio: false,
                                        aspectRatio: 2.5,
                                        plugins: { legend: { display: false } },
                                        scales: {
                                            x: {
                                                beginAtZero: true,
                                                max: 150
                                            },
                                            y: {
                                                ticks: { font: { size: 16 } }
                                            }
                                        }
                                    }
                                });
                            });
            loadDashboardStats();
            loadGenderDistribution();
            loadStudentsByCourse();
            loadTotalStudents();
            document.getElementById('filter-month').addEventListener('change', applyFilters);
            document.getElementById('filter-year').addEventListener('change', applyFilters);
            document.getElementById('apply-filters').addEventListener('click', applyFilters);
            document.getElementById('reset-dashboard-filters').addEventListener('click', function(){ 
                document.getElementById('dashboard-filters').reset(); 
                applyFilters();
            });
        });
    })();
    </script>
    <?php include 'includes/admin_profile_modal.php'; ?>
</body>
</html>
