<?php
    session_start();
    if (!isset($_SESSION['user_id'])) {
        header('Location: Faculty_Login.php');
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Faculty Dashboard - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css">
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
            padding: 20px 60px 0 60px;
            background: #fff;
            height: 100vh;
            overflow: auto;
        }

        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px; /* Reduced from 36px */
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
                <img src="/final/assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>
                </div>
            </div>
            <div class="nav-divider"></div>
            <div class="nav flex-column w-100">
                <a class="nav-link " href="Faculty_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link active" href="Faculty_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Faculty_Exams.php"><i class="bi bi-file-text"></i> Exams</a>
                <a class="nav-link" href="Faculty_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="Faculty_ClassList.php"><i class="bi bi-people"></i> Class List</a>
                <a class="nav-link" href="Faculty_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <a class="nav-link" href="Faculty_Settings.php"><i class="bi bi-gear"></i> Settings</a>
            </div>
            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="Faculty_Login.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    <div class="main-content">
        <div class="materials-header">
            <div class="materials-title-card">
                <div class="materials-title">Upload materials</div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/final/assets/js/theme.js"></script>
</body>
</html>
