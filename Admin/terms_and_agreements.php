<?php
session_start();
// Check if user is logged in (admin)
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    header('Location: Admin_login.php');
    exit;
}

// Set proper character encoding
header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms and Conditions - LETPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
    <style>
        :root {
            --primary-color: #003049;
            --secondary-color: #f8f9fa;
            --border-color: #e5e7eb;
            --text-primary: #374151;
            --text-secondary: #6b7280;
            --text-muted: #9ca3af;
        }

        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px 60px;
            background: #f5f5f5;
            min-height: 100vh;
        }

        .terms-container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .terms-header {
            background-color: white;
            border-bottom: 2px solid var(--primary-color);
            padding: 24px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .terms-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .close-button {
            background-color: #f3f4f6;
            border: none;
            border-radius: 20px;
            padding: 8px 12px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .close-button:hover {
            background-color: #e5e7eb;
        }

        .close-button i {
            color: var(--primary-color);
            font-size: 18px;
        }

        .terms-content {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            padding-bottom: 20px;
        }

        .document-header {
            text-align: center;
            padding: 40px 32px;
            background-color: var(--secondary-color);
            border-bottom: 1px solid var(--border-color);
        }

        .document-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 12px;
        }

        .document-subtitle {
            font-size: 18px;
            font-weight: 500;
            color: var(--text-secondary);
            margin-bottom: 16px;
        }

        .effective-date {
            font-size: 14px;
            color: var(--text-muted);
            font-style: italic;
        }

        .section-title {
            font-size: 17px;
            font-weight: 600;
            color: var(--primary-color);
            margin-top: 40px;
            margin-bottom: 16px;
            padding: 12px 32px;
            padding-left: 44px;
            border-left: 3px solid var(--primary-color);
        }

        .section-text {
            font-size: 14px;
            line-height: 1.8;
            color: var(--text-primary);
            margin-bottom: 16px;
            padding: 0 32px;
            text-align: justify;
        }

        .section-text ul {
            padding-left: 20px;
            margin-top: 8px;
        }

        .section-text li {
            margin-bottom: 8px;
        }

        .last-updated {
            font-size: 13px;
            color: var(--text-muted);
            font-style: italic;
            text-align: center;
            margin-top: 40px;
            padding: 32px 32px 24px;
            border-top: 1px solid var(--border-color);
            background-color: var(--secondary-color);
        }

        /* Custom scrollbar */
        .terms-content::-webkit-scrollbar {
            width: 8px;
        }

        .terms-content::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .terms-content::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .terms-content::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        @media print {
            .terms-header .close-button {
                display: none;
            }
            .terms-content {
                max-height: none;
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
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php
                        require_once __DIR__ . '/../db_connect.php';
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
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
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
                            <li><a class="dropdown-item active" href="terms_and_agreements.php"><i class="bi bi-file-earmark-ruled me-2"></i>Terms and Agreements</a></li>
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
    <div class="terms-container">
        <div class="terms-header">
            <h1 class="terms-title">Terms and Conditions of Use</h1>
            <div>
                <a href="TA_backend/edit_terms_and_agreements.php" class="btn btn-primary me-2" style="background-color: #003049; border: none; padding: 8px 16px; border-radius: 6px; text-decoration: none;">
                    <i class="fas fa-edit me-1"></i>Edit
                </a>
                <button class="close-button" onclick="window.history.back();" title="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <div class="terms-content">
            <?php
            require_once '../db_connect.php';
            
            // Set UTF-8 encoding for the connection
            $conn->set_charset('utf8mb4');
            
            // Fetch all sections
            $query = "SELECT * FROM terms_and_agreements WHERE is_active = 1 ORDER BY section_number ASC";
            $result = $conn->query($query);
            
            $header_data = [];
            $sections = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    if ($row['section_number'] == 0) {
                        $header_data = explode('|', $row['section_content']);
                    } else {
                        $sections[] = $row;
                    }
                }
            }
            
            // Display header
            ?>
            <div class="document-header">
                <div class="document-title"><?php echo $header_data[0] ?? 'LETPRO Educational Platform'; ?></div>
                <div class="document-subtitle"><?php echo $header_data[1] ?? 'Terms and Conditions of Use'; ?></div>
                <div class="effective-date">Effective Date: <?php echo $header_data[2] ?? 'October 19, 2025'; ?></div>
            </div>

            <?php
            // Display all sections
            foreach ($sections as $section) {
                echo '<h2 class="section-title">' . $section['section_number'] . '. ' . $section['section_title'] . '</h2>';
                
                // Check if content has bullet points
                $content = $section['section_content'];
                
                if (strpos($content, '•') !== false) {
                    // Convert bullet points to HTML list
                    $lines = explode("\n", $content);
                    echo '<p class="section-text">';
                    
                    $in_list = false;
                    $intro_text = '';
                    
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (empty($line)) continue;
                        
                        // Check if line starts with bullet point
                        if (mb_substr($line, 0, 1, 'UTF-8') === '•') {
                            if (!$in_list) {
                                if (!empty($intro_text)) {
                                    echo $intro_text . '<br>';
                                    $intro_text = '';
                                }
                                echo '<ul>';
                                $in_list = true;
                            }
                            // Remove bullet and trim
                            $item = trim(mb_substr($line, 1, null, 'UTF-8'));
                            if (!empty($item)) {
                                echo '<li>' . $item . '</li>';
                            }
                        } else {
                            if ($in_list) {
                                echo '</ul>';
                                $in_list = false;
                            }
                            // Store intro text to display before list
                            if (!$in_list && !empty($line)) {
                                $intro_text = $line;
                            } else if (!empty($line)) {
                                echo $line . '<br>';
                            }
                        }
                    }
                    
                    if ($in_list) {
                        echo '</ul>';
                    }
                    echo '</p>';
                } else {
                    // Regular paragraph
                    echo '<p class="section-text">' . nl2br($content) . '</p>';
                }
            }
            
            $conn->close();
            ?>


        </div>
    </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
