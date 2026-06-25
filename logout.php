<?php
/**
 * GiftZone - Logout
 * Proper session destruction
 */
require_once 'config.php';

// Clear all session data
$_SESSION = [];

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Start a new session just to set flash message
session_start();
set_flash('success', 'You have been logged out successfully.');

header("Location: login.php");
exit();
?>
