<?php
date_default_timezone_set("Asia/Riyadh");

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "study_portal";

try {
    $conn = mysqli_connect($servername, $username, $password, $dbname);
    mysqli_set_charset($conn, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>