<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin"], true)) {
    set_flash_message(
        'product',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCSRF()) {
        set_flash_message(
        'product',
        'Your session may have expired or the form submission was invalid. Please try again.',
        FLASH_ERROR
        );
        header("Location: index.php");
        exit;

        
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>