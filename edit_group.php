<?php
include "includes/db.php";
include "includes/header.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$group_id = (int)($_GET['id'] ?? 0);
$current_user = $_SESSION['username'];

$stmt = mysqli_prepare($conn, "SELECT * FROM study_groups WHERE group_id = ?");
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

$subjects = [];
$sub_res = mysqli_query($conn, "SELECT subject_code, subject_name FROM subjects ORDER BY subject_code ASC");
if ($sub_res) {
    while ($row = mysqli_fetch_assoc($sub_res)) {
        $subjects[] = $row;
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_group'])) {
    $group_name   = trim($_POST['group_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $max_members  = (int)($_POST['max_members'] ?? 5);

    if ($group_name === '') {
        $errors[] = "Group name is required.";
    }
    if ($subject_code === '') {
        $errors[] = "Subject is required.";
    }
    if ($description === '') {
        $errors[] = "Description is required.";
    }
    if ($max_members < 2 || $max_members > 50) {
        $errors[] = "Max members must be between 2 and 50.";
    }

    if (empty($errors)) {
        $upd = mysqli_prepare($conn, "UPDATE study_groups SET group_name = ?, subject_code = ?, description = ?, max_members = ? WHERE group_id = ? AND creator_username = ?");
        mysqli_stmt_bind_param($upd, "sssiis", $group_name, $subject_code, $description, $max_members, $group_id, $current_user);

        if (mysqli_stmt_execute($upd)) {
            mysqli_stmt_close($upd);
            header("Location: manage_group.php?id=" . $group_id . "&msg=updated");
            exit;
        } else {
            $errors[] = "Failed to update group.";
        }
    }
}

include "includes/navigation.php";
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="page-header">
                <h2>Edit Study Group</h2>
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
                    <form action="edit_group.php?id=<?php echo $group_id; ?>" method="POST">
                        <div class="form-group">
                            <label for="group_name">Group Name *</label>
                            <input type="text" class="form-control" id="group_name" name="group_name"
                                   value="<?php echo htmlspecialchars($_POST['group_name'] ?? $group['group_name']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="subject_code">Subject *</label>
                            <?php $selected_sub = $_POST['subject_code'] ?? $group['subject_code']; ?>
                            <select class="form-control" id="subject_code" name="subject_code" required>
                                <?php foreach ($subjects as $sub): ?>
                                    <option value="<?php echo htmlspecialchars($sub['subject_code']); ?>"
                                        <?php echo ($selected_sub === $sub['subject_code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sub['subject_code'] . " - " . $sub['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="description">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($_POST['description'] ?? $group['description']); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="max_members">Max Members *</label>
                            <input type="number" class="form-control" id="max_members" name="max_members"
                                   min="2" max="50"
                                   value="<?php echo htmlspecialchars($_POST['max_members'] ?? $group['max_members']); ?>" required>
                        </div>

                        <button type="submit" name="update_group" class="btn btn-warning">Save Changes</button>
                        <a href="manage_group.php?id=<?php echo $group_id; ?>" class="btn btn-default">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>