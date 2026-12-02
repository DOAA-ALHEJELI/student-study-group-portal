<?php
include "includes/db.php";
include "includes/header.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$group_id = (int)($_GET['group_id'] ?? 0);
$current_user = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "SELECT group_id, group_name, creator_username FROM study_groups WHERE group_id = ?");
mysqli_stmt_bind_param($stmt, "i", $group_id);
mysqli_stmt_execute($stmt);
$group = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$group || $group['creator_username'] !== $current_user) {
    include "includes/navigation.php";
    echo "<div class='container'><div class='alert alert-danger'>Access denied or group not found.</div></div>";
    include "includes/footer.php";
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '') {
        $errors[] = "Announcement title is required.";
    }
    if ($content === '') {
        $errors[] = "Announcement content is required.";
    }

    if (empty($errors)) {
        $ins = mysqli_prepare($conn, "INSERT INTO announcements (title, content, group_id, author_username) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "ssis", $title, $content, $group_id, $current_user);

        if (mysqli_stmt_execute($ins)) {
            mysqli_stmt_close($ins);
            header("Location: manage_group.php?id=" . $group_id . "&msg=ann_created");
            exit;
        } else {
            $errors[] = "Failed to publish announcement.";
        }
    }
}

include "includes/navigation.php";
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="page-header">
                <h2>New Announcement <small>for <?php echo htmlspecialchars($group['group_name']); ?></small></h2>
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
                    <form action="create_announcement.php?group_id=<?php echo $group_id; ?>" method="POST">
                        <div class="form-group">
                            <label for="title">Title *</label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="content">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="5" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" name="create_announcement" class="btn btn-success">Publish Announcement</button>
                        <a href="manage_group.php?id=<?php echo $group_id; ?>" class="btn btn-default">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>