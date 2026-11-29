<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}
session_regenerate_id(true);
?>