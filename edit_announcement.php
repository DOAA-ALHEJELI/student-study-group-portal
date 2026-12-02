<?php
include "includes/db.php";
include "includes/header.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$announcement_id = (int)($_GET['id'] ?? 0);
$current_user = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "
    SELECT a.*, g.creator_username, g.group_name
    FROM announcements a
    INNER JOIN study_groups g ON a.group_id = g.group_id
    WHERE a.announcement_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $announcement_id);
mysqli_stmt_execute($stmt);
$announcement = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$announcement || $announcement['creator_username'] !== $current_user) {
    include "includes/navigation.php";
    echo "<div class='container'><div class='alert alert-danger'>Access denied or announcement not found.</div></div>";
    include "includes/footer.php";
    exit;
}

$group_id = (int)$announcement['group_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_announcement'])) {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '') {
        $errors[] = "Announcement title is required.";
    }
    if ($content === '') {
        $errors[] = "Announcement content is required.";
    }

    if (empty($errors)) {
        $upd = mysqli_prepare($conn, "UPDATE announcements SET title = ?, content = ? WHERE announcement_id = ?");
        mysqli_stmt_bind_param($upd, "ssi", $title, $content, $announcement_id);

        if (mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            header("Location: manage_group.php?id=" . $group_id . "&msg=ann_updated");
            exit;
        } else {
            $errors[] = "Failed to update announcement.";
        }
    }
}

include "includes/navigation.php";
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="page-header">
                <h2>Edit Announcement <small>in <?php echo htmlspecialchars($announcement['group_name']); ?></small></h2>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="panel panel-default">
                <div class="panel-body">
                    <form action="edit_announcement.php?id=<?php echo $announcement_id; ?>" method="POST">
                        <div class="form-group">
                            <label for="title">Title *</label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="<?php echo htmlspecialchars($_POST['title'] ?? $announcement['title']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="content">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="5" required><?php echo htmlspecialchars($_POST['content'] ?? $announcement['content']); ?></textarea>
                        </div>

                        <button type="submit" name="update_announcement" class="btn btn-warning">Update Announcement</button>
                        <a href="manage_group.php?id=<?php echo $group_id; ?>" class="btn btn-default">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>