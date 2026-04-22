<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'e_diary');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application Configuration
define('APP_NAME', 'E-Diary School Management System');
define('APP_URL', 'http://localhost/e-diary/');
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Email Configuration (for notifications)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_FROM', 'noreply@school.com');

// WhatsApp Configuration (for notifications)
define('WHATSAPP_API_URL', '');
define('WHATSAPP_API_TOKEN', '');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start Session
session_start();

// Database Connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function uploadFile($file, $target_dir) {
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_name = time() . '_' . basename($file["name"]);
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $file_name;
    }
    return false;
}

function sendNotification($user_id, $title, $message, $type = 'info', $action_url = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, action_url) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_id, $title, $message, $type, $action_url]);
}

function logActivity($action, $details = '') {
    global $pdo;
    
    $user_id = getUserId();
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, created_at) VALUES (?, ?, ?, NOW())");
    return $stmt->execute([$user_id, $action, $details]);
}

// Check if user is logged in, redirect to login if not
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

// Check if user has specific role
function requireRole($role) {
    requireLogin();
    if (getUserRole() !== $role) {
        $_SESSION['error'] = 'Access denied. You do not have permission to access this page.';
        redirect('dashboard.php');
    }
}

// Get unread notifications count
function getUnreadNotificationsCount() {
    global $pdo;
    
    if (!isLoggedIn()) return 0;
    
    $user_id = getUserId();
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = FALSE");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['count'];
}

// Get recent notifications
function getRecentNotifications($limit = 5) {
    global $pdo;
    
    if (!isLoggedIn()) return [];
    
    $user_id = getUserId();
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$user_id, $limit]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mark notifications as read
function markNotificationsAsRead() {
    global $pdo;
    
    if (!isLoggedIn()) return false;
    
    $user_id = getUserId();
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ? AND is_read = FALSE");
    return $stmt->execute([$user_id]);
}
?>
