<?php
// Enable strict error mode so failed queries throw exceptions
// rather than silently returning false — makes debugging much easier
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
 
$host = "phpmyadmin.ecs.westminster.ac.uk";
$user = "w1968477";
$pass = "19NDtxLjqBy2";
$db   = "w1968477_0";
 
try {
    $conn = new mysqli($host, $user, $pass, $db);
    // utf8mb4 gives full Unicode support (includes emoji and special characters)
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Database connection failed. Please contact support.");
}
?>