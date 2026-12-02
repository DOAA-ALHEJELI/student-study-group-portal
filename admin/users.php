<?php
include "includes/header.php";

$error = "";
$success = "";


if (isset($_GET['delete'])) {
    $del_user = trim($_GET['delete']);
    if ($del_user === $_SESSION['username']) {
        $error = "You cannot delete your own logged-in account.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $del_user);
            mysqli_stmt_execute($stmt);
            header("Location: users.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Could not delete user.";
        }
    }
}


if (isset($_GET['set_role'], $_GET['user'])) {
    $new_role = $_GET['set_role'];
    $target_user = trim($_GET['user']);

    if ($target_user === $_SESSION['username']) {
        $error = "You cannot change your own role.";
    } elseif ($new_role === 'admin' || $new_role === 'student') {
        try {
            $stmt = mysqli_prepare($conn, "UPDATE users SET user_role = ? WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "ss", $new_role, $target_user);
            mysqli_stmt_execute($stmt);
            header("Location: users.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $error = "Could not update role.";
        }
    }
}


if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_user'])) {
    $username = trim($_POST['username'] ?? "");
    $password = trim($_POST['password'] ?? "");
    $first_name = trim($_POST['first_name'] ?? "");
    $last_name = trim($_POST['last_name'] ?? "");
    $user_role = $_POST['user_role'] ?? "student";

    if ($username === "" || $password === "" || $first_name === "" || $last_name === "") {
        $error = "All fields are required.";
    } elseif ($user_role !== 'student' && $user_role !== 'admin') {
        $error = "Invalid role selected.";
    } else {
        try {
            $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, first_name, last_name, user_role) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssss", $username, $password, $first_name, $last_name, $user_role);
            mysqli_stmt_execute($stmt);
            $success = "User added successfully!";
        } catch (mysqli_sql_exception $e) {
            $error = ($e->getCode() === 1062) ? "Username already exists." : "Error adding user.";
        }
    }
}

$show_add = isset($_GET['add']) || (isset($_POST['add_user']) && $error !== "");
?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <div class="title-row">
        <h1>Users</h1>
        <a href="users.php?add=1" class="add-circle" title="Add User">+</a>
    </div>

    <?php if ($error !== ""): ?>
        <div class="msg-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="<?php echo $show_add ? 'split' : ''; ?>">

        <section class="card">
            <h2>All Users</h2>
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $result = mysqli_query($conn, "SELECT username, first_name, last_name, user_role FROM users ORDER BY user_role DESC, username ASC");
                    while ($row = mysqli_fetch_assoc($result)):
                        $u = $row['username'];
                        $url_u = urlencode($u);
                        $badge = ($row['user_role'] === 'admin') ? 'badge-admin' : 'badge-student';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u); ?></td>
                            <td><?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?></td>
                            <td><span
                                    class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['user_role']); ?></span>
                            </td>
                            <td>
                                <?php if ($u !== $_SESSION['username']): ?>
                                    <?php if ($row['user_role'] === 'student'): ?>
                                        <a href="users.php?set_role=admin&user=<?php echo $url_u; ?>"
                                            class="btn btn-sm btn-blue">Make Admin</a>
                                    <?php else: ?>
                                        <a href="users.php?set_role=student&user=<?php echo $url_u; ?>"
                                            class="btn btn-sm btn-yellow">Make Student</a>
                                    <?php endif; ?>
                                    <a href="users.php?delete=<?php echo $url_u; ?>" class="btn btn-sm btn-red"
                                        onclick="return confirmMessage('Delete this user?');">Delete</a>
                                <?php else: ?>
                                    <small>(Current Admin)</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>

        <?php if ($show_add): ?>
            <section class="card">
                <h2>Add User</h2>
                <form action="users.php" method="post">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>

                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>

                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required>

                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required>

                    <label for="user_role">Role</label>
                    <select id="user_role" name="user_role">
                        <option value="student">Student</option>
                        <option value="admin">Admin</option>
                    </select>

                    <button type="submit" name="add_user" class="btn btn-blue">Add User</button>
                    <a href="users.php" class="btn btn-gray">Cancel</a>
                </form>
            </section>
        <?php endif; ?>

    </div>
</main>

<?php include "includes/footer.php"; ?>