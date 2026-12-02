<?php
session_start();

// Clear all session data
$_SESSION = [];

// Remove the session cookie
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();

// This file is inside includes/, so go up one level
header("Location: ../index.php");
exit;
