<?php
/**
 * MedConnect - Session Logout
 */
require_once 'config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    // Clear all session values
    $_SESSION = [];
    
    // Destroy session cookie if set
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

// Redirect back to login with success message
session_start();
setToast('You have successfully logged out.', 'success');
header('Location: login.php');
exit;
