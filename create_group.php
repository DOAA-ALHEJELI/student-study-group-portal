<?php
include "includes/db.php";
include "includes/header.php";

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$creator_username = $_SESSION['username'];
$errors = [];

$subjects = [];
$sub_res = mysqli_query($conn, "SELECT subject_code, subject_name FROM subjects ORDER BY subject_code ASC");
if ($sub_res) {
    while ($row = mysqli_fetch_assoc($sub_res)) {
        $subjects[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_group'])) {
    $group_name   = trim($_POST['group_name'] ?? '');
    $subject_code = trim($_POST['subject_code'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $max_members  = (int)($_POST['max_members'] ?? 5);

    if ($group_name === '') {
        $errors[] = "Group name is required.";
    }
    if ($subject_code === '') {
        $errors[] = "Please select a subject.";
    }
    if ($description === '') {
        $errors[] = "Description is required.";
    }
    if ($max_members < 2 || $max_members > 50) {
        $errors[] = "Max members must be between 2 and 50.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO study_groups (group_name, subject_code, creator_username, description, max_members) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssi", $group_name, $subject_code, $creator_username, $description, $max_members);

        if (mysqli_stmt_execute($stmt)) {
            $new_group_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            header("Location: manage_group.php?id=" . $new_group_id . "&msg=created");
            exit;
        } else {
            $errors[] = "Error creating group.";
        }
    }
}

include "includes/navigation.php";
?>

<div class="container">
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="page-header">
                <h2>Create Study Group</h2>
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
                    <form action="create_group.php" method="POST">
                        <div class="form-group">
                            <label for="group_name">Group Name *</label>
                            <input type="text" class="form-control" id="group_name" name="group_name"
                                   value="<?php echo htmlspecialchars($_POST['group_name'] ?? ''); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="subject_code">Subject *</label>
                            <select class="form-control" id="subject_code" name="subject_code" required>
                                <option value="">-- Select Subject --</option>
                                <?php foreach ($subjects as $sub): ?>
                                    <option value="<?php echo htmlspecialchars($sub['subject_code']); ?>"
                                        <?php echo (($_POST['subject_code'] ?? '') === $sub['subject_code']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($sub['subject_code'] . " - " . $sub['subject_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="description">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="max_members">Max Members *</label>
                            <input type="number" class="form-control" id="max_members" name="max_members"
                                   min="2" max="50"
                                   value="<?php echo htmlspecialchars($_POST['max_members'] ?? '5'); ?>" required>
                        </div>

                        <button type="submit" name="create_group" class="btn btn-primary">Create Group</button>
                        <a href="index.php" class="btn btn-default">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "includes/footer.php"; ?>