<?php
include "includes/header.php";

$error = "";
$success = "";
$edit_group = null;


if (isset($_GET['delete'])) {
    $del_id = (int) $_GET['delete'];
    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM study_groups WHERE group_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $del_id);
        mysqli_stmt_execute($stmt);
        header("Location: groups.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Could not delete group.";
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_group'])) {
    $name = trim($_POST['group_name'] ?? "");
    $subject = trim($_POST['subject_code'] ?? "");
    $creator = $_SESSION['username'];
    $description = trim($_POST['description'] ?? "");
    $max_members = (int) ($_POST['max_members'] ?? 5);

    if ($name === "" || $subject === "" || $description === "") {
        $error = "All fields are required.";
    } elseif ($max_members < 2) {
        $error = "Max members must be at least 2.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO study_groups (group_name, subject_code, creator_username, description, max_members) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssi", $name, $subject, $creator, $description, $max_members);
            mysqli_stmt_execute($stmt);
            $success = "Study group created!";
        } catch (mysqli_sql_exception $e) {
            $error = "Error creating group.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_group'])) {
    $gid = (int) ($_POST['group_id'] ?? 0);
    $name = trim($_POST['group_name'] ?? "");
    $subject = trim($_POST['subject_code'] ?? "");
    $description = trim($_POST['description'] ?? "");
    $max_members = (int) ($_POST['max_members'] ?? 5);

    if ($gid <= 0 || $name === "" || $subject === "" || $description === "") {
        $error = "All fields are required.";
    } elseif ($max_members < 2) {
        $error = "Max members must be at least 2.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "UPDATE study_groups SET group_name = ?, subject_code = ?, description = ?, max_members = ? WHERE group_id = ?");
            mysqli_stmt_bind_param($stmt, "sssii", $name, $subject, $description, $max_members, $gid);
            mysqli_stmt_execute($stmt);
            header("Location: groups.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Error updating group.";
        }
    }
}


if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM study_groups WHERE group_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_group = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$subjects_list = mysqli_fetch_all(mysqli_query($conn, "SELECT subject_code, subject_name FROM subjects ORDER BY subject_code ASC"), MYSQLI_ASSOC);

$show_add = isset($_GET['add']) || (isset($_POST['add_group']) && $error !== "");
$show_panel = $show_add || ($edit_group !== null);
?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <div class="title-row">
        <h1>Study Groups</h1>
        <a href="groups.php?add=1" class="add-circle" title="Add Study Group">+</a>
    </div>

    <?php if ($error !== ""): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="<?php echo $show_panel ? 'split' : ''; ?>">

        <section class="card">
            <h2>All Study Groups</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Group Name</th>
                        <th>Subject</th>
                        <th>Creator</th>
                        <th>Members</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "
                        SELECT g.*, s.subject_name,
                               (1 + (SELECT COUNT(*) FROM memberships m WHERE m.group_id = g.group_id AND m.status = 'approved')) AS current_members
                        FROM study_groups g
                        JOIN subjects s ON g.subject_code = s.subject_code
                        ORDER BY g.group_id DESC
                    ";
                    $result = mysqli_query($conn, $sql);
                    if (mysqli_num_rows($result) === 0): ?>
                        <tr>
                            <td colspan="6">No study groups found.</td>
                        </tr>
                    <?php else:
                        while ($row = mysqli_fetch_assoc($result)):
                            $gid = (int) $row['group_id'];
                            ?>
                            <tr>
                                <td><?php echo $gid; ?></td>
                                <td><?php echo htmlspecialchars($row['group_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['subject_code']); ?></td>
                                <td><?php echo htmlspecialchars($row['creator_username']); ?></td>
                                <td><?php echo (int) $row['current_members'] . " / " . (int) $row['max_members']; ?></td>
                                <td>
                                    <a href="groups.php?edit=<?php echo $gid; ?>" class="btn btn-sm btn-yellow">Edit</a>
                                    <a href="groups.php?delete=<?php echo $gid; ?>" class="btn btn-sm btn-red"
                                        onclick="return confirmMessage('Delete this study group?');">Delete</a>
                                </td>
                            </tr>
                            <?php
                        endwhile;
                    endif;
                    ?>
                </tbody>
            </table>
        </section>

        <?php if ($edit_group): ?>
            <section class="card card-edit">
                <h2>Edit Group #<?php echo (int) $edit_group['group_id']; ?></h2>
                <form action="groups.php?edit=<?php echo (int) $edit_group['group_id']; ?>" method="post">
                    <input type="hidden" name="group_id" value="<?php echo (int) $edit_group['group_id']; ?>">

                    <label for="edit_name">Group Name</label>
                    <input type="text" id="edit_name" name="group_name"
                        value="<?php echo htmlspecialchars($edit_group['group_name']); ?>" required>

                    <label for="edit_sub">Subject</label>
                    <select id="edit_sub" name="subject_code" required>
                        <?php foreach ($subjects_list as $sub):
                            $sel = ($sub['subject_code'] === $edit_group['subject_code']) ? "selected" : "";
                            ?>
                            <option <?php echo $sel; ?> value="<?php echo htmlspecialchars($sub['subject_code']); ?>">
                                <?php echo htmlspecialchars($sub['subject_code'] . " - " . $sub['subject_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="edit_max">Max Members</label>
                    <input type="number" id="edit_max" name="max_members"
                        value="<?php echo (int) $edit_group['max_members']; ?>" min="2" required>

                    <label for="edit_desc">Description</label>
                    <textarea id="edit_desc" name="description" rows="3"
                        required><?php echo htmlspecialchars($edit_group['description']); ?></textarea>

                    <button type="submit" name="update_group" class="btn btn-yellow">Save Changes</button>
                    <a href="groups.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php elseif ($show_add): ?>
            <section class="card">
                <h2>Add Study Group</h2>
                <form action="groups.php" method="post">
                    <label for="group_name">Group Name</label>
                    <input type="text" id="group_name" name="group_name" required>

                    <label for="subject_code">Subject</label>
                    <select id="subject_code" name="subject_code" required>
                        <?php foreach ($subjects_list as $sub): ?>
                            <option value="<?php echo htmlspecialchars($sub['subject_code']); ?>">
                                <?php echo htmlspecialchars($sub['subject_code'] . " - " . $sub['subject_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="max_members">Max Members</label>
                    <input type="number" id="max_members" name="max_members" value="5" min="2" required>

                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" required></textarea>

                    <button type="submit" name="add_group" class="btn btn-blue">Create Group</button>
                    <a href="groups.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php endif; ?>

    </div>
</main>

<?php include "includes/footer.php"; ?>