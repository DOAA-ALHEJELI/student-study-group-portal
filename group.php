<?php
require_once "includes/db.php";
include "includes/header.php";

$groupId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$me      = $_SESSION['username'] ?? null;
$group   = null;

if ($groupId > 0) {
    $stmt = mysqli_prepare($conn, "
        SELECT g.*, s.subject_name
        FROM study_groups g
        LEFT JOIN subjects s ON g.subject_code = s.subject_code
        WHERE g.group_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $groupId);
    mysqli_stmt_execute($stmt);
    $group = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

if ($group && $me && $group['creator_username'] === $me) {
    header("Location: manage_group.php?id=" . $groupId);
    exit;
}

include "includes/navigation.php";
?>

<div class="container">
    <h2>Study Group Details</h2>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'requested'): ?>
        <div class="alert alert-success">Join request sent! Waiting for creator approval.</div>
    <?php elseif (isset($_GET['err']) && $_GET['err'] === 'full'): ?>
        <div class="alert alert-danger">This study group is already full.</div>
    <?php elseif (isset($_GET['err']) && $_GET['err'] === 'already'): ?>
        <div class="alert alert-danger">You have already requested or joined this group.</div>
    <?php endif; ?>

    <?php if ($group):
        $mStmt = mysqli_prepare($conn, "SELECT username FROM memberships WHERE group_id = ? AND status = 'approved' ORDER BY requested_at ASC");
        mysqli_stmt_bind_param($mStmt, "i", $groupId);
        mysqli_stmt_execute($mStmt);
        $membersRes = mysqli_stmt_get_result($mStmt);
        $approvedMembers = [];
        while ($m = mysqli_fetch_assoc($membersRes)) {
            $approvedMembers[] = $m['username'];
        }
        mysqli_stmt_close($mStmt);

        $currentMembers = 1 + count($approvedMembers);
        $isFull         = $currentMembers >= (int) $group['max_members'];

        $myStatus = null;
        if ($me) {
            $sStmt = mysqli_prepare($conn, "SELECT status FROM memberships WHERE group_id = ? AND username = ?");
            mysqli_stmt_bind_param($sStmt, "is", $groupId, $me);
            mysqli_stmt_execute($sStmt);
            $sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sStmt));
            mysqli_stmt_close($sStmt);
            if ($sRow) {
                $myStatus = $sRow['status'];
            }
        }
    ?>
        <div class="row">
            <div class="col-md-8">
                <div class="box">
                    <h3><?php echo htmlspecialchars($group['group_name']); ?></h3>
                    <p><strong>Subject:</strong> <?php echo htmlspecialchars($group['subject_name'] ?? 'Unknown'); ?></p>
                    <p><strong>Creator:</strong> <?php echo htmlspecialchars($group['creator_username']); ?></p>
                    <p><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($group['description'])); ?></p>
                    <p><strong>Members:</strong> <?php echo $currentMembers . " / " . (int) $group['max_members']; ?></p>

                    <?php if ($myStatus === 'approved'): ?>
                        <span class="badge badge-approved">Approved Member</span>
                    <?php elseif ($myStatus === 'pending'): ?>
                        <span class="badge badge-pending">Request Pending</span>
                    <?php elseif ($myStatus === 'rejected'): ?>
                        <span class="badge badge-rejected">Request Rejected</span>
                    <?php elseif ($isFull): ?>
                        <button type="button" class="btn btn-default" disabled>Group Full</button>
                    <?php elseif ($me): ?>
                        <form method="POST" action="join_group.php" style="display:inline;">
                            <input type="hidden" name="group_id" value="<?php echo $groupId; ?>">
                            <input type="hidden" name="from" value="group">
                            <button type="submit" class="btn btn-success">Join Group</button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-success">Login to Join</a>
                    <?php endif; ?>
                </div>

                <div class="box">
                    <h4>Group Announcements</h4>
                    <?php if ($myStatus === 'approved'):
                        $aStmt = mysqli_prepare($conn, "SELECT title, content, author_username, created_at FROM announcements WHERE group_id = ? ORDER BY created_at DESC");
                        mysqli_stmt_bind_param($aStmt, "i", $groupId);
                        mysqli_stmt_execute($aStmt);
                        $annRes = mysqli_stmt_get_result($aStmt);

                        if (mysqli_num_rows($annRes) === 0): ?>
                            <p class="text-muted">No announcements yet.</p>
                        <?php else:
                            while ($ann = mysqli_fetch_assoc($annRes)): ?>
                                <div class="well">
                                    <h4><?php echo htmlspecialchars($ann['title']); ?></h4>
                                    <p><?php echo nl2br(htmlspecialchars($ann['content'])); ?></p>
                                    <small class="text-muted">
                                        By <?php echo htmlspecialchars($ann['author_username']); ?>
                                        on <?php echo htmlspecialchars($ann['created_at']); ?>
                                    </small>
                                </div>
                            <?php endwhile;
                        endif;
                        mysqli_stmt_close($aStmt);
                    else: ?>
                        <p class="text-muted">Announcements are visible to approved group members only.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <div class="box">
                    <h4>Members (<?php echo $currentMembers; ?> / <?php echo (int) $group['max_members']; ?>)</h4>
                    <ul class="list-group">
                        <li class="list-group-item">
                            <?php echo htmlspecialchars($group['creator_username']); ?>
                            <span class="badge badge-approved">Creator</span>
                        </li>
                        <?php foreach ($approvedMembers as $member): ?>
                            <li class="list-group-item"><?php echo htmlspecialchars($member); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="box"><p>Study group not found.</p></div>
    <?php endif; ?>

    <a href="index.php" class="btn btn-default">Back to Groups</a>
</div>

<?php include "includes/footer.php"; ?>