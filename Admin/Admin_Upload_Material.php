<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
        header('Location: ../index.php');
        exit();
    }    require_once '../db_connect.php';
    
    $message = '';
    $messageType = '';

    if (isset($_SESSION['upload_message'])) {
        $message = $_SESSION['upload_message'];
        $messageType = $_SESSION['upload_message_type'];
        unset($_SESSION['upload_message']);
        unset($_SESSION['upload_message_type']);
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="../assets/css/admin_materials.css?v=2.1">
    <style>
        .sidebar {
            overflow-x: hidden;
        }

        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 20px 60px 20px 60px;
            background: #fff;
            height: 100vh;
            overflow: hidden;
            position: fixed;
            width: calc(100% - 250px);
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
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-arrow {
            position: absolute;
            left: 20px;
            color: #03324a;
            font-size: 1.2rem;
            text-decoration: none;
            display: flex;
            align-items: center;
        }

        .back-arrow:hover {
            color: #7c929f;
        }

        .materials-title {
            font-size: 1.5rem;
            font-weight: 500;
            color: var(--primary-color);
            letter-spacing: 0.5px;
            text-align: center;
            margin: 0;
        }


        .upload-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            height: calc(100vh - 150px);
            overflow: hidden;
        }

        .form-section, .preview-section {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 10px;
            height: 100%;
            overflow-y: auto;
            overflow-x: hidden;
        }

        .preview-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1px;
            height: calc(100% - 10px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            margin: 5px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #444;
        }

        .save-btn {
            background: #03324a;
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
            width: 100%;
        }

        .save-btn:hover {
            background: #7c929f;
        }

        .upload-zone {
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .upload-zone input[type="file"] {
            display: none;
        }

        @media (max-width: 1200px) {
            .main-content {
                padding: 32px 10px 0 10px;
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
                        <a class="nav-link d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdownUploadMaterial" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdownUploadMaterial" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i> FAQ</a></li>
                            <li><a class="dropdown-item" href="backup/backup.php"><i class="bi bi-hdd me-2"></i> Backup</a></li>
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
                <a href="Admin_Materials.php" class="back-arrow">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <div class="materials-title">Upload materials</div>
            </div>
        </div>
        
        <div class="upload-container">
            <div class="form-section">
                <form method="POST" action="materials_backend/upload_materials.php" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label">Category</label>
                        <div class="position-relative">
                            <select class="form-control pe-4" name="category" required>
                                <option value="">Select a category</option>
                                <optgroup label="BEED">
                                    <option value="beed_professional" <?php echo (isset($_POST['category']) && $_POST['category'] == 'beed_professional') ? 'selected' : ''; ?>>Professional Education</option>
                                    <option value="beed_general" <?php echo (isset($_POST['category']) && $_POST['category'] == 'beed_general') ? 'selected' : ''; ?>>General Education</option>
                                </optgroup>
                                <optgroup label="BSED">
                                    <option value="bsed_professional" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bsed_professional') ? 'selected' : ''; ?>>Professional Education</option>
                                    <option value="bsed_general" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bsed_general') ? 'selected' : ''; ?>>General Education</option>
                                    <option value="bsed_math" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bsed_math') ? 'selected' : ''; ?>>Specialization - Math</option>
                                    <option value="bsed_science" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bsed_science') ? 'selected' : ''; ?>>Specialization - Science</option>
                                    <option value="bsed_english" <?php echo (isset($_POST['category']) && $_POST['category'] == 'bsed_english') ? 'selected' : ''; ?>>Specialization - English</option>
                                </optgroup>
                            </select>
                            <i class="bi bi-chevron-down position-absolute" style="right: 12px; top: 50%; transform: translateY(-50%); pointer-events: none; color: #666;"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Files</label>
                        <div class="alert alert-info">
                            <small><i class="bi bi-info-circle"></i> Maximum file size: 10MB per file. Supported formats: PDF, DOC, DOCX, PPT</small>
                        </div>
                        <div class="upload-zone" id="dropZone" onclick="document.getElementById('fileInput').click();">
                            <i class="bi bi-cloud-upload" style="font-size: 2rem; color: #666;"></i>
                            <p class="mt-2">Click to upload or drag and drop files</p>
                            <p class="text-muted small">Supported formats: PDF, DOC, DOCX, PPT</p>
                            <input type="file" id="fileInput" name="fileInput[]" multiple
                                accept=".pdf,.doc,.docx,.ppt">
                        </div>
                        <div id="fileList" class="mt-3"></div>
                    </div>
                    <button type="submit" class="save-btn">Save Material</button>
                </form>
            </div>
            
            <div class="preview-section">
                <div class="preview-box" id="previewBox">
                    <i class="bi bi-file-earmark-text" style="font-size: 3rem; color: #666;"></i>
                    <p class="text-muted mt-3">No document selected</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script>
     
        <?php if (!empty($message)): ?>
            Swal.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo $messageType == "success" ? "Success!" : "Oops..."; ?>',
                text: '<?php echo addslashes($message); ?>',
                confirmButtonColor: '<?php echo $messageType == "success" ? "#03324a" : "#d33"; ?>'
            }).then((result) => {
                <?php if ($messageType == 'success'): ?>
                if (result.isConfirmed) {
                    window.location.href = 'Admin_Materials.php';
                }
                <?php endif; ?>
            });
        <?php endif; ?>
        
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const previewBox = document.getElementById('previewBox');
        
        fileInput.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        fileInput.addEventListener('change', (e) => {
            const files = Array.from(e.target.files);
            updateFileList(files);
            if (files.length > 0) {
                updatePreview(files[0]);
            }
        });

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.style.borderColor = '#03324a';
            dropZone.style.backgroundColor = '#f8f9fa';
        });

        dropZone.addEventListener('dragleave', (e) => {
            e.preventDefault();
            dropZone.style.borderColor = '#ccc';
            dropZone.style.backgroundColor = '#fff';
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            const files = Array.from(e.dataTransfer.files);
            if (files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                updateFileList(files);
                updatePreview(files[0]);
            }
        });

        function updateFileList(files) {
            const fileList = document.getElementById('fileList');
            fileList.innerHTML = '';
            
            files.forEach((file, index) => {
                const fileItem = document.createElement('div');
                fileItem.className = 'p-2 mb-2 border rounded d-flex align-items-center';
                
                const extension = file.name.split('.').pop().toLowerCase();
                let iconClass = 'bi-file-earmark';
                if (extension === 'pdf') iconClass = 'bi-file-earmark-pdf';
                else if (['doc', 'docx'].includes(extension)) iconClass = 'bi-file-earmark-word';
                else if (['ppt', 'pptx'].includes(extension)) iconClass = 'bi-file-earmark-ppt';
                else if (['xls', 'xlsx'].includes(extension)) iconClass = 'bi-file-earmark-excel';
                
                fileItem.innerHTML = `
                    <i class="bi ${iconClass} me-2"></i>
                    <span class="flex-grow-1">${file.name} <small class="text-muted">(${extension.toUpperCase()})</small></span>
                    <button type="button" class="btn btn-sm text-danger" onclick="removeFile(${index})">
                        <i class="bi bi-x"></i>
                    </button>
                `;
                fileItem.addEventListener('click', (e) => {
                    if (!e.target.closest('button')) {
                        updatePreview(file);
                    }
                });
                fileList.appendChild(fileItem);
            });
        }

        function removeFile(index) {
            const dt = new DataTransfer();
            const files = Array.from(fileInput.files);
            files.splice(index, 1);
            
            files.forEach(file => dt.items.add(file));
            fileInput.files = dt.files;
            
            updateFileList(files);
            if (files.length > 0) {
                updatePreview(files[0]);
            } else {
                previewBox.innerHTML = `
                    <i class="bi bi-file-earmark-text" style="font-size: 3rem; color: #666;"></i>
                    <p class="text-muted mt-3">No document selected</p>
                `;
            }
        }

        function updatePreview(file) {
            previewBox.innerHTML = '';
            const extension = file.name.split('.').pop().toLowerCase();

            if (file.type.includes('pdf') || extension === 'pdf') {
                const obj = document.createElement('object');
                obj.data = URL.createObjectURL(file);
                obj.type = 'application/pdf';
                obj.style.width = '100%';
                obj.style.height = '100%';
                previewBox.appendChild(obj);
            } else if (file.type.includes('image')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.style.maxWidth = '100%';
                img.style.maxHeight = '100%';
                img.style.objectFit = 'contain';
                previewBox.appendChild(img);
            } else if (['doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx'].includes(extension)) {
           
                previewBox.innerHTML = `
                    <div class="text-center">
                        <i class="bi bi-file-earmark-${getFileIcon(extension)}" style="font-size: 4rem; color: #03324a;"></i>
                        <h4 class="mt-3">${file.name}</h4>
                        <p class="text-muted">File Type: ${extension.toUpperCase()}</p>
                        <p class="text-muted">Size: ${(file.size / (1024 * 1024)).toFixed(2)} MB</p>
                        <div class="alert alert-info mt-3">
                            <small><i class="bi bi-info-circle"></i> Preview will be available after upload</small>
                        </div>
                    </div>
                `;
            } 
            
            else {
                previewBox.innerHTML = `
                    <div class="text-center">
                        <i class="bi bi-file-earmark-text" style="font-size: 3rem; color: #666;"></i>
                        <h4 class="mt-3">${file.name}</h4>
                        <p class="text-muted">File Type: ${extension.toUpperCase()}</p>
                        <p class="text-muted">Size: ${(file.size / (1024 * 1024)).toFixed(2)} MB</p>
                    </div>
                `;
            }
        }

        function getFileIcon(extension) {
            switch(extension) {
                case 'doc':
                case 'docx':
                    return 'word';
                case 'ppt':
                case 'pptx':
                    return 'ppt';
                case 'xls':
                case 'xlsx':
                    return 'excel';
                case 'pdf':
                    return 'pdf';
                default:
                    return 'text';
            }
        }
    </script>
</body>
</html>
