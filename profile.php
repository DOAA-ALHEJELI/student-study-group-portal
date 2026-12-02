<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$me = $_SESSION['username'];

function e($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$user = null;
$memberships = [];
$myGroups = [];

try {
    // 1) User info
    $stmt = mysqli_prepare($conn, "SELECT username, first_name, last_name, user_role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $me);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    // user not found -> log out safely
    if (!$user) {
        header("Location: includes/logout.php");
        exit;
    }

    // 2) Memberships column
    $stmt = mysqli_prepare($conn,
        "SELECT m.status, m.requested_at, g.group_id, g.group_name, s.subject_name
         FROM memberships m
         JOIN study_groups g ON g.group_id = m.group_id
         JOIN subjects s ON s.subject_code = g.subject_code
         WHERE m.username = ?
         ORDER BY m.requested_at DESC"
    );
    mysqli_stmt_bind_param($stmt, "s", $me);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $memberships[] = $row;
    }
    mysqli_stmt_close($stmt);

    // 3) My Groups column (groups I created)
    $stmt = mysqli_prepare($conn,
        "SELECT g.group_id, g.group_name, s.subject_name
         FROM study_groups g
         JOIN subjects s ON s.subject_code = g.subject_code
         WHERE g.creator_username = ?
         ORDER BY g.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, "s", $me);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $myGroups[] = $row;
    }
    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    die("Database error: " . e($e->getMessage()));
}

include 'includes/header.php';
include 'includes/navigation.php';
?>

<div class="container">

    <div class="box">
        <h3>My Profile</h3>
        <dl class="dl-horizontal">
            <dt>First name</dt> <dd><?php echo e($user['first_name']); ?></dd>
            <dt>Last name</dt>  <dd><?php echo e($user['last_name']); ?></dd>
            <dt>Username</dt>   <dd><?php echo e($user['username']); ?></dd>
            <dt>Role</dt>       <dd><?php echo e(ucfirst($user['user_role'])); ?></dd>
        </dl>
    </div>

    <div class="row">

        <!-- Memberships -->
        <div class="col-md-6">
            <div class="box">
                <h4>My Memberships</h4>
                <?php if (empty($memberships)): ?>
                    <p class="text-muted">You haven't requested to join any group yet.</p>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($memberships as $m): ?>
                            <li class="list-group-item">
                                <span class="badge badge-<?php echo e($m['status']); ?>"><?php echo e(ucfirst($m['status'])); ?></span>
                                <a href="group.php?id=<?php echo (int)$m['group_id']; ?>">
                                    <?php echo e($m['group_name']); ?>
                                </a>
                                <br><small class="text-muted"><?php echo e($m['subject_name']); ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- My Groups -->
        <div class="col-md-6">
            <div class="box">
                <h4>My Groups</h4>
                <?php if (empty($myGroups)): ?>
                    <p class="text-muted">You haven't created any group yet.</p>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($myGroups as $g): ?>
                            <li class="list-group-item">
                                <a href="manage_group.php?id=<?php echo (int)$g['group_id']; ?>">
                                    <?php echo e($g['group_name']); ?>
                                </a>
                                <br><small class="text-muted"><?php echo e($g['subject_name']); ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <a href="create_group.php" class="btn btn-default btn-sm">+ Create a group</a>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>