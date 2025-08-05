<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$role = $_SESSION["user"]["role"];
$username = $_SESSION["user"]["username"];

// เปลี่ยนเส้นทางตาม role
if ($role == "admin") {
    header("Location: admin_dashboard.html");
} else {
    header("Location: index.html");
}
exit;
?>