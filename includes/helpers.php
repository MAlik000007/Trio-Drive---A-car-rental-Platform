<?php
// includes/helpers.php
// Reusable helper functions, security validations, and session management

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize user input to prevent XSS
 * @param string|array $data
 * @return string|array
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token for forms
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if a user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

/**
 * Restrict access to specific roles
 * @param array $allowed_roles
 */
function restrictTo($allowed_roles) {
    if (!isLoggedIn()) {
        header("Location: ../authentication/login.php");
        exit;
    }
    
    $role = $_SESSION['user_role'] ?? '';
    $user_type = $_SESSION['user_type']; // 'employee' or 'customer'
    
    // If it's a customer, the role will be 'Customer'
    $actual_role = ($user_type === 'customer') ? 'Customer' : $role;
    
    if (!in_array($actual_role, $allowed_roles)) {
        // Redirect unauthorized access to dashboard with error
        setFlash('danger', 'Access Denied: You do not have permission to view that page.');
        header("Location: ../views/dashboard.php");
        exit;
    }
}

/**
 * Set flash message
 * @param string $type (success, danger, warning, info)
 * @param string $message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Display flash message
 * @return string HTML alert string
 */
function displayFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        
        $icon = 'fa-circle-info';
        if ($flash['type'] === 'success') $icon = 'fa-circle-check';
        if ($flash['type'] === 'danger') $icon = 'fa-circle-xmark';
        if ($flash['type'] === 'warning') $icon = 'fa-triangle-exclamation';

        return '
        <div class="alert alert-' . $flash['type'] . '">
            <i class="fa-solid ' . $icon . '"></i>
            <div>' . $flash['message'] . '</div>
        </div>';
    }
    return '';
}

/**
 * Format Currency helper
 * @param float $amount
 * @return string
 */
function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

/**
 * Clean post request variables
 * @return array
 */
function getPostData() {
    $data = [];
    foreach ($_POST as $key => $value) {
        $data[$key] = sanitize($value);
    }
    return $data;
}

/**
 * Log activity for Auditing
 * @param string $action
 * @param string $details
 */
function logActivity($action, $details) {
    // Activity logger can write to database log table or system file
    // Let's implement it inside the database logs folder/file
    $log_dir = __DIR__ . '/../logs';
    if (!is_dir($log_dir)) {
        mkdir($log_dir, 0777, true);
    }
    $log_file = $log_dir . '/audit.log';
    $timestamp = date('Y-m-d H:i:s');
    $user = $_SESSION['user_name'] ?? 'System/Visitor';
    $role = $_SESSION['user_role'] ?? ($_SESSION['user_type'] ?? 'Guest');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    
    $log_entry = "[$timestamp] [IP: $ip] [User: $user ($role)] Action: $action | Details: $details\n";
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}
?>
