<header class="topbar">
    <div class="nav-left">
        <a href="index.php" class="brand">ADMIN PANEL</a>
        <nav class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="subjects.php">Subjects</a>
            <a href="groups.php">Groups</a>
            <a href="memberships.php">Memberships</a>
            <a href="announcements.php">Announcements</a>
            <a href="users.php">Users</a>
        </nav>
    </div>

    <div class="nav-right">
        <form method="post" style="display:inline;">
            <button type="submit" name="toggle_theme" class="nav-pill" style="border:none; cursor:pointer;">
                <?php echo ($theme === 'dark') ? 'Light Mode' : 'Dark Mode'; ?>
            </button>
        </form>
        <a href="../index.php" class="nav-pill">View Site</a>
        <a href="../includes/logout.php" class="nav-pill nav-pill-logout">
            <?php echo htmlspecialchars($_SESSION['username']); ?> (Logout)
        </a>
    </div>
</header>