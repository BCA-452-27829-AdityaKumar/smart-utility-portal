<?php
require_once 'config.php';

// Check if user is logged in
if (isLoggedIn()) {
    // Get current user role
    $current_role = getUserRole();
    
    // Log activity before destroying session
    logActivity('logout', 'User logged out: ' . $_SESSION['user_name']);
    
    // Destroy all session data
    session_destroy();
    
    // Clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Redirect to panel selection page
    header("Location: select_panel.php");
    exit();
} else {
    // If not logged in, redirect to login
    header("Location: login.php");
    exit();
}
?>
