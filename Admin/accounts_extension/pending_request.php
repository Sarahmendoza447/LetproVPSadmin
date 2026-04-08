<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
        header('Location: ../../index.php');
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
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

        .scrollable-table {
            max-height: 320px;
            overflow-y: auto;
        }
        .table thead th {
            position: sticky;
            top: 0;
            background: #f2f2f2;
            z-index: 2;
        }
        .filter-row {
            margin-bottom: 10px;
        }
        .action-btns {
            display: flex;
            gap: 8px;
        }

        /* Outsider details modal button colors that follow the site's primary color variable */
        .outsider-btn-primary {
            background: var(--primary-color, #03324a) !important;
            border-color: var(--primary-color, #03324a) !important;
            color: #ffffff !important;
        }
        .outsider-btn-primary:hover,
        .outsider-btn-primary:focus {
            filter: brightness(0.92);
        }
        .outsider-btn-outline-primary {
            border-color: var(--primary-color, #03324a) !important;
            color: var(--primary-color, #03324a) !important;
            background: transparent !important;
        }
        .outsider-btn-outline-primary:hover,
        .outsider-btn-outline-primary:focus {
            background: rgba(0,0,0,0.03);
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
                       
                        require_once '../../db_connect.php';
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
                <a class="nav-link active" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownPending" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownPending" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i> FAQ</a></li>
                            <li><a class="dropdown-item" href="../backup/backup.php"><i class="bi bi-hdd me-2"></i> Backup</a></li>
                            <li><a class="dropdown-item" href="../advance_settings/advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="terms_and_agreements.php"><i class="bi bi-file-text me-2"></i>Terms and Agreements</a></li>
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
        <div class="materials-header">
            <div class="materials-title-card" style="position: relative;">
                <a href="../Accounts.php" class="btn btn-link" style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #03324a; text-decoration: none; font-size: 1.2rem;">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="materials-title">Pending Request</div>
            </div>
        </div>

        <!-- ACCESS REQUEST TABLE -->
        <div>
            <h5 class="mb-2">ACCESS REQUEST</h5>
            <div class="row filter-row align-items-end">
                <div class="col-md-3">
                    <label for="access-sort-filter" class="form-label mb-0">Sort</label>
                    <select id="access-sort-filter" class="form-select form-select-sm">
                        <option value="desc">Newest First</option>
                        <option value="asc">Oldest First</option>
                    </select>
                </div>
            </div>
            <div class="scrollable-table border rounded">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="access-table-body">
                        <?php
                            // Fetch pending outsiders (original behavior)
                            require_once '../../db_connect.php';
                            $sql = "SELECT o.*, a.status, a.acc_date, a.accountid
                                    FROM outsider o
                                    INNER JOIN account a ON o.accountid = a.accountid
                                    WHERE a.status = 'Pending'
                                    ORDER BY a.acc_date DESC";
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $name = ucfirst(strtolower($row['lname'])) . ', ' . ucfirst(strtolower($row['fname']));
                                    if ($row['mi']) {
                                        $name .= ' ' . strtoupper($row['mi']) . '.';
                                    }
                                    $date = $row['acc_date'];
                                    $outsiderid = $row['outsiderid'];
                                    echo "<tr>
                                        <td>" . htmlspecialchars($name) . "</td>
                                        <td>" . htmlspecialchars($date) . "</td>
                                        <td>
                                            <a href='#' class='view-details-link' data-outsiderid='" . $outsiderid . "' style='color:#03324a;text-decoration:underline;'>View Details</a>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo '<tr><td colspan="3" class="text-center">No pending access requests found.</td></tr>';
                            }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Outsider Details Modal -->
        <div class="modal fade" id="outsiderDetailsModal" tabindex="-1" aria-labelledby="outsiderDetailsModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content" style="border-radius: 12px;">
                    <div class="modal-header">
                        <h5 class="modal-title" id="outsiderDetailsModalLabel">Outsider Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="outsider-details-body">

                        
                        <div class="text-center text-muted">Loading...</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-primary" id="reject-outsider-btn" style="border-color: #03324a; color: #03324a;">
                            Reject
                        </button>
                        <button type="button" class="btn" id="approve-outsider-btn" style="background-color: #03324a; border-color: #03324a; color: white;">
                            Accept
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/theme.js"></script>
    <script>
     
        document.addEventListener('DOMContentLoaded', function () {
            let outsiderIdForAction = null;

            document.querySelectorAll('.view-details-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const outsiderid = this.getAttribute('data-outsiderid');
                    outsiderIdForAction = outsiderid;
                    
                    document.getElementById('outsider-details-body').innerHTML = '<div class="text-center text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</div>';
                    
                    fetch('get_outsider_details.php?outsiderid=' + outsiderid)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success && data.details) {
                                let html = '<div class="container-fluid">';

                                for (const [key, value] of Object.entries(data.details)) {
                                    if (key === 'Program' || key === 'Specialization') continue; 
                                    
                                    const displayValue = value && value !== 'null' && value !== '' ? value : 'N/A';
                                    html += `<div class="mb-3">
                                        <label class="form-label fw-bold" style="color: #03324a;">${key}</label>
                                        <div class="form-control bg-light" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                            ${displayValue}
                                        </div>
                                    </div>`;
                                }

                                html += '<div class="row mb-3">';
                                html += `<div class="col-md-${data.show_specialization ? '6' : '12'}">
                                    <label class="form-label fw-bold" style="color: #03324a;">Program</label>
                                    <div class="form-control bg-light" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                        ${data.details.Program || 'N/A'}
                                    </div>
                                </div>`;
                                
                                if (data.show_specialization) {
                                    html += `<div class="col-md-6">
                                        <label class="form-label fw-bold" style="color: #03324a;">Specialization</label>
                                        <div class="form-control bg-light" style="border-radius: 8px; border: 1px solid #e0e0e0;">
                                            ${data.details.Specialization || 'N/A'}
                                        </div>
                                    </div>`;
                                }
                                html += '</div>';
                                
                                if (data.has_attachments) {
                                    html += `<div class="mt-4 pt-3 border-top">
                                        <h6 class="mb-3 fw-bold" style="color: #03324a;">Attachments</h6>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold" style="color: #03324a;">ID</label>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-primary btn-sm outsider-btn-outline-primary" onclick="previewAttachment(${outsiderid}, 'id')">
                                                        <i class="bi bi-eye"></i> Preview
                                                    </button>
                                                    <a href="download_attachment.php?outsiderid=${outsiderid}&type=id" 
                                                       target="_blank" class="btn btn-primary btn-sm outsider-btn-primary">
                                                        <i class="bi bi-download"></i> Download
                                                    </a>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold" style="color: #03324a;">Supporting Document</label>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-primary btn-sm outsider-btn-outline-primary" onclick="previewAttachment(${outsiderid}, 'file')">
                                                        <i class="bi bi-eye"></i> Preview
                                                    </button>
                                                    <a href="download_attachment.php?outsiderid=${outsiderid}&type=file" 
                                                       target="_blank" class="btn btn-primary btn-sm outsider-btn-primary">
                                                        <i class="bi bi-download"></i> Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>`;
                                }
                                
                                html += '</div>';
                                document.getElementById('outsider-details-body').innerHTML = html;
                            } else {
                                document.getElementById('outsider-details-body').innerHTML = '<div class="alert alert-warning">No details found for this outsider.</div>';
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching details:', error);
                            document.getElementById('outsider-details-body').innerHTML = '<div class="alert alert-danger">Failed to load details. Please try again.</div>';
                        });
                    
                    new bootstrap.Modal(document.getElementById('outsiderDetailsModal')).show();
                });
            });

            // Accept button
            document.getElementById('approve-outsider-btn').addEventListener('click', function() {
                if (!outsiderIdForAction) return;
                
                Swal.fire({
                    title: 'Accept Request?',
                    text: 'Are you sure you want to accept this access request?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#03324a',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Accept',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('update_outsider_status.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'outsiderid=' + encodeURIComponent(outsiderIdForAction) + '&action=accept'
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Account has been approved successfully.',
                                    icon: 'success',
                                    confirmButtonColor: '#03324a'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to approve: ' + data.message,
                                    icon: 'error',
                                    confirmButtonColor: '#03324a'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred while processing the request.',
                                icon: 'error',
                                confirmButtonColor: '#03324a'
                            });
                        });
                    }
                });
            });

            // Reject button
            document.getElementById('reject-outsider-btn').addEventListener('click', function() {
                if (!outsiderIdForAction) return;
                
                Swal.fire({
                    title: 'Reject Request?',
                    text: 'Are you sure you want to reject this access request? This action cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Reject',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('update_outsider_status.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'outsiderid=' + encodeURIComponent(outsiderIdForAction) + '&action=reject'
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire({
                                    title: 'Rejected!',
                                    text: 'Account request has been rejected and removed.',
                                    icon: 'success',
                                    confirmButtonColor: '#03324a'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Failed to reject: ' + data.message,
                                    icon: 'error',
                                    confirmButtonColor: '#03324a'
                                });
                            }
                        })
                        .catch(error => {
                            Swal.fire({
                                title: 'Error!',
                                text: 'An error occurred while processing the request.',
                                icon: 'error',
                                confirmButtonColor: '#03324a'
                            });
                        });
                    }
                });
            });
        });

        // preview PDF 
        function previewAttachment(outsiderid, type) {
            const previewUrl = `preview_attachment.php?outsiderid=${outsiderid}&type=${type}`;
            window.open(previewUrl, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
        }
    </script>
</body>
</html>
