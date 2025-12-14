<?php
// Load environment variables from .env file if it exists
if (file_exists(__DIR__ . '/../.env')) {
    $envLines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue; // Skip comments
        }
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        if (!getenv($name)) {
            putenv("$name=$value");
        }
    }
}

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'eQueue');

// Development mode for testing (set to false in production)
define('DEVELOPMENT_MODE', false);

// Email Configuration - Gmail SMTP with PHPMailer (requires Google App Password)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', ''); //dito lalagay gmail pang send ng reset password link
define('SMTP_PASSWORD', ''); //dtio naman google app password generate ka muna 
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_FROM_EMAIL', '');//gmail ulit same lang
define('SMTP_FROM_NAME', 'eQueue System');


// SMS Configuration - iprogtech API
// iProgTech API token (ilagay dito ang API token)
define('', '');

// iProgTech API URL (ilagay dito ang API URL)
define('', '');

// SMS sender name (pangalan na lalabas bilang sender ng SMS)
define('SMS_SENDER_NAME', '');
define('CLINIC_NAME', getenv('CLINIC_NAME') ?: 'Medicare Clinic');

// SMS proximity threshold for automatic notifications (number of spots ahead)
define('SMS_PROXIMITY_THRESHOLD', 3);

// SMS debounce window to prevent duplicate sends (seconds)
define('SMS_DEBOUNCE_WINDOW', 30);

// Department-specific SMS template defaults
define('DEFAULT_PROXIMITY_TEMPLATE', 'Hi {patient_name}! Your turn is coming soon. {patients_ahead} patient(s) ahead of you at {department_name}. Estimated waiting time 15 minutes');
define('DEFAULT_WELCOME_TEMPLATE', 'Hello {patient_name}! Your queue number is {queue_number} for {department_name}. We\'ll send updates about your position.');
define('DEFAULT_NEXT_TURN_TEMPLATE', 'Hi {patient_name}! You\'re NEXT in line for {department_name} (Queue #{queue_number}).');
define('DEFAULT_MISSED_TURN_TEMPLATE', 'Hi {patient_name}, you missed your turn for Queue #{queue_number} at {department_name}. Please check in at the reception desk.');
// Establish database connection (only if not already defined, for testing)
if (!isset($conn) && class_exists('mysqli')) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
}
?>
