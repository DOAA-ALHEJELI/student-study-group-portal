<?php
include "includes/header.php";

$groups_count = mysqli_num_rows(mysqli_query($conn, "SELECT group_id FROM study_groups"));
$subjects_count = mysqli_num_rows(mysqli_query($conn, "SELECT subject_code FROM subjects"));
$users_count = mysqli_num_rows(mysqli_query($conn, "SELECT username FROM users"));
$students_count = mysqli_num_rows(mysqli_query($conn, "SELECT username FROM users WHERE user_role = 'student'"));
$members_total = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships"));
$pending_count = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE status = 'pending'"));
$approved_count = mysqli_num_rows(mysqli_query($conn, "SELECT membership_id FROM memberships WHERE status = 'approved'"));
$ann_count = mysqli_num_rows(mysqli_query($conn, "SELECT announcement_id FROM announcements"));
?>

<?php include "includes/navigation.php"; ?>

<main class="container">
    <h1>Admin Dashboard (Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>)</h1>

    <?php

    ?>
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?php echo $groups_count; ?></div>
            <div class="stat-label">Study Groups</div>
            <a href="groups.php" class="btn btn-sm btn-blue">Manage Groups</a>
        </div>

        <div class="stat-card">
            <div class="stat-num"><?php echo $subjects_count; ?></div>
            <div class="stat-label">Subjects</div>
            <a href="subjects.php" class="btn btn-sm btn-blue">Manage Subjects</a>
        </div>

        <div class="stat-card">
            <div class="stat-num"><?php echo $pending_count; ?> / <?php echo $members_total; ?></div>
            <div class="stat-label">Pending / Total Memberships</div>
            <a href="memberships.php" class="btn btn-sm btn-yellow">Review Requests</a>
        </div>

        <div class="stat-card">
            <div class="stat-num"><?php echo $users_count; ?></div>
            <div class="stat-label">Registered Users</div>
            <a href="users.php" class="btn btn-sm btn-blue">Manage Users</a>
        </div>

        <div class="stat-card">
            <div class="stat-num"><?php echo $ann_count; ?></div>
            <div class="stat-label">Announcements</div>
            <a href="announcements.php" class="btn btn-sm btn-blue">Manage Announcements</a>
        </div>
    </section>

    <!-- ggl -->
    <section class="card">
        <h2>Portal Overview</h2>
        <div id="portal_chart" style="width: 100%; height: 420px;"></div>
    </section>
</main>

<script>
    google.charts.load('current', { 'packages': ['bar'] });
    google.charts.setOnLoadCallback(drawChart);

    function drawChart() {
        var data = google.visualization.arrayToDataTable([
            ['Category', 'Count'],
            ['Study Groups', <?php echo $groups_count; ?>],
            ['Subjects', <?php echo $subjects_count; ?>],
            ['Approved Memberships', <?php echo $approved_count; ?>],
            ['Pending Requests', <?php echo $pending_count; ?>],
            ['Announcements', <?php echo $ann_count; ?>],
            ['Students', <?php echo $students_count; ?>]
        ]);

        var options = {
            chart: { title: 'Study Group Portal Statistics' },
            legend: { position: 'none' }
        };

        var chart = new google.charts.Bar(document.getElementById('portal_chart'));
        chart.draw(data, google.charts.Bar.convertOptions(options));
    }
</script>

<?php include "includes/footer.php"; ?>