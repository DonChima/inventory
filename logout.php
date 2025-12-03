<?php
// Start the session (required to access session data)
session_start();

// 1. Unset all session variables
$_SESSION = array();

// 2. Destroy the session cookie (if using cookies for session management)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. Destroy the session data on the server
session_destroy();

// 4. Redirect to the login page
header("location: login.php");
exit;
?>