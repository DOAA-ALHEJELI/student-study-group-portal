<?php
include "includes/header.php";

$error = "";
$success = "";
$edit_subject = null;


if (isset($_GET['delete'])) {
    $del_code = trim($_GET['delete']);
    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM subjects WHERE subject_code = ?");
        mysqli_stmt_bind_param($stmt, "s", $del_code);
        mysqli_stmt_execute($stmt);
        header("Location: subjects.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error = "Could not delete subject.";
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_subject'])) {
    $code = strtoupper(trim($_POST['subject_code'] ?? ""));
    $name = trim($_POST['subject_name'] ?? "");

    if ($code === "" || $name === "") {
        $error = "Please fill in both Subject Code and Subject Name.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO subjects (subject_code, subject_name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $code, $name);
            mysqli_stmt_execute($stmt);
            $success = "Subject added!";
        } catch (mysqli_sql_exception $e) {
            $error = ($e->getCode() === 1062)
                ? "That subject code already exists."
                : "Error adding subject.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_subject'])) {
    $old_code = trim($_POST['old_code'] ?? "");
    $new_code = strtoupper(trim($_POST['subject_code'] ?? ""));
    $new_name = trim($_POST['subject_name'] ?? "");

    if ($old_code === "" || $new_code === "" || $new_name === "") {
        $error = "Please fill in both fields.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "UPDATE subjects SET subject_code = ?, subject_name = ? WHERE subject_code = ?");
            mysqli_stmt_bind_param($stmt, "sss", $new_code, $new_name, $old_code);
            mysqli_stmt_execute($stmt);
            header("Location: subjects.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = ($e->getCode() === 1062)
                ? "Another subject already uses that code."
                : "Error updating subject.";
        }
    }
}


if (isset($_GET['edit'])) {
    $edit_code = trim($_GET['edit']);
    $stmt = mysqli_prepare($conn, "SELECT subject_code, subject_name FROM subjects WHERE subject_code = ?");
    mysqli_stmt_bind_param($stmt, "s", $edit_code);
    mysqli_stmt_execute($stmt);
    $edit_subject = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

$show_add   = isset($_GET['add']) || (isset($_POST['add_subject']) && $error !== "");
$show_panel = $show_add || ($edit_subject !== null);
?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <div class="title-row">
        <h1>Subjects</h1>
        <a href="subjects.php?add=1" class="add-circle" title="Add Subject">+</a>
    </div>

    <?php if ($error !== ""): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="<?php echo $show_panel ? 'split' : ''; ?>">

        <section class="card">
            <h2>All Subjects</h2>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Subject Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = mysqli_query($conn, "SELECT subject_code, subject_name FROM subjects ORDER BY subject_code ASC");
                    if (mysqli_num_rows($result) === 0): ?>
                        <tr><td colspan="3">No subjects yet.</td></tr>
                    <?php else:
                        while ($row = mysqli_fetch_assoc($result)):
                            $url_code = urlencode($row['subject_code']);
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['subject_code']); ?></td>
                            <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                            <td>
                                <a href="subjects.php?edit=<?php echo $url_code; ?>" class="btn btn-sm btn-yellow">Edit</a>
                                <a href="subjects.php?delete=<?php echo $url_code; ?>"
                                   class="btn btn-sm btn-red"
                                   onclick="return confirmMessage('Delete this subject?');">Delete</a>
                            </td>
                        </tr>
                    <?php
                        endwhile;
                    endif;
                    ?>
                </tbody>
            </table>
        </section>

        <?php if ($edit_subject): ?>
            <section class="card card-edit">
                <h2>Edit Subject</h2>
                <form action="subjects.php?edit=<?php echo urlencode($edit_subject['subject_code']); ?>" method="post">
                    <input type="hidden" name="old_code" value="<?php echo htmlspecialchars($edit_subject['subject_code']); ?>">

                    <label for="edit_code">Subject Code</label>
                    <input type="text" id="edit_code" name="subject_code" value="<?php echo htmlspecialchars($edit_subject['subject_code']); ?>" required>

                    <label for="edit_name">Subject Name</label>
                    <input type="text" id="edit_name" name="subject_name" value="<?php echo htmlspecialchars($edit_subject['subject_name']); ?>" required>

                    <button type="submit" name="update_subject" class="btn btn-yellow">Save Changes</button>
                    <a href="subjects.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php elseif ($show_add): ?>
            <section class="card">
                <h2>Add Subject</h2>
                <form action="subjects.php" method="post">
                    <label for="subject_code">Subject Code</label>
                    <input type="text" id="subject_code" name="subject_code" placeholder="e.g. CIT1303" required>

                    <label for="subject_name">Subject Name</label>
                    <input type="text" id="subject_name" name="subject_name" placeholder="e.g. Web Design" required>

                    <button type="submit" name="add_subject" class="btn btn-blue">Add Subject</button>
                    <a href="subjects.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php endif; ?>

    </div>
</main>

<?php include "includes/footer.php"; ?>