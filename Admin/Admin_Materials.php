<?php
// Enable error logging for debugging on Hostinger
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');
ini_set('display_errors', 1);
error_reporting(E_ALL);

try {
    session_start();

    if (!isset($_SESSION['admin_id'])) {
        header('Location: /index.php');
        exit();
    }

    require_once __DIR__ . '/../db_connect.php';
    require_once __DIR__ . '/materials_backend/faculty_fetch.php';
    require_once __DIR__ . '/materials_backend/admin_fetch.php';
} catch (Exception $e) {
    die('Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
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
        .admin-comments-section {
            background: rgba(3, 50, 74, 0.03);
            border-radius: 4px;
            padding: 8px;
            margin-top: 8px;
            border-left: 3px solid #03324a;
        }
        
        .admin-comment {
            color: #03324a;
            font-size: 0.85rem;
            margin-bottom: 5px;
        }
        
        .admin-comment .comment-text {
            color: #495057;
            font-style: italic;
            margin-left: 5px;
        }
        
        .comment-edit-form textarea {
            border-color: #03324a;
            resize: none;
        }
        
        .comment-edit-form textarea:focus {
            border-color: #03324a;
            box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.25);
        }
        
        .admin-comments-section .btn {
            font-size: 0.75rem;
            padding: 2px 6px;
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
                        // Fetch admin name 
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
                <a class="nav-link" href="Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link active" href="Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownMaterials" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownMaterials" style="min-width:200px; background: #fff; border:none;">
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
                <div class="materials-title">Upload materials</div>
            </div>
        </div>

        <div class="container-fluid px-4">
            <ul class="nav nav-tabs mb-4" id="materialTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin-content" type="button" role="tab" aria-controls="admin-content" aria-selected="true">
                        View Admin Uploads
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="faculty-tab" data-bs-toggle="tab" data-bs-target="#faculty-content" type="button" role="tab" aria-controls="faculty-content" aria-selected="false">
                        View Faculty Uploads
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="materialTabsContent">
                <!-- Admin Tab Content -->
                <div class="tab-pane fade show active" id="admin-content" role="tabpanel" aria-labelledby="admin-tab">
                    <div class="add-material-section">
                        <button class="add-material-btn-left" onclick="uploadMaterial()" title="Add new material">
                            <i class="bi bi-plus"></i>
                            <span>Add Material</span>
                        </button>
                    </div>

                    <!-- BEED Partition -->
                    <div class="program-title-section">
                        <h1 class="main-program-title">BEED</h1>
                        <div class="program-partition-line"></div>
                    </div>
                    
                    <!-- BEED Dropdowns (Admin) -->
                    <div class="dropdown-sections" style="margin-bottom: 20px;">
                        <!-- ProfEd BEED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-beed-professional" aria-expanded="false">
                                <h3 class="course-title">Professional Education</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_beed_professional']) ? $adminMaterialCounts['admin_beed_professional'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>

                            <div class="collapse" id="admin-beed-professional">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_beed_professional']) && count($adminMaterials['admin_beed_professional']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_beed_professional'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for Professional Education.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- General Education for BEED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-beed-general" aria-expanded="false">
                                <h3 class="course-title">General Education</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_beed_general']) ? $adminMaterialCounts['admin_beed_general'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>
                            <div class="collapse" id="admin-beed-general">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_beed_general']) && count($adminMaterials['admin_beed_general']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_beed_general'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for General Education.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="section-separator"></div>

                    <!-- BSED Partition -->
                    <div class="program-title-section">
                        <h1 class="main-program-title">BSED</h1>
                        <div class="program-partition-line"></div>
                    </div>

                    <!-- BSED Dropdowns (Admin) -->
                    <div class="dropdown-sections" style="margin-bottom: 20px;">
                        <!-- ProfED BSED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-bsed-professional" aria-expanded="false">
                                <h3 class="course-title">Professional Education</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_bsed_professional']) ? $adminMaterialCounts['admin_bsed_professional'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>

                            <div class="collapse" id="admin-bsed-professional">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_bsed_professional']) && count($adminMaterials['admin_bsed_professional']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_bsed_professional'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for Professional Education.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- General Education for BSED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-bsed-general" aria-expanded="false">
                                <h3 class="course-title">General Education</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_bsed_general']) ? $adminMaterialCounts['admin_bsed_general'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>
                            <div class="collapse" id="admin-bsed-general">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_bsed_general']) && count($adminMaterials['admin_bsed_general']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_bsed_general'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for General Education.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Math for BSED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-bsed-math" aria-expanded="false">
                                <h3 class="course-title">Specialization - Math</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_bsed_math']) ? $adminMaterialCounts['admin_bsed_math'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>
                            <div class="collapse" id="admin-bsed-math">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_bsed_math']) && count($adminMaterials['admin_bsed_math']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_bsed_math'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for Math.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Science for BSED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-bsed-science" aria-expanded="false">
                                <h3 class="course-title">Specialization - Science</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_bsed_science']) ? $adminMaterialCounts['admin_bsed_science'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>
                            <div class="collapse" id="admin-bsed-science">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_bsed_science']) && count($adminMaterials['admin_bsed_science']) > 0): ?>
                                        <?php foreach ($adminMaterials['admin_bsed_science'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for Science.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- English for BSED -->
                        <div class="course-group">
                            <div class="course-header" data-bs-toggle="collapse" data-bs-target="#admin-bsed-english" aria-expanded="false">
                                <h3 class="course-title">Specialization - English</h3>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="reviewer-count"><?php echo isset($adminMaterialCounts['admin_bsed_english']) ? $adminMaterialCounts['admin_bsed_english'] : 0; ?></span>
                                    <i class="bi bi-chevron-down collapse-icon"></i>
                                </div>
                            </div>
                            <div class="collapse" id="admin-bsed-english">
                                <div class="reviewers-list">
                                    <?php if (isset($adminMaterials['admin_bsed_english']) && count($adminMaterials['admin_bsed_english']) > 0): ?>                                        <?php foreach ($adminMaterials['admin_bsed_english'] as $material): ?>
                                            <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-file-text"></i>
                                                        <span class="description-text"><?php echo htmlspecialchars($material['description'] ?: 'No description'); ?></span>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($material['date']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                        <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                    </span>
                                                    <?php if ($material['status'] === 'enabled'): ?>
                                                        <span onclick="event.stopPropagation();">
                                                            <i class="bi bi-eye"></i>
                                                            <select class="form-select form-select-sm d-inline-block" style="width: auto; font-size: 0.75rem; padding: 2px 6px; margin-left: 4px;" 
                                                                    onchange="updateVisibleTo(<?php echo $material['reviewerid']; ?>, this.value)">
                                                                <option value="All" <?php echo (empty($material['visibleto']) || $material['visibleto'] === 'All') ? 'selected' : ''; ?>>All</option>
                                                                <option value="BSU" <?php echo ($material['visibleto'] === 'BSU') ? 'selected' : ''; ?>>BSU</option>
                                                                <option value="Others" <?php echo ($material['visibleto'] === 'Others') ? 'selected' : ''; ?>>Others</option>
                                                            </select>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="no-reviewers">
                                            <p>No admin materials uploaded yet for English.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Faculty Tab Content -->
                <div class="tab-pane fade" id="faculty-content" role="tabpanel" aria-labelledby="faculty-tab">
                    <!-- Classes Section -->
                    <div class="program-title-section">
                        <h1 class="main-program-title">CLASSES</h1>
                        <div class="program-partition-line"></div>
                    </div>
                    <!-- A.Y. filter + Class Dropdowns -->
                    <?php
                        // Build list of unique academic years from $allClasses (if available)
                        $ayList = [];
                        if (isset($allClasses) && !empty($allClasses)) {
                            foreach ($allClasses as $c) {
                                if (!empty($c['academicyear'])) {
                                    $ayList[] = $c['academicyear'];
                                }
                            }
                            $ayList = array_values(array_unique($ayList));
                            // Sort descending so the latest/current AY is first
                            rsort($ayList);
                        }

                        // Decide default AY (first in list) or empty
                        $defaultAY = isset($ayList[0]) ? $ayList[0] : '';
                    ?>

                    <div class="mb-3 d-flex align-items-center gap-2">
                        <label for="ay-filter" class="form-label mb-0" style="font-weight:600;">A.Y.</label>
                        <select id="ay-filter" class="form-select form-select-sm" style="width: auto;">
                            <option value="All">All</option>
                            <?php foreach ($ayList as $ay): ?>
                                <option value="<?php echo htmlspecialchars($ay); ?>" <?php echo ($ay === $defaultAY) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ay); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Class Dropdowns -->
                    <div class="dropdown-sections" style="margin-bottom: 20px;">
                        <?php if (isset($allClasses) && !empty($allClasses)): ?>
                            <?php foreach ($allClasses as $classId => $class): ?>
                                <div class="course-group" data-ay="<?php echo htmlspecialchars($class['academicyear']); ?>">
                                    <div class="course-header" data-bs-toggle="collapse" data-bs-target="#class-<?php echo $class['classlistid']; ?>" aria-expanded="false">
                                        <h3 class="course-title"><?php echo htmlspecialchars($class['classname']); ?></h3>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="reviewer-count"><?php echo count($class['materials']); ?></span>
                                            <i class="bi bi-chevron-down collapse-icon"></i>
                                        </div>
                                    </div>
                                    <div class="collapse" id="class-<?php echo $class['classlistid']; ?>">
                                        <div class="reviewers-list">
                                            <!-- Class Information -->
                                            <div class="reviewer-item" style="background: #f8f9fa; cursor: default;">
                                                <div class="reviewer-title">Class Information</div>
                                                <div class="reviewer-meta">
                                                    <span>
                                                        <i class="bi bi-hash"></i>
                                                        Code: <?php echo htmlspecialchars($class['classcode']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-calendar"></i>
                                                        <?php echo htmlspecialchars($class['academicyear']); ?>
                                                    </span>
                                                    <span>
                                                        <i class="bi bi-link"></i>
                                                        Course: <?php echo htmlspecialchars($class['course_name'] ?? 'Unknown'); ?>
                                                    </span>
                                                    <?php if (!empty($class['faculty_name'])): ?>
                                                        <span>
                                                            <i class="bi bi-person"></i>
                                                            Faculty: <?php echo htmlspecialchars($class['faculty_name']); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <!-- Materials -->
                                            <?php if (!empty($class['materials'])): ?>
                                                <?php foreach ($class['materials'] as $material): ?>
                                                    <div class="reviewer-item" onclick="viewReviewer(<?php echo $material['reviewerid']; ?>)">
                                                        <div class="reviewer-title"><?php echo htmlspecialchars($material['title']); ?></div>
                                                        <div class="reviewer-meta">
                                                            <?php if ($material['description']): ?>
                                                                <span>
                                                                    <i class="bi bi-file-text"></i>
                                                                    <span class="description-text"><?php echo htmlspecialchars($material['description']); ?></span>
                                                                </span>
                                                            <?php endif; ?>
                                                            <span>
                                                                <i class="bi bi-calendar"></i>
                                                                <?php echo htmlspecialchars(date('M d, Y', strtotime($material['date']))); ?>
                                                            </span>
                                                            <span>
                                                                <i class="bi bi-circle-fill" style="color: <?php echo $material['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                                <?php echo htmlspecialchars(ucfirst($material['status'])); ?>
                                                            </span>
                                                        </div>
                                                        
                                                        <!-- Admin Comments Section -->
                                                        <div class="admin-comments-section mt-2" onclick="event.stopPropagation();">
                                                            <div class="comment-display" id="comment-display-<?php echo $material['reviewerid']; ?>">
                                                                <?php if ($material['comments'] && trim($material['comments'])): ?>
                                                                    <div class="admin-comment">
                                                                        <i class="bi bi-chat-square-text" style="color: #03324a;"></i>
                                                                        <strong style="color: #03324a;">Add Comment:</strong>
                                                                        <span class="comment-text"><?php echo htmlspecialchars($material['comments']); ?></span>
                                                                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="editComment(<?php echo $material['reviewerid']; ?>, '<?php echo htmlspecialchars(addslashes($material['comments'])); ?>')">
                                                                            <i class="bi bi-pencil"></i>
                                                                        </button>
                                                                    </div>
                                                                <?php else: ?>
                                                                    <button class="btn btn-sm btn-outline-primary" onclick="addComment(<?php echo $material['reviewerid']; ?>)">
                                                                        <i class="bi bi-plus-circle"></i> Add Comment
                                                                    </button>
                                                                <?php endif; ?>
                                                            </div>
                                                            
                                                            <!-- Comment Edit Form (initially hidden) -->
                                                            <div class="comment-edit-form" id="comment-edit-<?php echo $material['reviewerid']; ?>" style="display: none;">
                                                                <div class="input-group mt-2">
                                                                    <textarea class="form-control" id="comment-input-<?php echo $material['reviewerid']; ?>" 
                                                                            placeholder="Enter admin comment..." rows="2"><?php echo htmlspecialchars($material['comments']); ?></textarea>
                                                                    <button class="btn btn-success" onclick="saveComment(<?php echo $material['reviewerid']; ?>)">
                                                                        <i class="bi bi-check"></i>
                                 f                                   </button>
                                                                    <button class="btn btn-secondary" onclick="cancelComment(<?php echo $material['reviewerid']; ?>)">
                                                                        <i class="bi bi-x"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="no-reviewers">
                                                    <p>No materials uploaded for this class yet.</p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-reviewers">
                                <p>No classes found in the system.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

   
        <?php include 'materials_backend/manage_materials.php'; ?>

        <div class="container-fluid px-4" style="display: none;">
            <?php
            require_once '../db_connect.php';
            
            $sql = "SELECT r.*, 
                           f.fname as faculty_fname, f.lname as faculty_lname, f.mi as faculty_mi,
                           c.course_name, s.specialization_name,
                           uc.usercourseid
                    FROM reviewer r
                    INNER JOIN user_course uc ON r.usercourseid = uc.usercourseid
                    INNER JOIN faculty f ON r.facultyid = f.facultyid
                    INNER JOIN course c ON uc.courseid = c.courseid
                    LEFT JOIN specialization s ON uc.specializationid = s.specializationid
                    ORDER BY uc.usercourseid, r.date_modified DESC, r.date_uploaded DESC";
            
            $result = $conn->query($sql);
            $groupedReviewers = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $courseKey = $row['usercourseid'];
                    $courseName = $row['course_name'];
                    if ($row['specialization_name'] && $row['specialization_name'] !== 'None') {
                        $courseName .= ' - ' . $row['specialization_name'];
                    }
                    
                    if (!isset($groupedReviewers[$courseKey])) {
                        $groupedReviewers[$courseKey] = [
                            'course_name' => $courseName,
                            'reviewers' => []
                        ];
                    }
                    
                    $facultyName = $row['faculty_fname'];
                    if ($row['faculty_mi']) {
                        $facultyName .= ' ' . $row['faculty_mi'] . '.';
                    }
                    $facultyName .= ' ' . $row['faculty_lname'];
                    
                    $displayDate = $row['date_modified'] ? $row['date_modified'] : $row['date_uploaded'];
                    
                    $groupedReviewers[$courseKey]['reviewers'][] = [
                        'reviewerid' => $row['reviewerid'],
                        'title' => $row['reviewertitle'],
                        'faculty_name' => $facultyName,
                        'date' => $displayDate,
                        'status' => $row['status']
                    ];
                }
            }

            if (empty($groupedReviewers)): ?>
                <div class="no-reviewers">
                    <i class="bi bi-folder-x" style="font-size: 3rem; color: #ddd;"></i>
                    <p>No reviewers uploaded yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($groupedReviewers as $courseKey => $courseData): ?>
                    <div class="course-group">
                        <div class="course-header" data-bs-toggle="collapse" data-bs-target="#course-<?php echo $courseKey; ?>" aria-expanded="false">
                            <h3 class="course-title"><?php echo htmlspecialchars($courseData['course_name']); ?></h3>
                            <div class="d-flex align-items-center gap-2">
                                <span class="reviewer-count"><?php echo count($courseData['reviewers']); ?></span>
                                <i class="bi bi-chevron-down collapse-icon"></i>
                            </div>
                        </div>
                        <div class="collapse" id="course-<?php echo $courseKey; ?>">
                            <div class="reviewers-list">
                                <?php foreach ($courseData['reviewers'] as $reviewer): ?>
                                    <div class="reviewer-item" onclick="viewReviewer(<?php echo $reviewer['reviewerid']; ?>)">
                                        <div class="reviewer-title"><?php echo htmlspecialchars($reviewer['title']); ?></div>
                                        <div class="reviewer-meta">
                                            <span>
                                                <i class="bi bi-person"></i>
                                                <?php echo htmlspecialchars($reviewer['faculty_name']); ?>
                                            </span>
                                            <span>
                                                <i class="bi bi-calendar"></i>
                                                <?php echo htmlspecialchars($reviewer['date']); ?>
                                            </span>
                                            <span>
                                                <i class="bi bi-circle-fill" style="color: <?php echo $reviewer['status'] === 'enabled' ? '#28a745' : '#6c757d'; ?>; font-size: 0.5rem;"></i>
                                                <?php echo htmlspecialchars(ucfirst($reviewer['status'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentMaterialId = null;
        
        function viewReviewer(reviewerId) {
            openEditMaterial(reviewerId);
        }

        function uploadMaterial() {
            event.stopPropagation();
            window.location.href = 'Admin_Upload_Material.php';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const collapseElements = document.querySelectorAll('.collapse');
            collapseElements.forEach(function(collapse) {
                collapse.addEventListener('show.bs.collapse', function() {
                    const header = document.querySelector('[data-bs-target="#' + this.id + '"]');
                    header.classList.remove('collapsed');
                });
                
                collapse.addEventListener('hide.bs.collapse', function() {
                    const header = document.querySelector('[data-bs-target="#' + this.id + '"]');
                    header.classList.add('collapsed');
                });
            });
            
            document.querySelectorAll('.course-header').forEach(function(header) {
                header.classList.add('collapsed');
            });
        });

        // Admin Comment Functions
        function addComment(reviewerId) {
            showCommentEditForm(reviewerId);
        }

        function editComment(reviewerId, currentComment) {
            showCommentEditForm(reviewerId);
        }

        function showCommentEditForm(reviewerId) {
            document.getElementById(`comment-display-${reviewerId}`).style.display = 'none';
            document.getElementById(`comment-edit-${reviewerId}`).style.display = 'block';
            document.getElementById(`comment-input-${reviewerId}`).focus();
        }

        function cancelComment(reviewerId) {
            document.getElementById(`comment-display-${reviewerId}`).style.display = 'block';
            document.getElementById(`comment-edit-${reviewerId}`).style.display = 'none';
        }

        function saveComment(reviewerId) {
            const commentInput = document.getElementById(`comment-input-${reviewerId}`);
            const comment = commentInput.value.trim();

            fetch('materials_backend/update_admin_comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    reviewerid: reviewerId,
                    comment: comment
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCommentDisplay(reviewerId, comment);
                    cancelComment(reviewerId);
                } else {
                    alert('Error saving comment: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving comment. Please try again.');
            });
        }

        function updateCommentDisplay(reviewerId, comment) {
            const displayDiv = document.getElementById(`comment-display-${reviewerId}`);
            
            if (comment && comment.trim()) {
                displayDiv.innerHTML = `
                    <div class="admin-comment">
                        <i class="bi bi-chat-square-text" style="color: #03324a;"></i>
                        <strong style="color: #03324a;">Admin Comment:</strong>
                        <span class="comment-text">${escapeHtml(comment)}</span>
                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="editComment(${reviewerId}, '${escapeHtml(comment).replace(/'/g, '\\\'')}')">
                            <i class="bi bi-pencil"></i>
                        </button>
                    </div>
                `;
            } else {
                displayDiv.innerHTML = `
                    <button class="btn btn-sm btn-outline-primary" onclick="addComment(${reviewerId})">
                        <i class="bi bi-plus-circle"></i> Add Admin Comment
                    </button>
                `;
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function updateVisibleTo(reviewerId, visibleTo) {
            fetch('materials_backend/update_visible_to.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    reviewerid: reviewerId,
                    visibleto: visibleTo
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Visible to updated successfully:', data);
                } else {
                    alert('Error updating visible to: ' + data.message);
                    // Optionally reload to reset the dropdown to previous value
                    location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error updating visible to. Please try again.');
                // Optionally reload to reset the dropdown to previous value
                location.reload();
            });
        }

        // A.Y. filter for classes (faculty tab)
        function applyAYFilter() {
            const aySelect = document.getElementById('ay-filter');
            if (!aySelect) return;

            const selected = aySelect.value;
            const groups = document.querySelectorAll('#faculty-content .dropdown-sections .course-group');
            groups.forEach(g => {
                const groupAY = g.getAttribute('data-ay') || '';
                if (selected === 'All' || selected === '' || groupAY === selected) {
                    g.style.display = '';
                } else {
                    g.style.display = 'none';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const aySelect = document.getElementById('ay-filter');
            if (aySelect) {
                // filter immediately based on default selected option
                applyAYFilter();

                aySelect.addEventListener('change', function() {
                    applyAYFilter();
                });
            }
        });
    </script>
</body>
</html>