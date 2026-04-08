<?php
    session_start();

    $error = "";

    if (isset($_SESSION['login_error'])) {
        $error = $_SESSION['login_error'];
        unset($_SESSION['login_error']); 
    }

    $email = isset($_SESSION['temp_email']) ? $_SESSION['temp_email'] : "";
    unset($_SESSION['temp_email']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>LET PRO Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        
        body, html {
            height: 100%;
            margin: 0;
            background: #f7f8f7;
        }
        .split-left {
            background: #002F49;
            display: flex;
            align-items: stretch;
            justify-content: center;
            min-height: 100vh;
            position: relative;
            overflow: hidden;
            padding: 0;
        }
        .split-left img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 0;
            box-shadow: none;
            transform-origin: center center;
        }
        .split-right {
            background: #f7f8f7;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .login-card {
            background: #fcfcfa;
            border-radius: 16px;
            border: 1.5px solid #f3f3f0;
            box-shadow: 0 4px 24px rgba(0,0,0,0.07);
            padding: 2.5rem 2rem 1.2rem 2rem;
            width: 100%;
            max-width: 400px;
        }
    
        .login-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 0.5rem;
            margin-top: -1.2rem;
        }
        .login-logo img {
            width: 190px;
            margin-bottom: -0.3rem;
            margin-top: 0.9rem;
        }
        .logo-input-gap {
            margin-top: 30px !important;
        }
        .form-control {
            border-radius: 8px;
            background: #e5e5e5;
            border: none;
            font-size: 1rem;
            font-weight: 500;
            color: #222;
            padding: 0.55rem 0.75rem;
            margin-bottom: 0.7rem;
        }
        .form-control::placeholder {
            color: #888;
            text-transform: uppercase;
            font-size: 0.97rem;
            letter-spacing: 0.03em;
        }
        .btn-primary {
            background: #002F49;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 1.07rem;
            padding: 0.7rem 0;
        }
        .btn-primary:hover, .btn-primary:focus {
            background: #014066;
        }
        .signup-link {
            font-size: 0.97rem;
            color: #222;
            margin-top: 0.7rem;
        }
        .signup-link a {
            color: #002F49;
            text-decoration: underline;
            font-weight: 500;
        }
         .portal-links {
            font-size: 0.9rem;
            margin-top: 1.5rem;
            display: flex;
            justify-content: space-between; 
            align-items: center;
            padding: 0 1.5rem; 
            gap: 40px;
        }

        .portal-links a {
            color: #002F49;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;  
            padding-bottom: 3px;  
            position: relative;
        }

        .portal-links a::after {
            content: '';
            position: absolute;
            width: 100%;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: #002F49;
            transform: scaleX(0);
            transition: transform 0.2s ease-out;
        }

        .portal-links a:hover::after {
            transform: scaleX(1);
        }
        .admin-link a.active {
            font-weight: 600;
        }
        .admin-link a.active::after {
            transform: scaleX(1);
        }
        @media (max-width: 991.98px) {
            .split-left, .split-right {
                min-height: 60vh;
            }
        }
        @media (max-width: 767.98px) {
            .split-left {
                display: none;
            }
            .split-right {
                min-height: 100vh;
            }
        }
        /* Remove input shadow on focus */
        .form-control:focus {
            box-shadow: none;
            background: #e5e5e5;
            border: none;
            color: #222;
        }
        /* Remove button outline on focus */
        .btn:focus {
            box-shadow: none;
        }
        /* Card padding for mobile */
        @media (max-width: 500px) {
            .login-card {
                padding: 1.5rem 0.7rem 1rem 0.7rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid g-0">
        <div class="row g-0">
            <div class="col-lg-6 split-left d-none d-lg-flex">
                <img src="../assets/images/pencil.png" alt="Pencil Illustration" />
            </div>
            <div class="col-lg-6 split-right">
                <div class="login-card mx-auto">
                    <div class="login-logo">
                        <img src="../assets/images/letpro.png" alt="LET PRO Logo" />
                    </div>
                    
                    <?php if (!empty($error)): ?>
                    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Login Error',
                                text: <?php echo json_encode($error); ?>,
                                confirmButtonColor: '#002F49'   
                            });
                        });
                    </script>
                    <?php endif; ?>
                    
                    <form action="Admin/process_login.php" method="post">
                        <div class="mb-3 logo-input-gap">
                            <input type="email" class="form-control" name="email" placeholder="EMAIL" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="mb-3">
                            <input type="password" class="form-control" name="password" placeholder="PASSWORD" required>
                        </div>
                        <div class="text-end mb-2">
                            <a href="#" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal" style="font-size: 0.85rem; color: #002F49; text-decoration: none; font-weight: 500;">Forgot Password?</a>
                        </div>
                        <div class="d-grid mb-2">
                            <button type="submit" class="btn btn-primary py-2">SIGN IN</button>
                        </div>
                    </form>
                    
                    <!-- Forgot Password Modal -->
                    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordLabel" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
                                <div class="modal-header border-0 py-3 px-4" style="background: #002F49;">
                                    <h5 class="modal-title fw-bold" id="forgotPasswordLabel" style="color: white; font-size: 1.1rem;">Reset Your Password</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4">
                                    <!-- Step 1: Email Entry -->
                                    <div id="step1" class="forgot-password-step">
                                        <p class="text-muted mb-3" style="font-size: 0.95rem;">Enter your email address to receive a verification code.</p>
                                        <div class="mb-3">
                                            <label for="resetEmail" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="resetEmail" placeholder="your@email.com" autocomplete="off" required>
                                        </div>
                                        <button type="button" class="btn btn-primary w-100" id="sendCodeBtn">Send Verification Code</button>
                                    </div>

                                    <!-- Step 2: Code Verification -->
                                    <div id="step2" class="forgot-password-step" style="display: none;">
                                        <p class="text-muted mb-3" style="font-size: 0.95rem;">Enter the 6-digit code sent to your email.</p>
                                        <div class="mb-3">
                                            <label for="verificationCode" class="form-label">Verification Code</label>
                                            <input type="text" class="form-control text-center" id="verificationCode" placeholder="000000" maxlength="6" inputmode="numeric" required>
                                        </div>
                                        <p class="text-center text-muted" style="font-size: 0.85rem;">
                                            Code expires in <span id="countdown">30:00</span>
                                        </p>
                                        <button type="button" class="btn btn-primary w-100" id="verifyCodeBtn">Verify Code</button>
                                        <button type="button" class="btn btn-link w-100 mt-2" id="backToEmailBtn">Back to Email</button>
                                    </div>

                                    <!-- Step 3: Password Reset -->
                                    <div id="step3" class="forgot-password-step" style="display: none;">
                                        <p class="text-muted mb-3" style="font-size: 0.95rem;">Enter your new password.</p>
                                        <div class="mb-3">
                                            <label for="newPassword" class="form-label">New Password</label>
                                            <input type="password" class="form-control" id="newPassword" placeholder="••••••••" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="confirmPassword" class="form-label">Confirm Password</label>
                                            <input type="password" class="form-control" id="confirmPassword" placeholder="••••••••" required>
                                        </div>
                                        <button type="button" class="btn btn-primary w-100" id="resetPasswordBtn">Reset Password</button>
                                        <button type="button" class="btn btn-link w-100 mt-2" id="backToCodeBtn">Back to Code Verification</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Forgot Password Modal Functionality
        const forgotPasswordModal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));
        let verificationCodeTimeout;
        let currentEmail;

        // Send Code Button
        document.getElementById('sendCodeBtn').addEventListener('click', function() {
            const email = document.getElementById('resetEmail').value;
            
            if (!email) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Email',
                    text: 'Please enter a valid email address.',
                    confirmButtonColor: '#002F49'
                });
                return;
            }

            currentEmail = email;

            // Call backend to send verification code
            fetch('process_forgot_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'send_code',
                    email: email
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Move to step 2
                    document.getElementById('step1').style.display = 'none';
                    document.getElementById('step2').style.display = 'block';
                    startCountdown();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Code Sent',
                        text: 'Verification code has been sent to your email.',
                        confirmButtonColor: '#002F49'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to send verification code.',
                        confirmButtonColor: '#002F49'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    confirmButtonColor: '#002F49'
                });
            });
        });

        // Verify Code Button
        document.getElementById('verifyCodeBtn').addEventListener('click', function() {
            const code = document.getElementById('verificationCode').value;

            if (!code || code.length !== 6) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Code',
                    text: 'Please enter a valid 6-digit code.',
                    confirmButtonColor: '#002F49'
                });
                return;
            }

            // Call backend to verify code
            fetch('process_forgot_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'verify_code',
                    email: currentEmail,
                    code: code
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Move to step 3
                    document.getElementById('step2').style.display = 'none';
                    document.getElementById('step3').style.display = 'block';
                    clearTimeout(verificationCodeTimeout);
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Code Verified',
                        text: 'Please enter your new password.',
                        confirmButtonColor: '#002F49'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Code',
                        text: data.message || 'The verification code is incorrect or expired.',
                        confirmButtonColor: '#002F49'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    confirmButtonColor: '#002F49'
                });
            });
        });

        // Reset Password Button
        document.getElementById('resetPasswordBtn').addEventListener('click', function() {
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            if (!newPassword || !confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Fields',
                    text: 'Please enter both password fields.',
                    confirmButtonColor: '#002F49'
                });
                return;
            }

            if (newPassword !== confirmPassword) {
                Swal.fire({
                    icon: 'error',
                    title: 'Passwords Mismatch',
                    text: 'The passwords do not match.',
                    confirmButtonColor: '#002F49'
                });
                return;
            }

            if (newPassword.length < 6) {
                Swal.fire({
                    icon: 'error',
                    title: 'Weak Password',
                    text: 'Password must be at least 6 characters long.',
                    confirmButtonColor: '#002F49'
                });
                return;
            }

            // Call backend to reset password
            fetch('process_forgot_password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'reset_password',
                    email: currentEmail,
                    password: newPassword
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Password Reset',
                        text: 'Your password has been successfully reset. Please log in with your new password.',
                        confirmButtonColor: '#002F49'
                    }).then(() => {
                        // Reset modal and close
                        resetForgotPasswordModal();
                        forgotPasswordModal.hide();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to reset password.',
                        confirmButtonColor: '#002F49'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    confirmButtonColor: '#002F49'
                });
            });
        });

        // Back Buttons
        document.getElementById('backToEmailBtn').addEventListener('click', function() {
            clearTimeout(verificationCodeTimeout);
            document.getElementById('step2').style.display = 'none';
            document.getElementById('step1').style.display = 'block';
            document.getElementById('verificationCode').value = '';
        });

        document.getElementById('backToCodeBtn').addEventListener('click', function() {
            document.getElementById('step3').style.display = 'none';
            document.getElementById('step2').style.display = 'block';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
        });

        // Countdown Timer
        function startCountdown() {
            let timeLeft = 1800; // 30 minutes in seconds
            
            function updateCountdown() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                document.getElementById('countdown').textContent = 
                    `${minutes}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 0) {
                    clearTimeout(verificationCodeTimeout);
                    document.getElementById('step2').style.display = 'none';
                    document.getElementById('step1').style.display = 'block';
                    document.getElementById('verificationCode').value = '';
                    
                    Swal.fire({
                        icon: 'error',
                        title: 'Code Expired',
                        text: 'The verification code has expired. Please request a new one.',
                        confirmButtonColor: '#002F49'
                    });
                    return;
                }
                
                timeLeft--;
                verificationCodeTimeout = setTimeout(updateCountdown, 1000);
            }
            
            updateCountdown();
        }

        // Reset Modal Function
        function resetForgotPasswordModal() {
            document.getElementById('step1').style.display = 'block';
            document.getElementById('step2').style.display = 'none';
            document.getElementById('step3').style.display = 'none';
            
            document.getElementById('resetEmail').value = '';
            document.getElementById('verificationCode').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            document.getElementById('countdown').textContent = '30:00';
            
            clearTimeout(verificationCodeTimeout);
        }

        // Reset modal when closed
        document.getElementById('forgotPasswordModal').addEventListener('hidden.bs.modal', function() {
            resetForgotPasswordModal();
        });
    </script>
</body>
</html>