<?php
include "includes/db.php";
include "includes/header.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$group_id = (int)($_GET['id'] ?? 0);
$current_user = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "
    SELECT g.*, s.subject_name
    FROM study_groups g
    LEFT JOIN subjects s ON g.subject_code = s.subject_code
    WHERE g.group_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $group_id);
mysqli_stmt_execute($stmt);
$group = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$group || $group['creator_username'] !== $current_user) {
    include "includes/navigation.php";
    echo "<div class='container'><div class='alert alert-danger'>Access denied: You are not the creator of this group or the group does not exist.</div></div>";
    include "includes/footer.php";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_group'])) {
    $del = mysqli_prepare($conn, "DELETE FROM study_groups WHERE group_id = ? AND creator_username = ?");
    mysqli_stmt_bind_param($del, "is", $group_id, $current_user);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);

    header("Location: index.php?msg=group_deleted");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_announcement_id'])) {
    $ann_id = (int)$_POST['delete_announcement_id'];
    $del_ann = mysqli_prepare($conn, "DELETE FROM announcements WHERE announcement_id = ? AND group_id = ?");
    mysqli_stmt_bind_param($del_ann, "ii", $ann_id, $group_id);
    mysqli_stmt_execute($del_ann);
    mysqli_stmt_close($del_ann);

    header("Location: manage_group.php?id=" . $group_id . "&msg=ann_deleted");
    exit;
}

$cnt_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM memberships WHERE group_id = ? AND status = 'approved'");
mysqli_stmt_bind_param($cnt_stmt, "i", $group_id);
mysqli_stmt_execute($cnt_stmt);
$approved_count = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cnt_stmt))['total'];
mysqli_stmt_close($cnt_stmt);

$current_members = 1 + $approved_count; 
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_action'], $_POST['membership_id'])) {
    $membership_id = (int)$_POST['membership_id'];
    $action = $_POST['member_action'];

    if ($action === 'approve') {
        if ($current_members >= (int)$group['max_members']) {
            $error_msg = "Cannot approve member: Group has already reached its maximum capacity ({$group['max_members']} members).";
        } else {
            $act = mysqli_prepare($conn, "UPDATE memberships SET status = 'approved' WHERE membership_id = ? AND group_id = ?");
            mysqli_stmt_bind_param($act, "ii", $membership_id, $group_id);
            mysqli_stmt_execute($act);
            mysqli_stmt_close($act);
            header("Location: manage_group.php?id=" . $group_id . "&msg=member_approved");
            exit;
        }
    } elseif ($action === 'reject') {
        $act = mysqli_prepare($conn, "UPDATE memberships SET status = 'rejected' WHERE membership_id = ? AND group_id = ?");
        mysqli_stmt_bind_param($act, "ii", $membership_id, $group_id);
        mysqli_stmt_execute($act);
        mysqli_stmt_close($act);
        header("Location: manage_group.php?id=" . $group_id . "&msg=member_rejected");
        exit;
    } elseif ($action === 'remove') {
        $act = mysqli_prepare($conn, "DELETE FROM memberships WHERE membership_id = ? AND group_id = ?");
        mysqli_stmt_bind_param($act, "ii", $membership_id, $group_id);
        mysqli_stmt_execute($act);
        mysqli_stmt_close($act);
        header("Location: manage_group.php?id=" . $group_id . "&msg=member_removed");
        exit;
    }
}

include "includes/navigation.php";

$mem_stmt = mysqli_prepare($conn, "SELECT * FROM memberships WHERE group_id = ? AND status IN ('pending', 'approved') ORDER BY FIELD(status, 'pending', 'approved'), requested_at ASC");
mysqli_stmt_bind_param($mem_stmt, "i", $group_id);
mysqli_stmt_execute($mem_stmt);
$members_res = mysqli_stmt_get_result($mem_stmt);

$ann_stmt = mysqli_prepare($conn, "SELECT * FROM announcements WHERE group_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($ann_stmt, "i", $group_id);
mysqli_stmt_execute($ann_stmt);
$announcements_res = mysqli_stmt_get_result($ann_stmt);
?>

<div class="container">

    <?php if ($error_msg !== ""): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success">Action completed successfully.</div>
    <?php endif; ?>

    <div class="panel panel-primary">
        <div class="panel-heading clearfix">
            <h3 class="panel-title pull-left">
                <strong><?php echo htmlspecialchars($group['group_name']); ?></strong>
                <span class="label label-default"><?php echo htmlspecialchars($group['subject_code']); ?></span>
            </h3>
            <div class="pull-right">
                <a href="edit_group.php?id=<?php echo $group_id; ?>" class="btn btn-warning btn-sm">Edit Group</a>
                <form action="manage_group.php?id=<?php echo $group_id; ?>" method="POST" style="display:inline;"
                      onsubmit="return confirm('Are you sure you want to permanently delete this group?');">
                    <button type="submit" name="delete_group" class="btn btn-danger btn-sm">Delete Group</button>
                </form>
            </div>
        </div>
        <div class="panel-body">
            <p><strong>Subject:</strong> <?php echo htmlspecialchars($group['subject_code'] . ($group['subject_name'] ? " - " . $group['subject_name'] : "")); ?></p>
            <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($group['description'])); ?></p>
            <p>
                <strong>Capacity:</strong>
                <span class="badge"><?php echo $current_members . " / " . (int)$group['max_members']; ?></span>
                <?php if ($current_members >= (int)$group['max_members']): ?>
                    <span class="label label-danger">Full</span>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong>Pending Requests &amp; Existing Members</strong>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Status</th>
                        <th>Requested At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($members_res) === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted">No members or pending requests yet.</td></tr>
                    <?php else: ?>
                        <?php while ($m = mysqli_fetch_assoc($members_res)): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($m['username']); ?></strong></td>
                                <td>
                                    <?php if ($m['status'] === 'pending'): ?>
                                        <span class="label label-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="label label-success">Approved</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($m['requested_at']); ?></td>
                                <td>
                                    <form action="manage_group.php?id=<?php echo $group_id; ?>" method="POST" style="display:inline;">
                                        <input type="hidden" name="membership_id" value="<?php echo (int)$m['membership_id']; ?>">
                                        <?php if ($m['status'] === 'pending'): ?>
                                            <button type="submit" name="member_action" value="approve"
                                                    class="btn btn-xs btn-success"
                                                    <?php echo ($current_members >= (int)$group['max_members']) ? 'disabled title="Group is at max capacity"' : ''; ?>>
                                                Approve
                                            </button>
                                            <button type="submit" name="member_action" value="reject" class="btn btn-xs btn-default">
                                                Reject
                                            </button>
                                        <?php elseif ($m['status'] === 'approved'): ?>
                                            <button type="submit" name="member_action" value="remove"
                                                    class="btn btn-xs btn-danger"
                                                    onclick="return confirm('Remove this member?');">
                                                Remove
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel panel-default">
        <div class="panel-heading clearfix">
            <strong class="pull-left">Announcements</strong>
            <a href="create_announcement.php?group_id=<?php echo $group_id; ?>" class="btn btn-success btn-sm pull-right">
                + New Announcement
            </a>
        </div>
        <div class="panel-body">
            <?php if (mysqli_num_rows($announcements_res) === 0): ?>
                <p class="text-muted text-center">No announcements posted yet.</p>
            <?php else: ?>
                <?php while ($ann = mysqli_fetch_assoc($announcements_res)): ?>
                    <div class="well well-sm">
                        <div class="clearfix">
                            <h4 class="pull-left"><?php echo htmlspecialchars($ann['title']); ?></h4>
                            <div class="pull-right">
                                <a href="edit_announcement.php?id=<?php echo (int)$ann['announcement_id']; ?>" class="btn btn-xs btn-warning">Edit</a>
                                <form action="manage_group.php?id=<?php echo $group_id; ?>" method="POST" style="display:inline;"
                                      onsubmit="return confirm('Delete this announcement?');">
                                    <input type="hidden" name="delete_announcement_id" value="<?php echo (int)$ann['announcement_id']; ?>">
                                    <button type="submit" class="btn btn-xs btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($ann['content'])); ?></p>
                        <small class="text-muted">By <?php echo htmlspecialchars($ann['author_username']); ?> on <?php echo htmlspecialchars($ann['created_at']); ?></small>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include "includes/footer.php"; ?>