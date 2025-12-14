<?php
require_once '../../config/config.php';
require_once '../models/Staff.php';
require_once '../services/AdminSecurityService.php';
require_once '../services/EmailService.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];

    if ($action == 'forgot_password') {
        $username_or_email = trim($_POST['username_or_email']);

        if (empty($username_or_email)) {
            header("Location: ../../public/forgot_password.php?error=Please enter your username or email address");
            exit();
        }

        $staff = new Staff($conn);
        $user = $staff->find_by_username($username_or_email) ?: $staff->find_by_email($username_or_email);

        if (!$user) {
            // Don't reveal if user exists or not for security
            header("Location: ../../public/forgot_password.php?message=If your account exists, a password reset link has been sent to your email");
            exit();
        }

        // Generate reset token
        $token = $staff->generate_reset_token($user['id']);
        if (!$token) {
            header("Location: ../../public/forgot_password.php?error=Failed to generate reset token. Please try again");
            exit();
        }

        // Send email - construct reset link dynamically
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'];
        
        // Get the current request URI and extract the base path
        $request_uri = $_SERVER['REQUEST_URI'];
        // Remove everything after /app/controllers/ to get base path
        $base_path = preg_replace('/\/app\/controllers\/.*$/', '', $request_uri);
        
        $reset_link = $protocol . "://" . $host . $base_path . "/public/reset_password.php?token=" . $token;

        $emailService = new EmailService();
        if (DEVELOPMENT_MODE) {
            // In development mode, show the reset link directly instead of sending email
            $staff->log_audit_action($user['id'], 'password_reset_requested', 'Password reset link generated (development mode)', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            header("Location: ../../public/forgot_password.php?message=Development mode: Reset link - " . urlencode($reset_link));
            exit();
        } else {
            // In production, send the email
            $success = $emailService->sendPasswordResetEmail($user['email'], $user['name'], $reset_link);
            if ($success) {
                $staff->log_audit_action($user['id'], 'password_reset_requested', 'Password reset email sent', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
                header("Location: ../../public/forgot_password.php?message=If your account exists, a password reset link has been sent to your email");
            } else {
                error_log("Password reset email failed for user " . $user['id'] . ": " . $emailService->getLastError());
                header("Location: ../../public/forgot_password.php?error=Failed to send reset email. Please try again");
            }
            exit();
        }
    }

    if ($action == 'reset_password') {
        $token = trim($_POST['token']);
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($token) || empty($new_password) || empty($confirm_password)) {
            header("Location: ../../public/reset_password.php?token=" . urlencode($token) . "&error=All fields are required");
            exit();
        }

        if ($new_password !== $confirm_password) {
            header("Location: ../../public/reset_password.php?token=" . urlencode($token) . "&error=Passwords do not match");
            exit();
        }

        // Validate password strength
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $new_password)) {
            header("Location: ../../public/reset_password.php?token=" . urlencode($token) . "&error=Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character");
            exit();
        }

        $staff = new Staff($conn);
        $user = $staff->validate_reset_token($token); // Get user before token is cleared
        
        if ($user && $staff->update_password_with_token($token, $new_password)) {
            $staff->log_audit_action($user['id'], 'password_reset_success', 'Password reset successfully', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            header("Location: ../../public/login.php?message=Password reset successfully. You can now log in with your new password");
        } else {
            header("Location: ../../public/reset_password.php?token=" . urlencode($token) . "&error=Invalid or expired reset token");
        }
        exit();
    }

    if ($action == 'register') {
        $name = $_POST['name'];
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $role = $_POST['role'] ?? 'queue-manager'; // Default to queue-manager if not provided

        // Prevent public admin registration
        if ($role === 'admin') {
            header("Location: ../../public/register.php?error=Admin accounts cannot be created through public registration");
            exit();
        }

        // For receptionists, department_id is not required and can be null
        $department_id = ($role === 'receptionist') ? null : ($_POST['department_id'] ?? null);

        if ($password !== $confirm_password) {
            header("Location: ../../public/register.php?error=Passwords do not match");
            exit();
        }

        // Validate password strength - stricter for admin (though not applicable here)
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
            header("Location: ../../public/register.php?error=Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character");
            exit();
        }

        // Validate department selection for staff
        if ($role === 'staff' && empty($department_id)) {
            header("Location: ../../public/register.php?error=Department is required for staff members");
            exit();
        }

        $staff = new Staff($conn);
        if ($staff->find_by_username($username)) {
            header("Location: ../../public/register.php?error=Username already exists");
            exit();
        }

        if ($staff->find_by_email($email)) {
            header("Location: ../../public/register.php?error=Email address already exists");
            exit();
        }

        if ($staff->create($name, $username, $email, $password, $department_id, $role)) {
            header("Location: ../../public/register.php?message=Account created successfully! You can now log in.");
        } else {
            header("Location: ../../public/register.php?error=Error: Could not register. Please try again.");
        }
        exit();
    } else if ($action == 'login') {
        session_start();
        $username = $_POST['username'];
        $password = $_POST['password'];
        $twofa_code = $_POST['twofa_code'] ?? null;
        $remember_me = isset($_POST['remember_me']);

        $staff = new Staff($conn);
        $user = $staff->find_by_username($username);

        // Check if account is locked out
        if ($user && $user['lockout_until'] && strtotime($user['lockout_until']) > time()) {
            $remaining_time = ceil((strtotime($user['lockout_until']) - time()) / 60);
            header("Location: ../../public/login.php?error=Account locked. Try again in {$remaining_time} minutes.");
            exit();
        }

        if ($user && password_verify($password, $user['password'])) {
            // Check IP whitelist for admin
            if ($user['role'] === 'admin' && !empty($user['ip_whitelist'])) {
                $client_ip = $_SERVER['REMOTE_ADDR'];
                $allowed_ips = json_decode($user['ip_whitelist'], true) ?? [];
                if (!in_array($client_ip, $allowed_ips)) {
                    $staff->log_audit_action($user['id'], 'login_denied_ip', "IP {$client_ip} not in whitelist", $client_ip, $_SERVER['HTTP_USER_AGENT'] ?? '');
                    header("Location: ../../public/login.php?error=Access denied from this IP address.");
                    exit();
                }
            }

            // Handle 2FA for admin
            if ($user['role'] === 'admin' && !empty($user['twofa_secret'])) {
                if (empty($twofa_code)) {
                    // Show 2FA form
                    $_SESSION['pending_admin_login'] = $user['id'];
                    header("Location: ../../public/login.php?require_2fa=1&username=" . urlencode($username));
                    exit();
                } else {
                    // Verify 2FA code
                    $security_service = new AdminSecurityService();
                    if (!$security_service->verify_totp($user['twofa_secret'], $twofa_code)) {
                        $staff->increment_failed_attempts($user['id']);
                        $staff->log_audit_action($user['id'], 'login_failed_2fa', 'Invalid 2FA code', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
                        header("Location: ../../public/login.php?error=Invalid 2FA code.&require_2fa=1&username=" . urlencode($username));
                        exit();
                    }
                }
            }

            // Reset failed attempts on successful login
            $staff->reset_failed_attempts($user['id']);
            $staff->update_last_login($user['id']);

            // Auto-set department_id based on role: staff use their assigned department, receptionist use null, admin use null
            $department_id = ($user['role'] === 'receptionist' || $user['role'] === 'admin') ? null : $user['department_id'];

            $_SESSION['staff_id'] = $user['id'];
            $_SESSION['staff_name'] = $user['name'];
            $_SESSION['department_id'] = $department_id;
            $_SESSION['role'] = $user['role'];

            // Set session timeout for admin (30 minutes)
            if ($user['role'] === 'admin') {
                $_SESSION['admin_timeout'] = time() + (30 * 60);
            }

            // Handle "Remember Me" functionality
            if ($remember_me) {
                // Set cookie for 30 days (stores only username, not password)
                setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), '/', '', false, true);
            } else {
                // Clear the cookie if "Remember Me" is not checked
                if (isset($_COOKIE['remember_username'])) {
                    setcookie('remember_username', '', time() - 3600, '/', '', false, true);
                }
            }

            $staff->log_audit_action($user['id'], 'login_success', 'Successful login', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            
            // Redirect to welcome page instead of dashboard
            header("Location: ../../public/welcome.php");
        } else {
            // Handle failed login
            if ($user) {
                $staff->increment_failed_attempts($user['id']);
                // Lock account after 5 failed attempts for 15 minutes
                if ($user['failed_attempts'] >= 4) {
                    $staff->lock_account($user['id'], 15);
                    $staff->log_audit_action($user['id'], 'account_locked', 'Account locked due to failed attempts', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
                    header("Location: ../../public/login.php?error=Account locked due to multiple failed attempts. Try again in 15 minutes.");
                } else {
                    $staff->log_audit_action($user['id'], 'login_failed', 'Invalid password', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
                    header("Location: ../../public/login.php?error=Invalid credentials.");
                }
            } else {
                header("Location: ../../public/login.php?error=Invalid credentials.");
            }
            exit();
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_start();
    if (isset($_SESSION['staff_id'])) {
        $staff = new Staff($conn);
        $staff->log_audit_action($_SESSION['staff_id'], 'logout', 'User logged out', $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
    }
    session_unset();
    session_destroy();
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
    header("Location: ../../public/login.php");
    exit();
}

// Admin-only endpoints for user management
if ($_SERVER['REQUEST_METHOD'] == 'GET' && (isset($_GET['admin_action']) || isset($_GET['action']))) {
    session_start();

    // Check if user is admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin privileges required.']);
        exit();
    }

    $staff = new Staff($conn);
    $action = $_GET['admin_action'] ?? $_GET['action'];

    if ($action == 'list_staff' || $action == 'get_all_staff') {
        $staff_list = $staff->get_all_staff();
        echo json_encode($staff_list);
        exit();
    }

    if ($action == 'get_audit_logs') {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 100;
        $offset = isset($_GET['offset']) ? intval($_GET['offset']) : 0;
        $audit_logs = $staff->get_audit_logs($limit, $offset);
        echo json_encode($audit_logs);
        exit();
    }

    if ($action == 'get_audit_logs_count') {
        $count = $staff->get_audit_logs_count();
        echo json_encode(['total' => $count]);
        exit();
    }
}

// Admin-only POST endpoints
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin_action'])) {
    session_start();

    // Check if user is admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin privileges required.']);
        exit();
    }

    $staff = new Staff($conn);
    $action = $_POST['admin_action'];

    if ($action == 'create_staff') {
        $name = $_POST['name'];
        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];
        $department_id = ($role === 'receptionist') ? null : $_POST['department_id'];

        // Validate inputs
        if (empty($name) || empty($username) || empty($email) || empty($password) || empty($role)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit();
        }

        if ($role === 'staff' && empty($department_id)) {
            echo json_encode(['success' => false, 'message' => 'Department is required for staff members.']);
            exit();
        }

        // Check if username exists
        if ($staff->find_by_username($username)) {
            echo json_encode(['success' => false, 'message' => 'Username already exists.']);
            exit();
        }

        // Check if email exists
        if ($staff->find_by_email($email)) {
            echo json_encode(['success' => false, 'message' => 'Email address already exists.']);
            exit();
        }

        // Validate password strength
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character.']);
            exit();
        }

        if ($staff->create_staff($name, $username, $email, $password, $department_id, $role)) {
            $staff->log_audit_action($_SESSION['staff_id'], 'staff_created', "Created new {$role} account: {$username}", $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            echo json_encode(['success' => true, 'message' => 'Staff account created successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create staff account.']);
        }
        exit();
    }

    if ($action == 'update_staff') {
        $staff_id = $_POST['staff_id'];
        $name = $_POST['name'];
        $username = $_POST['username'];
        $role = $_POST['role'];
        $department_id = ($role === 'receptionist') ? null : $_POST['department_id'];

        // Validate inputs
        if (empty($name) || empty($username) || empty($role) || empty($staff_id)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit();
        }

        if ($role === 'queue-manager' && empty($department_id)) {
            echo json_encode(['success' => false, 'message' => 'Department is required for queue-manager members.']);
            exit();
        }

        // Check if username exists for another user
        $existing_user = $staff->find_by_username($username);
        if ($existing_user && $existing_user['id'] != $staff_id) {
            echo json_encode(['success' => false, 'message' => 'Username already exists.']);
            exit();
        }

        if ($staff->update_staff($staff_id, $name, $username, $department_id, $role)) {
            $staff->log_audit_action($_SESSION['staff_id'], 'staff_updated', "Updated {$role} account: {$username}", $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            echo json_encode(['success' => true, 'message' => 'Staff account updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update staff account.']);
        }
        exit();
    }

    if ($action == 'delete_staff') {
        $staff_id = $_POST['staff_id'];

        if (empty($staff_id)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Staff ID is required.']);
            exit();
        }

        if ($staff->delete_staff($staff_id)) {
            $staff->log_audit_action($_SESSION['staff_id'], 'staff_deleted', "Deleted staff account ID: {$staff_id}", $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Staff account deleted successfully.']);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Failed to delete staff account.']);
        }
        exit();
    }
}

// Handle POST delete action for AJAX calls from dashboard
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'delete') {
    session_start();

    // Check if user is admin
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin privileges required.']);
        exit();
    }

    $staff = new Staff($conn);
    $staff_id = intval($_POST['id']);

    if (empty($staff_id)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Staff ID is required.']);
        exit();
    }

    if ($staff->delete_staff($staff_id)) {
        $staff->log_audit_action($_SESSION['staff_id'], 'staff_deleted', "Deleted staff account ID: {$staff_id}", $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] ?? '');
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Staff account deleted successfully.']);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Failed to delete staff account.']);
    }
    exit();
}
?>