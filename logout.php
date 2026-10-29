<?php
/**
 * Orshe Primary School Examination Results Management System
 * Secure Administrator Logout
 */

require_once __DIR__ . '/config.php';

// Unset all session variables
$_SESSION = [];

// Delete session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to login page with notice
session_start();
setFlash('success', 'You have been safely logged out of the examination system.');
header('Location: login.php');
exit;
