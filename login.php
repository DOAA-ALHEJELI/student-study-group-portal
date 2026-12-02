<?php
session_start();
require_once 'includes/db.php';

// If already logged in, send the user where they belong
if (isset($_SESSION['username'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1) Empty-field validation
    if ($username === '') {
        $errors['username'] = "Username is required.";
    }
    if ($password === '') {
        $errors['password'] = "Password is required.";
    }

    // 2) Check credentials (prepared statement)
    if (empty($errors)) {
        try {
            $stmt = mysqli_prepare($conn, "SELECT username, password, user_role FROM users WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user   = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
        } catch (mysqli_sql_exception $e) {
            die("Database error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        // The current database stores plain-text passwords, so we compare directly.
        // password_verify() is also accepted so hashed passwords will work later without changing this file.
        $valid = $user && (
            hash_equals($user['password'], $password) ||
            password_verify($password, $user['password'])
        );

        if ($valid) {
            session_regenerate_id(true);
            // Use the username exactly as stored in the DB (the DB match is case-insensitive)
            $_SESSION['username']  = $user['username'];
            $_SESSION['user_role'] = $user['user_role'];

            if ($user['user_role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $errors['general'] = "Wrong username or password.";
        }
    }
}

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

include 'includes/header.php';
include 'includes/navigation.php';
?>

<div class="container">
    <div class="row">
        <div class="col-md-4 col-md-offset-4 col-sm-6 col-sm-offset-3">
            <div class="box">
                <h3 class="text-center">Login</h3>

                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="form-group <?php echo isset($errors['username']) ? 'has-error' : ''; ?>">
                        <label for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?php echo e($username); ?>" autocomplete="username">
                        <?php if (isset($errors['username'])): ?>
                            <span class="error"><?php echo e($errors['username']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group <?php echo isset($errors['password']) ? 'has-error' : ''; ?>">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="current-password">
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="togglePassword"
                                        aria-label="Show password" title="Show password">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                        <line id="eyeSlash" x1="3" y1="3" x2="21" y2="21" style="display:none"/>
                                    </svg>
                                </button>
                            </span>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <span class="error"><?php echo e($errors['password']); ?></span>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Show / hide password (eye button)
    (function () {
        var input = document.getElementById('password');
        var btn   = document.getElementById('togglePassword');
        var slash = document.getElementById('eyeSlash');

        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            slash.style.display = show ? 'block' : 'none';
            var label = show ? 'Hide password' : 'Show password';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
        });
    })();
</script>

<?php include 'includes/footer.php'; ?>
