<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function validateCSRF(): bool
{
    if (
        !isset($_SESSION["csrf_token"]) ||
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        return false;
    }

    return true;
}

function regenerateCSRF()
{
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>