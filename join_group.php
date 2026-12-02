<?php
session_start();
require_once "includes/db.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['group_id'])) {
    header("Location: index.php");
    exit;
}

$groupId = (int) $_POST['group_id'];
$me      = $_SESSION['username'];
$back    = (isset($_POST['from']) && $_POST['from'] === 'group')
    ? "group.php?id=" . $groupId
    : "index.php";
$sep     = (strpos($back, '?') !== false) ? "&" : "?";

if ($groupId <= 0) {
    header("Location: index.php");
    exit;
}

try {
    $stmt = mysqli_prepare($conn, "
        SELECT g.creator_username, g.max_members,
               (1 + (SELECT COUNT(*) FROM memberships m WHERE m.group_id = g.group_id AND m.status = 'approved')) AS current_members
        FROM study_groups g
        WHERE g.group_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $groupId);
    mysqli_stmt_execute($stmt);
    $group = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$group) {
        header("Location: index.php");
        exit;
    }

    if ($group['creator_username'] === $me) {
        header("Location: manage_group.php?id=" . $groupId);
        exit;
    }

    if ((int) $group['current_members'] >= (int) $group['max_members']) {
        header("Location: {$back}{$sep}err=full");
        exit;
    }

    $ins = mysqli_prepare($conn, "INSERT INTO memberships (group_id, username, status) VALUES (?, ?, 'pending')");
    mysqli_stmt_bind_param($ins, "is", $groupId, $me);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    header("Location: {$back}{$sep}msg=requested");
    exit;

} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        header("Location: {$back}{$sep}err=already");
        exit;
    }
    die("Database error: " . htmlspecialchars($e->getMessage()));
}
?>