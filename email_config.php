<?php
/**
 * Email Configuration for OTP Sending
 */

// Email configuration
define('EMAIL_METHOD', 'smtp');

// SMTP Settings - Gmail Configuration (from DB)
// Note: db_connect.php should already be included by the calling script
if (!isset($conn) || !$conn) {
    // If not available, try to include it
    if (file_exists(__DIR__ . '/db_connect.php')) {
        require_once __DIR__ . '/db_connect.php';
    } else {
        die('Database connection not available for email config.');
    }
}

function get_setting($key) {
	global $conn;
	$stmt = $conn->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
	$stmt->bind_param('s', $key);
	$stmt->execute();
	$stmt->bind_result($value);
	$stmt->fetch();
	$stmt->close();
	if ($value === null || $value === false) {
		die('Required setting ' . $key . ' not found in system_settings table.');
	}
	return $value;
}

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls');

// Fetch from DB
define('GMAIL_USERNAME', get_setting('contact_email'));
define('GMAIL_APP_PASSWORD', get_setting('contact_gpass'));
define('SMTP_USERNAME', get_setting('contact_email'));
define('SMTP_PASSWORD', get_setting('contact_gpass'));
define('SMTP_FROM_EMAIL', get_setting('contact_email'));
define('SMTP_FROM_NAME', 'LetPro BSU');

// Testing mode - OTP will be written to file
define('OTP_LOG_FILE', __DIR__ . '/otp_log.txt');

