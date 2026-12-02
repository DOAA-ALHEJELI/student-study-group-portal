<?php
include "includes/header.php";

$error = "";


if (isset($_GET['approve'])) {
    $m_id = (int) $_GET['approve'];
    try {
        $stmt = mysqli_prepare($conn, "
            SELECT m.status, g.max_members,
                   (SELECT COUNT(*) FROM memberships m2 WHERE m2.group_id = g.group_id AND m2.status = 'approved') AS approved_count
            FROM memberships m
            JOIN study_groups g ON m.group_id = g.group_id
            WHERE m.membership_id = ?
        ");
        mysqli_stmt_bind_param($stmt, "i", $m_id);
        mysqli_stmt_execute($stmt);
        $info = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($info) {
            if ($info['status'] !== 'approved' && (1 + (int) $info['approved_count']) >= (int) $info['max_members']) {
                $error = "Cannot approve: that study group is already full.";
            } else {
                $upd = mysqli_prepare($conn, "UPDATE memberships SET status = 'approved' WHERE membership_id = ?");
                mysqli_stmt_bind_param($upd, "i", $m_id);
                mysqli_stmt_execute($upd);
                header("Location: memberships.php");
                exit;
            }
        }
    } catch (mysqli_sql_exception $e) {
        $error = "Could not approve membership.";
    }
}


if (isset($_GET['reject'])) {
    $m_id = (int) $_GET['reject'];
    $stmt = mysqli_prepare($conn, "UPDATE memberships SET status = 'rejected' WHERE membership_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $m_id);
    mysqli_stmt_execute($stmt);
    header("Location: memberships.php");
    exit;
}


?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <h1>Manage Memberships</h1>

    <?php if ($error !== ""): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>All Membership Requests</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Study Group</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Requested At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "
                    SELECT m.membership_id, m.username, m.status, m.requested_at, g.group_name, g.subject_code
                    FROM memberships m
                    JOIN study_groups g ON m.group_id = g.group_id
                    ORDER BY m.requested_at DESC
                ";
                $result = mysqli_query($conn, $sql);
                if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="7">No membership records found.</td>
                    </tr>
                <?php else:
                    while ($row = mysqli_fetch_assoc($result)):
                        $id = (int) $row['membership_id'];
                        $badge = "badge-" . $row['status'];
                        ?>
                        <tr>
                            <td><?php echo $id; ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['group_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['subject_code']); ?></td>
                            <td><span
                                    class="badge <?php echo htmlspecialchars($badge); ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($row['requested_at']); ?></td>
                            <td>
                                <a href="memberships.php?approve=<?php echo $id; ?>" class="btn btn-sm btn-blue">Approve</a>
                                <a href="memberships.php?reject=<?php echo $id; ?>" class="btn btn-sm btn-red">Reject</a>
                            </td>
                        </tr>
                        <?php
                    endwhile;
                endif;
                ?>
            </tbody>
        </table>
    </section>
</main>

<?php include "includes/footer.php"; ?>