<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit;
}
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['toggle_theme'])) {
    $current = $_COOKIE['theme'] ?? 'light';
    $next = ($current === 'dark') ? 'light' : 'dark';
    setcookie("theme", $next, time() + (86400 * 30), "/");
    $_COOKIE['theme'] = $next;
}
$theme = $_COOKIE['theme'] ?? 'light';

require_once "../includes/db.php";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Study Group Portal</title>
    <link rel="stylesheet" href="css/admin.css">
    <?php if ($theme === 'dark'): ?>
        <link rel="stylesheet" href="css/dark.css">
    <?php endif; ?>
    <script src="https://www.gstatic.com/charts/loader.js"></script>
</head>
<body>