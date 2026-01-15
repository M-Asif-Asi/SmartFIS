<?php
session_start();
include 'db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT email FROM users WHERE id = $user_id")->fetch_assoc();
mail($user['email'], 'Report Notification', 'Your financial report is ready!');
echo "Email sent!";
?>