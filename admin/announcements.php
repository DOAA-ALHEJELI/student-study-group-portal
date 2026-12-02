<?php
include "includes/header.php";

$error = "";
$success = "";
$edit_ann = null;


if (isset($_GET['delete'])) {
    $del_id = (int) $_GET['delete'];
    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM announcements WHERE announcement_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $del_id);
        mysqli_stmt_execute($stmt);
        header("Location: announcements.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Could not delete announcement.";
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_announcement'])) {
    $group_id = (int) ($_POST['group_id'] ?? 0);
    $title = trim($_POST['title'] ?? "");
    $content = trim($_POST['content'] ?? "");
    $author = $_SESSION['username'];

    if ($group_id <= 0 || $title === "" || $content === "") {
        $error = "Please select a group and fill in title and content.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO announcements (title, content, group_id, author_username) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssis", $title, $content, $group_id, $author);
            mysqli_stmt_execute($stmt);
            $success = "Announcement published!";
        } catch (mysqli_sql_exception $e) {
            $error = "Error creating announcement.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_announcement'])) {
    $aid = (int) ($_POST['announcement_id'] ?? 0);
    $group_id = (int) ($_POST['group_id'] ?? 0);
    $title = trim($_POST['title'] ?? "");
    $content = trim($_POST['content'] ?? "");

    if ($aid <= 0 || $group_id <= 0 || $title === "" || $content === "") {
        $error = "All fields are required.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "UPDATE announcements SET title = ?, content = ?, group_id = ? WHERE announcement_id = ?");
            mysqli_stmt_bind_param($stmt, "ssii", $title, $content, $group_id, $aid);
            mysqli_stmt_execute($stmt);
            header("Location: announcements.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Error updating announcement.";
        }
    }
}


if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM announcements WHERE announcement_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_ann = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$groups_list = mysqli_fetch_all(mysqli_query($conn, "SELECT group_id, group_name FROM study_groups ORDER BY group_name ASC"), MYSQLI_ASSOC);

$show_add = isset($_GET['add']) || (isset($_POST['add_announcement']) && $error !== "");
$show_panel = $show_add || ($edit_ann !== null);
?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <div class="title-row">
        <h1>Announcements</h1>
        <a href="announcements.php?add=1" class="add-circle" title="New Announcement">+</a>
    </div>

    <?php if ($error !== ""): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="<?php echo $show_panel ? 'split' : ''; ?>">

        <section class="card">
            <h2>All Announcements</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Group</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "
                        SELECT a.*, g.group_name
                        FROM announcements a
                        JOIN study_groups g ON a.group_id = g.group_id
                        ORDER BY a.created_at DESC
                    ";
                    $result = mysqli_query($conn, $sql);
                    if (mysqli_num_rows($result) === 0): ?>
                        <tr>
                            <td colspan="6">No announcements found.</td>
                        </tr>
                    <?php else:
                        while ($row = mysqli_fetch_assoc($result)):
                            $aid = (int) $row['announcement_id'];
                            ?>
                            <tr>
                                <td><?php echo $aid; ?></td>
                                <td><?php echo htmlspecialchars($row['group_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['author_username']); ?></td>
                                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                <td>
                                    <a href="announcements.php?edit=<?php echo $aid; ?>" class="btn btn-sm btn-yellow">Edit</a>
                                    <a href="announcements.php?delete=<?php echo $aid; ?>" class="btn btn-sm btn-red"
                                        onclick="return confirmMessage('Delete this announcement?');">Delete</a>
                                </td>
                            </tr>
                            <?php
                        endwhile;
                    endif;
                    ?>
                </tbody>
            </table>
        </section>

        <?php if ($edit_ann): ?>
            <section class="card card-edit">
                <h2>Edit Announcement #<?php echo (int) $edit_ann['announcement_id']; ?></h2>
                <form action="announcements.php?edit=<?php echo (int) $edit_ann['announcement_id']; ?>" method="post">
                    <input type="hidden" name="announcement_id" value="<?php echo (int) $edit_ann['announcement_id']; ?>">

                    <label for="edit_group">Study Group</label>
                    <select id="edit_group" name="group_id" required>
                        <?php foreach ($groups_list as $g):
                            $sel = ((int) $g['group_id'] === (int) $edit_ann['group_id']) ? "selected" : "";
                            ?>
                            <option <?php echo $sel; ?> value="<?php echo (int) $g['group_id']; ?>">
                                <?php echo htmlspecialchars($g['group_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="edit_title">Title</label>
                    <input type="text" id="edit_title" name="title"
                        value="<?php echo htmlspecialchars($edit_ann['title']); ?>" required>

                    <label for="edit_content">Content</label>
                    <textarea id="edit_content" name="content" rows="4"
                        required><?php echo htmlspecialchars($edit_ann['content']); ?></textarea>

                    <button type="submit" name="update_announcement" class="btn btn-yellow">Save Changes</button>
                    <a href="announcements.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php elseif ($show_add): ?>
            <section class="card">
                <h2>New Announcement</h2>
                <form action="announcements.php" method="post">
                    <label for="group_id">Study Group</label>
                    <select id="group_id" name="group_id" required>
                        <?php foreach ($groups_list as $g): ?>
                            <option value="<?php echo (int) $g['group_id']; ?>">
                                <?php echo htmlspecialchars($g['group_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" required>

                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="4" required></textarea>

                    <button type="submit" name="add_announcement" class="btn btn-blue">Publish</button>
                    <a href="announcements.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php endif; ?>

    </div>
</main>

<?php include "includes/footer.php"; ?>