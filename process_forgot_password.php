<?php
// Start session at the very beginning
session_start();

// Suppress all errors from being displayed
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header immediately
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    // Include database connection
    require_once 'db_connect.php';
    
    // Check if connection is available
    if (!isset($conn) || $conn->connect_error) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . ($conn->connect_error ?? 'Connection not established')]);
        exit;
    }
    
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
        exit;
    }
    
    $action = $data['action'] ?? '';
    
    switch ($action) {
        case 'send_code':
            handleSendCode($conn, $data);
            break;
            
        case 'verify_code':
            handleVerifyCode($conn, $data);
            break;
            
        case 'reset_password':
            handleResetPassword($conn, $data);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
exit;

function handleSendCode($conn, $data) {
    $email = trim($data['email'] ?? '');
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email address is required']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Check if account exists
    $stmt = $conn->prepare("SELECT accountid FROM account WHERE email = ?");
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error occurred']);
        exit;
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Email address not found']);
        exit;
    }
    
    $stmt->close();
    
    // Generate 6-digit code
    $resetCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    
    // Store in session (expires in 30 minutes)
    $_SESSION['reset_code'] = $resetCode;
    $_SESSION['reset_email'] = $email;
    $_SESSION['reset_expires'] = time() + (30 * 60);
    
    // Send email
    $emailResult = sendResetEmail($email, $resetCode);
    if ($emailResult['success']) {
        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent to your email'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to send email: ' . ($emailResult['error'] ?? 'Unknown error')
        ]);
    }
    exit;
}

function handleVerifyCode($conn, $data) {
    $email = trim($data['email'] ?? '');
    $code = trim($data['code'] ?? '');
    
    if (empty($email) || empty($code)) {
        echo json_encode(['success' => false, 'message' => 'Email and code are required']);
        exit;
    }
    
    // Check if session data exists
    if (!isset($_SESSION['reset_code']) || !isset($_SESSION['reset_email']) || !isset($_SESSION['reset_expires'])) {
        echo json_encode(['success' => false, 'message' => 'No verification code found. Please request a new one.']);
        exit;
    }
    
    // Check if code expired
    if (time() > $_SESSION['reset_expires']) {
        unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['reset_expires']);
        echo json_encode(['success' => false, 'message' => 'Code expired. Please request a new one.']);
        exit;
    }
    
    // Verify email matches
    if ($_SESSION['reset_email'] !== $email) {
        echo json_encode(['success' => false, 'message' => 'Email mismatch']);
        exit;
    }
    
    // Verify code
    if ($_SESSION['reset_code'] !== $code) {
        echo json_encode(['success' => false, 'message' => 'Invalid code']);
        exit;
    }
    
    // Mark as verified
    $_SESSION['reset_verified'] = true;
    
    echo json_encode(['success' => true, 'message' => 'Code verified']);
    exit;
}

function handleResetPassword($conn, $data) {
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }
    
    // Check if session data exists and is verified
    if (!isset($_SESSION['reset_verified']) || $_SESSION['reset_verified'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Please verify your code first']);
        exit;
    }
    
    // Check if code expired
    if (!isset($_SESSION['reset_expires']) || time() > $_SESSION['reset_expires']) {
        unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['reset_expires'], $_SESSION['reset_verified']);
        echo json_encode(['success' => false, 'message' => 'Code expired']);
        exit;
    }
    
    // Verify email matches
    if (!isset($_SESSION['reset_email']) || $_SESSION['reset_email'] !== $email) {
        echo json_encode(['success' => false, 'message' => 'Email mismatch']);
        exit;
    }
    
    // Update password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("UPDATE account SET hash = ? WHERE email = ?");
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error occurred']);
        exit;
    }
    
    $stmt->bind_param("ss", $hashedPassword, $email);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Clear session data
        unset($_SESSION['reset_code'], $_SESSION['reset_email'], $_SESSION['reset_expires'], $_SESSION['reset_verified']);
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Password reset successfully']);
    } else {
        $stmt->close();
        echo json_encode(['success' => false, 'message' => 'Failed to reset password']);
    }
    exit;
}

function sendResetEmail($email, $code) {
    try {
        // Load configurations
        if (!file_exists('email_config.php') || !file_exists('PHPMailer-master/src/PHPMailer.php')) {
            return ['success' => false, 'error' => 'Email system not configured'];
        }
        
        include_once 'email_config.php';
        include_once 'PHPMailer-master/src/PHPMailer.php';
        include_once 'PHPMailer-master/src/SMTP.php';
        include_once 'PHPMailer-master/src/Exception.php';
        
        // Check if PHPMailer is available
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            return ['success' => false, 'error' => 'PHPMailer not available'];
        }
        
        // Check if config is loaded
        if (!defined('SMTP_HOST') || !defined('SMTP_USERNAME')) {
            return ['success' => false, 'error' => 'Email config not loaded properly'];
        }
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Configure SMTP - matching contact module settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';
        
        // Add timeout settings
        $mail->Timeout = 30;
        
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($email);
        $mail->Subject = 'Password Reset Code - LETPRO Admin';
        $mail->isHTML(true);
        
        $mail->Body = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; background-color: #f4f4f4; padding: 20px; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #002F49 0%, #014066 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .code-box { background: #f8f9fa; border: 2px dashed #002F49; border-radius: 8px; padding: 20px; text-align: center; margin: 20px 0; }
                .code { font-size: 32px; font-weight: bold; color: #002F49; letter-spacing: 8px; font-family: monospace; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔐 Password Reset</h1>
                    <p>LETPRO Admin Portal</p>
                </div>
                <div class='content'>
                    <h2>Hello Admin!</h2>
                    <p>Use the verification code below to reset your password:</p>
                    
                    <div class='code-box'>
                        <p style='margin: 0; color: #666; font-size: 14px;'>VERIFICATION CODE</p>
                        <div class='code'>{$code}</div>
                    </div>
                    
                    <div class='warning'>
                        <strong>⏰ This code will expire in 30 minutes</strong>
                    </div>
                    
                    <p style='color: #666; font-size: 14px;'>If you didn't request this, please ignore this email.</p>
                </div>
                <div class='footer'>
                    <p>© 2025 LETPRO Educational Platform</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->AltBody = "Your password reset code is: {$code}\n\nThis code will expire in 30 minutes.";
        
        $mail->send();
        
        return ['success' => true];
    } catch (Exception $e) {
        // Log detailed error
        error_log("Email send failed: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
?>
