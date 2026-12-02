<?php
require_once "includes/db.php";
include "includes/header.php";
include "includes/navigation.php";

$subjectsQuery  = "SELECT subject_code, subject_name FROM subjects ORDER BY subject_name";
$subjectsResult = mysqli_query($conn, $subjectsQuery);

$search  = isset($_GET['search']) ? trim($_GET['search']) : '';
$subject = isset($_GET['subject']) ? $_GET['subject'] : '';

$sql = "SELECT g.*, s.subject_name
        FROM study_groups g
        LEFT JOIN subjects s ON g.subject_code = s.subject_code
        WHERE g.group_name LIKE ?
        AND (? = '' OR g.subject_code = ?)
        ORDER BY g.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
$searchTerm = "%" . $search . "%";
mysqli_stmt_bind_param($stmt, "sss", $searchTerm, $subject, $subject);
mysqli_stmt_execute($stmt);
$groupsResult = mysqli_stmt_get_result($stmt);

$me = $_SESSION['username'] ?? null;
?>

<div class="container">
    <div class="page-header clearfix">
        <div class="pull-left">
            <h2>Browse Study Groups</h2>
            <p>Find a study group that matches your interests.</p>
        </div>
        <?php if ($me): ?>
            <a href="create_group.php" class="btn btn-primary pull-right">+ Create Group</a>
        <?php endif; ?>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'requested'): ?>
        <div class="alert alert-success">Join request sent! Waiting for creator approval.</div>
    <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'group_deleted'): ?>
        <div class="alert alert-success">Study group deleted.</div>
    <?php elseif (isset($_GET['err']) && $_GET['err'] === 'full'): ?>
        <div class="alert alert-danger">This study group is already full.</div>
    <?php elseif (isset($_GET['err']) && $_GET['err'] === 'already'): ?>
        <div class="alert alert-danger">You have already requested or joined this group.</div>
    <?php endif; ?>

    <form method="GET" action="index.php" class="box">
        <div class="row">
            <div class="col-md-6">
                <label>Search by Group Name</label>
                <input type="text" name="search" class="form-control" placeholder="Enter group name"
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="col-md-4">
                <label>Filter by Subject</label>
                <select name="subject" class="form-control">
                    <option value="">All Subjects</option>
                    <?php while ($row = mysqli_fetch_assoc($subjectsResult)):
                        $sel = ($subject === $row['subject_code']) ? 'selected' : '';
                    ?>
                        <option <?php echo $sel; ?> value="<?php echo htmlspecialchars($row['subject_code']); ?>">
                            <?php echo htmlspecialchars($row['subject_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary btn-block">Search</button>
            </div>
        </div>
    </form>

    <h3>Available Study Groups</h3>

    <div class="row">
        <?php if (mysqli_num_rows($groupsResult) > 0): ?>
            <?php while ($group = mysqli_fetch_assoc($groupsResult)):
                $gid = (int) $group['group_id'];

                // Count approved members (+1 for creator)
                $countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM memberships WHERE group_id = ? AND status = 'approved'");
                mysqli_stmt_bind_param($countStmt, "i", $gid);
                mysqli_stmt_execute($countStmt);
                $countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt));
                mysqli_stmt_close($countStmt);

                $currentMembers = (int) $countRow['total'] + 1;
                $isFull         = $currentMembers >= (int) $group['max_members'];

                // Check current user's status in this group
                $myStatus = null;
                if ($me) {
                    $mStmt = mysqli_prepare($conn, "SELECT status FROM memberships WHERE group_id = ? AND username = ?");
                    mysqli_stmt_bind_param($mStmt, "is", $gid, $me);
                    mysqli_stmt_execute($mStmt);
                    $mRow = mysqli_fetch_assoc(mysqli_stmt_get_result($mStmt));
                    mysqli_stmt_close($mStmt);
                    if ($mRow) {
                        $myStatus = $mRow['status'];
                    }
                }
            ?>
                <div class="col-md-4">
                    <div class="box">
                        <h3><?php echo htmlspecialchars($group['group_name']); ?></h3>

                        <p>
                            <strong>Subject:</strong>
                            <?php echo htmlspecialchars($group['subject_name'] ?? 'Unknown'); ?>
                        </p>

                        <p><?php echo htmlspecialchars($group['description']); ?></p>

                        <p>
                            <strong>Members:</strong>
                            <?php echo $currentMembers . " / " . (int) $group['max_members']; ?>
                        </p>

                        <div class="card-actions">
                            <a href="group.php?id=<?php echo $gid; ?>" class="btn btn-info">Read more</a>

                            <?php if ($me && $group['creator_username'] === $me): ?>
                                <a href="manage_group.php?id=<?php echo $gid; ?>" class="btn btn-warning">Manage</a>
                            <?php elseif ($myStatus === 'approved'): ?>
                                <span class="badge badge-approved">Joined</span>
                            <?php elseif ($myStatus === 'pending'): ?>
                                <span class="badge badge-pending">Pending</span>
                            <?php elseif ($myStatus === 'rejected'): ?>
                                <span class="badge badge-rejected">Rejected</span>
                            <?php elseif ($isFull): ?>
                                <button type="button" class="btn btn-default" disabled>Full</button>
                            <?php elseif ($me): ?>
                                <form method="POST" action="join_group.php" style="display:inline;">
                                    <input type="hidden" name="group_id" value="<?php echo $gid; ?>">
                                    <button type="submit" class="btn btn-success">Join Group</button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-success">Login to Join</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-md-12">
                <p class="box">No study groups found.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include "includes/footer.php"; ?>