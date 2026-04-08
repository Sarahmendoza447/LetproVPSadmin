<?php
session_start();
// Check if user is logged in (admin)
if (!isset($_SESSION['admin_accountid']) && !isset($_SESSION['admin_email'])) {
    header('Location: ../Admin_login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Terms and Conditions - LETPRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #003049;
            --secondary-color: #f8f9fa;
            --border-color: #e5e7eb;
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

        .edit-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            background-color: white;
            border-radius: 12px;
            padding: 24px 32px;
            margin-bottom: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .btn-back {
            background-color: #f3f4f6;
            color: var(--primary-color);
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: background-color 0.3s;
        }

        .btn-back:hover {
            background-color: #e5e7eb;
            color: var(--primary-color);
        }

        .section-card {
            background-color: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: box-shadow 0.3s;
        }

        .section-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--border-color);
        }

        .section-number {
            display: inline-block;
            background-color: var(--primary-color);
            color: white;
            padding: 4px 12px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            margin-right: 12px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
            flex-grow: 1;
        }

        .btn-edit {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: opacity 0.3s;
        }

        .btn-edit:hover {
            opacity: 0.85;
        }

        .section-content {
            font-size: 14px;
            line-height: 1.8;
            color: #374151;
            white-space: pre-wrap;
        }

        .header-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, #005073 100%);
            color: white;
            border-radius: 12px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-title-section h2 {
            margin: 0 0 8px 0;
            font-size: 28px;
            font-weight: 700;
        }

        .header-title-section p {
            margin: 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .last-updated {
            font-size: 13px;
            color: #9ca3af;
            margin-top: 12px;
            font-style: italic;
        }

        textarea.form-control {
            min-height: 150px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-upper">
            <div class="logo">
                <img src="../../assets/images/letpro.png" alt="LET PRO Logo">
            </div>
        </div>
        <div class="sidebar-lower">
            <div class="profile-section">
                <div class="profile-pic">
                    <i class="bi bi-person"></i>
                </div>
                <div class="profile-name">
                    <?php
                        require_once __DIR__ . '/../../db_connect.php';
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
                <a class="nav-link" href="../Admin_Dashboard.php"><i class="bi bi-house-door-fill"></i> Home</a>
                <a class="nav-link" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>

                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdown" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="../backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item active" href="../terms_and_agreements.php"><i class="bi bi-file-earmark-ruled me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="nav-divider" style="margin-top:20px;"></div>
            <a class="logout mt-auto" href="../../index.php">
                <i class="bi bi-box-arrow-left"></i>
                <span>LOG OUT</span>
            </a>
        </div>
    </div>
    
    <div class="main-content">
    <div class="edit-container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-edit me-2"></i>Edit Terms and Conditions
            </h1>
            <a href="../terms_and_agreements.php" class="btn-back">
                <i class="fas fa-eye me-2"></i>Preview
            </a>
        </div>

        <div id="sections-container">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3 text-muted">Loading sections...</p>
            </div>
        </div>
    </div>
    </div>

    <script>
        let sectionsData = [];

        async function loadSections() {
            try {
                const response = await fetch('get_terms.php');
                const data = await response.json();

                if (data.success) {
                    sectionsData = data.sections;
                    renderSections();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to load sections'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load terms and conditions'
                });
                console.error('Error:', error);
            }
        }

        function renderSections() {
            const container = document.getElementById('sections-container');
            container.innerHTML = '';

            sectionsData.forEach(section => {
                if (section.section_number === 0) {
                    // Render header
                    const parts = section.section_content.split('|');
                    const headerCard = `
                        <div class="header-card">
                            <div class="header-info">
                                <div class="header-title-section">
                                    <h2>${parts[0] || 'LETPRO Educational Platform'}</h2>
                                    <p>${parts[1] || 'Terms and Conditions of Use'}</p>
                                </div>
                                <button class="btn-edit" onclick="editHeader(${section.id})">
                                    <i class="fas fa-edit me-1"></i>Edit Header
                                </button>
                            </div>
                            <div class="last-updated">Effective Date: ${parts[2] || 'October 19, 2025'}</div>
                        </div>
                    `;
                    container.insertAdjacentHTML('beforeend', headerCard);
                } else {
                    // Render section
                    const sectionCard = `
                        <div class="section-card">
                            <div class="section-header">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <span class="section-number">${section.section_number}</span>
                                    <h3 class="section-title">${section.section_title}</h3>
                                </div>
                                <button class="btn-edit" onclick="editSection(${section.id})">
                                    <i class="fas fa-edit me-1"></i>Edit
                                </button>
                            </div>
                            <div class="section-content">${formatContent(section.section_content)}</div>
                            <div class="last-updated">Last updated: ${new Date(section.last_updated).toLocaleString()}</div>
                        </div>
                    `;
                    container.insertAdjacentHTML('beforeend', sectionCard);
                }
            });
        }

        function formatContent(content) {
            // Replace bullet points with HTML list items for display
            return content.replace(/\n/g, '<br>');
        }

        async function editHeader(id) {
            const section = sectionsData.find(s => s.id === id);
            if (!section) return;

            const parts = section.section_content.split('|');

            const { value: formValues } = await Swal.fire({
                title: 'Edit Header',
                html: `
                    <div class="text-start">
                        <label class="form-label">Document Title</label>
                        <input id="doc-title" class="form-control mb-3" value="${parts[0] || ''}">
                        <label class="form-label">Subtitle</label>
                        <input id="doc-subtitle" class="form-control mb-3" value="${parts[1] || ''}">
                        <label class="form-label">Effective Date</label>
                        <input id="doc-date" class="form-control" value="${parts[2] || ''}">
                    </div>
                `,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Save',
                confirmButtonColor: '#003049',
                preConfirm: () => {
                    return [
                        document.getElementById('doc-title').value,
                        document.getElementById('doc-subtitle').value,
                        document.getElementById('doc-date').value
                    ];
                }
            });

            if (formValues) {
                const newContent = formValues.join('|');
                await saveSection(id, newContent);
            }
        }

        async function editSection(id) {
            const section = sectionsData.find(s => s.id === id);
            if (!section) return;

            const { value: content } = await Swal.fire({
                title: `Edit Section ${section.section_number}: ${section.section_title}`,
                html: `
                    <div class="text-start">
                        <label class="form-label">Section Content</label>
                        <textarea id="section-content" class="form-control" rows="10">${section.section_content}</textarea>
                    </div>
                `,
                width: '800px',
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'Save',
                confirmButtonColor: '#003049',
                preConfirm: () => {
                    return document.getElementById('section-content').value;
                }
            });

            if (content !== undefined) {
                await saveSection(id, content);
            }
        }

        async function saveSection(id, content) {
            try {
                const response = await fetch('update_section.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: id,
                        section_content: content
                    })
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success',
                        text: 'Section updated successfully',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadSections(); // Reload to show updated content
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to update section'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to save changes'
                });
                console.error('Error:', error);
            }
        }

        // Load sections on page load
        document.addEventListener('DOMContentLoaded', loadSections);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
