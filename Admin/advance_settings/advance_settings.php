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
    <title>Advance Settings - LET-PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../../assets/css/admin_materials.css?v=2.1">
    <style>
        .main-content {
            margin-left: 250px;
            margin-top: 10px;
            padding: 20px 60px 0 60px;
            background: #fff;
            min-height: 100vh;
            overflow: auto;
        }

        .materials-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px; 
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

        .settings-card {
            background: #fff;
            border: 1px solid #e5e5e5;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .settings-card h5 {
            color: #03324a;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #03324a;
        }

        .form-label {
            color: #03324a;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border: 1px solid #e5e5e5;
            border-radius: 6px;
            padding: 10px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: #03324a;
            box-shadow: 0 0 0 0.2rem rgba(3, 50, 74, 0.15);
        }

        .btn-save {
            background: #03324a;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: #02243a;
            transform: translateY(-1px);
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }

        .password-field-wrapper {
            position: relative;
        }

        .form-control:disabled, .form-select:disabled {
            background-color: #f8f9fa;
            cursor: not-allowed;
        }

        .btn-edit {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-right: 10px;
        }

        .btn-edit:hover {
            background: #5a6268;
        }

        .btn-cancel {
            background: #dc3545;
            color: white;
            border: none;
            padding: 10px 30px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-right: 10px;
        }

        .btn-cancel:hover {
            background: #c82333;
        }

        .current-value {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                width: 70px;
                min-width: 70px;
            }

            .sidebar .logo img,
            .sidebar .nav-section-title,
            .sidebar .logout span,
            .sidebar .profile-section,
            .sidebar .divider {
                display: none;
            }

            .sidebar .nav-link {
                justify-content: center;
                padding: 18px 0;
                font-size: 1.3rem;
            }

            .main-content {
                margin-left: 70px;
                padding: 24px 15px 0 15px;
            }
        }

        @media (max-width: 767.98px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
                padding: 10px 10px 0 10px;
            }
            .materials-title-card {
                padding: 15px 20px;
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
            <div class="profile-section" id="profileSection" style="cursor: pointer;">
                <div class="profile-pic" id="profilePicBtn" style="transition: all 0.3s ease;">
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
                <a class="nav-link" href="../Accounts.php"><i class="bi bi-people-fill"></i> Accounts</a>
                <a class="nav-link" href="../Admin_Materials.php"><i class="bi bi-book"></i> Materials</a>
                <a class="nav-link" href="../Admin_Exams.php"><i class="bi bi-file-earmark-text"></i> Exams</a>
                <a class="nav-link" href="../Admin_QuestionBank.php"><i class="bi bi-question-circle"></i> Question Bank</a>
                <a class="nav-link" href="../StudentList.php"><i class="bi bi-person-lines-fill"></i> Student List</a>
                <a class="nav-link" href="../Admin_Announcement.php"><i class="bi bi-megaphone"></i> Announcement</a>
                <div class="w-100">
                    <div class="dropdown">
                        <a class="nav-link active d-flex align-items-center dropdown-toggle" href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-gear"></i>
                            <span class="ms-2">Settings</span>
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="settingsDropdown" style="min-width:200px; background: #fff; border:none;">
                            <li><a class="dropdown-item" href="../Admin_FAQ.php"><i class="bi bi-question-circle me-2"></i>FAQ</a></li>
                            <li><a class="dropdown-item" href="../backup/backup.php"><i class="bi bi-hdd me-2"></i>Backup</a></li>
                            <li><a class="dropdown-item active" href="advance_settings.php"><i class="bi bi-sliders me-2"></i>Advance Settings</a></li>
                            <li><a class="dropdown-item" href="../terms_and_agreements.php"><i class="bi bi-file-earmark-text me-2"></i>Terms and Agreements</a></li>
                            <li><a class="dropdown-item" href="../policy.php"><i class="bi bi-file-earmark-ruled me-2"></i>Privacy Policy</a></li>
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
            <div class="materials-title-card">
                <div class="materials-title">Advance Settings</div>
            </div>
        </div>

        <!-- Contact Us Settings -->
        <div class="settings-card">
            <h5><i class="bi bi-envelope me-2"></i>Contact Us Configuration</h5>
            <form id="contactForm">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="contactNumber" class="form-label">Contact Number</label>
                        <input type="text" class="form-control" id="contactNumber" placeholder="Enter contact number" disabled>
                        
                    </div>
                    <div class="col-md-6">
                        <label for="contactGmail" class="form-label">Gmail Address</label>
                        <input type="email" class="form-control" id="contactGmail" placeholder="Enter Gmail address" disabled>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="contactGpass" class="form-label">Gmail App Password</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control" id="contactGpass" placeholder="Enter Gmail app password" disabled>
                            <i class="bi bi-eye password-toggle" onclick="togglePassword('contactGpass')"></i>
                        </div>
                        
                    </div>
                    <div class="col-md-6">
                        <label for="contactTime" class="form-label">Support Hours</label>
                        <input type="text" class="form-control" id="contactTime" placeholder="e.g., Mon-Fri 9AM-5PM" disabled>
                        
                    </div>
                </div>
                <div class="text-end">
                    <button type="button" class="btn-edit" onclick="enableEdit('contact')"><i class="bi bi-pencil me-2"></i>Edit</button>
                    <button type="button" class="btn-cancel" onclick="cancelEdit('contact')" style="display:none;"><i class="bi bi-x-circle me-2"></i>Cancel</button>
                    <button type="submit" class="btn-save" style="display:none;"><i class="bi bi-check-circle me-2"></i>Save</button>
                </div>
            </form>
        </div>

        <!-- ChatGPT API Settings -->
        <div class="settings-card">
            <h5><i class="bi bi-chat-dots me-2"></i>ChatGPT API Configuration</h5>
            <form id="chatgptForm">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="chatgptKey" class="form-label">OpenAI API Key</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control" id="chatgptKey" placeholder="Enter OpenAI API key" disabled>
                            <i class="bi bi-eye password-toggle" onclick="togglePassword('chatgptKey')"></i>
                        </div>
                        
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="chatgptStatus" class="form-label">API Status</label>
                        <select class="form-select" id="chatgptStatus" disabled>
                            <option value="enabled">Enabled</option>
                            <option value="disabled">Disabled</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="chatgptModel" class="form-label">Model</label>
                        <input type="text" class="form-control" id="chatgptModel" placeholder="Enter GPT model (e.g., gpt-4, gpt-4-turbo)" disabled>
                    </div>
                </div>
                <div class="text-end">
                    <button type="button" class="btn-edit" onclick="enableEdit('chatgpt')"><i class="bi bi-pencil me-2"></i>Edit</button>
                    <button type="button" class="btn-cancel" onclick="cancelEdit('chatgpt')" style="display:none;"><i class="bi bi-x-circle me-2"></i>Cancel</button>
                    <button type="submit" class="btn-save" style="display:none;"><i class="bi bi-check-circle me-2"></i>Save</button>
                </div>
            </form>
        </div>

        <!-- Azure ICR Settings -->
        <div class="settings-card">
            <h5><i class="bi bi-cloud me-2"></i>Azure ICR Configuration</h5>
            <form id="azureForm">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="azureKey" class="form-label">Azure Subscription Key</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control" id="azureKey" placeholder="Enter Azure subscription key" disabled>
                            <i class="bi bi-eye password-toggle" onclick="togglePassword('azureKey')"></i>
                        </div>
                        
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="azureEndpoint" class="form-label">Azure Endpoint</label>
                        <input type="text" class="form-control" id="azureEndpoint" placeholder="Enter Azure endpoint URL" disabled>
                        
                    </div>
                    <div class="col-md-6">
                        <label for="azureModelId" class="form-label">Azure Model ID</label>
                        <input type="text" class="form-control" id="azureModelId" placeholder="Enter Azure model ID" disabled>
                        
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="azureStatus" class="form-label">ICR Status</label>
                        <select class="form-select" id="azureStatus" disabled>
                            <option value="enabled">Enabled</option>
                            <option value="disabled">Disabled</option>
                        </select>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="button" class="btn-edit" onclick="enableEdit('azure')"><i class="bi bi-pencil me-2"></i>Edit</button>
                    <button type="button" class="btn-cancel" onclick="cancelEdit('azure')" style="display:none;"><i class="bi bi-x-circle me-2"></i>Cancel</button>
                    <button type="submit" class="btn-save" style="display:none;"><i class="bi bi-check-circle me-2"></i>Save</button>
                </div>
            </form>
        </div>

        <div style="height:40px;"></div>
    </div>

    <!-- Admin Password Modal -->
    <div class="modal fade" id="adminPasswordModal" tabindex="-1" aria-labelledby="adminPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: #03324a; color: white;">
                    <h5 class="modal-title" id="adminPasswordModalLabel"><i class="bi bi-shield-lock me-2"></i>Admin Verification Required</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Please enter your admin password to continue:</p>
                    <div class="mb-3">
                        <label for="adminPassword" class="form-label">Admin Password</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control" id="adminPassword" placeholder="Enter your password">
                            <i class="bi bi-eye password-toggle" onclick="togglePassword('adminPassword')"></i>
                        </div>
                        <div id="passwordError" class="text-danger mt-2" style="display:none;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="verifyAdminPassword()" style="background: #03324a; border: none;">Verify</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/theme.js"></script>
    <script>
        let currentEditForm = null;
        let adminPasswordVerified = false;
        let originalValues = {};

        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling;
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        function enableEdit(formType) {
            currentEditForm = formType;
            adminPasswordVerified = false;
            
            // Show password modal
            const modal = new bootstrap.Modal(document.getElementById('adminPasswordModal'));
            modal.show();
        }

        async function verifyAdminPassword() {
            const password = document.getElementById('adminPassword').value;
            const errorDiv = document.getElementById('passwordError');
            
            if (!password) {
                errorDiv.textContent = 'Please enter your password';
                errorDiv.style.display = 'block';
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('password', password);
                
                const response = await fetch('verify_admin.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    adminPasswordVerified = true;
                    errorDiv.style.display = 'none';
                    document.getElementById('adminPassword').value = '';
                    
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('adminPasswordModal'));
                    modal.hide();
                    
                    // Enable form fields
                    activateEditMode(currentEditForm);
                } else {
                    errorDiv.textContent = data.message || 'Invalid password';
                    errorDiv.style.display = 'block';
                }
            } catch (error) {
                console.error('Error:', error);
                errorDiv.textContent = 'Error verifying password';
                errorDiv.style.display = 'block';
            }
        }

        function activateEditMode(formType) {
            const form = document.getElementById(formType + 'Form');
            const inputs = form.querySelectorAll('input, select');
            
            // Store original values for cancel
            originalValues[formType] = {};
            inputs.forEach(input => {
                originalValues[formType][input.id] = input.value;
                input.disabled = false;
            });
            
            // Toggle buttons
            const editBtn = form.querySelector('.btn-edit');
            const cancelBtn = form.querySelector('.btn-cancel');
            const saveBtn = form.querySelector('.btn-save');
            
            editBtn.style.display = 'none';
            cancelBtn.style.display = 'inline-block';
            saveBtn.style.display = 'inline-block';
        }

        function cancelEdit(formType) {
            const form = document.getElementById(formType + 'Form');
            const inputs = form.querySelectorAll('input, select');
            
            // Restore original values
            if (originalValues[formType]) {
                inputs.forEach(input => {
                    if (originalValues[formType][input.id] !== undefined) {
                        input.value = originalValues[formType][input.id];
                    }
                    input.disabled = true;
                });
            }
            
            // Toggle buttons
            const editBtn = form.querySelector('.btn-edit');
            const cancelBtn = form.querySelector('.btn-cancel');
            const saveBtn = form.querySelector('.btn-save');
            
            editBtn.style.display = 'inline-block';
            cancelBtn.style.display = 'none';
            saveBtn.style.display = 'none';
            
            adminPasswordVerified = false;
        }

        function displayCurrentValues(data) {
            // Contact settings
            if (data.contact) {
                var el;
                el = document.getElementById('contactNumber');
                if (el) el.value = data.contact.number || '';
                el = document.getElementById('contactGmail');
                if (el) el.value = data.contact.gmail || '';
                el = document.getElementById('contactGpass');
                if (el) el.value = data.contact.gpass || '';
                el = document.getElementById('contactTime');
                if (el) el.value = data.contact.time || '';
            }
            // ChatGPT settings
            if (data.chatgpt) {
                var el;
                el = document.getElementById('chatgptKey');
                if (el) el.value = data.chatgpt.key || '';
                el = document.getElementById('chatgptStatus');
                if (el) el.value = data.chatgpt.status || 'disabled';
                el = document.getElementById('chatgptModel');
                if (el) el.value = data.chatgpt.model || 'gpt-3.5-turbo';
            }
            // Azure settings
            if (data.azure) {
                var el;
                el = document.getElementById('azureKey');
                if (el) el.value = data.azure.key || '';
                el = document.getElementById('azureEndpoint');
                if (el) el.value = data.azure.endpoint || '';
                el = document.getElementById('azureModelId');
                if (el) el.value = data.azure.model_id || '';
                el = document.getElementById('azureStatus');
                if (el) el.value = data.azure.status || 'disabled';
            }
        }

        // Save contact settings
        document.getElementById('contactForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            if (!adminPasswordVerified) {
                Swal.fire({icon: 'error', title: 'Error', text: 'Admin verification required'});
                return;
            }
            const formData = new FormData();
            formData.append('type', 'contact');
            formData.append('number', document.getElementById('contactNumber').value);
            formData.append('gmail', document.getElementById('contactGmail').value);
            formData.append('gpass', document.getElementById('contactGpass').value);
            formData.append('time', document.getElementById('contactTime').value);
            try {
                const response = await fetch('save_settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                if (data.success) {
                    Swal.fire({icon: 'success', title: 'Updated successfully', showConfirmButton: false, timer: 1500});
                    cancelEdit('contact');
                    loadSettings();
                } else {
                    Swal.fire({icon: 'error', title: 'Error', text: data.message || 'Error saving settings'});
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({icon: 'error', title: 'Error', text: 'Error saving settings'});
            }
        });

        // Save ChatGPT settings
        document.getElementById('chatgptForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            if (!adminPasswordVerified) {
                Swal.fire({icon: 'error', title: 'Error', text: 'Admin verification required'});
                return;
            }

            const formData = new FormData();
            formData.append('type', 'chatgpt');
            formData.append('key', document.getElementById('chatgptKey').value);
            formData.append('status', document.getElementById('chatgptStatus').value);
            formData.append('model', document.getElementById('chatgptModel').value);

            try {
                const response = await fetch('save_settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();

                if (data.success) {
                    Swal.fire({icon: 'success', title: 'Updated successfully', showConfirmButton: false, timer: 1500});
                    cancelEdit('chatgpt');
                    loadSettings();
                } else {
                    Swal.fire({icon: 'error', title: 'Error', text: data.message || 'Error saving settings'});
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({icon: 'error', title: 'Error', text: 'Error saving settings'});
            }
        });

        // Save Azure settings
        document.getElementById('azureForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            if (!adminPasswordVerified) {
                Swal.fire({icon: 'error', title: 'Error', text: 'Admin verification required'});
                return;
            }
            
            const formData = new FormData();
            formData.append('type', 'azure');
            formData.append('key', document.getElementById('azureKey').value);
            formData.append('endpoint', document.getElementById('azureEndpoint').value);
            formData.append('model_id', document.getElementById('azureModelId').value);
            formData.append('status', document.getElementById('azureStatus').value);
            
            try {
                const response = await fetch('save_settings.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    Swal.fire({icon: 'success', title: 'Updated successfully', showConfirmButton: false, timer: 1500});
                    cancelEdit('azure');
                    loadSettings();
                } else {
                    Swal.fire({icon: 'error', title: 'Error', text: data.message || 'Error saving settings'});
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({icon: 'error', title: 'Error', text: 'Error saving settings'});
            }
        });

        // Load settings on page load
        document.addEventListener('DOMContentLoaded', loadSettings);

        // Allow Enter key to verify password
        document.getElementById('adminPassword').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                verifyAdminPassword();
            }
        });

        // Define loadSettings to fetch and display settings
        async function loadSettings() {
            try {
                const response = await fetch('get_settings.php');
                const data = await response.json();
                displayCurrentValues(data);
            } catch (error) {
                console.error('Error loading settings:', error);
            }
        }
    </script>
    <?php include '../includes/admin_profile_modal.php'; ?>
</body>
</html>
