<?php
function validate_password($password): string {
    if (!is_string($password) || $password === "") {
        return "Please enter a password.";
    }

    if (strlen($password) < 8) {
        return "Password must have at least 8 characters.";
    }

    // bcrypt supports a maximum of 72 bytes
    if (strlen($password) > 72) {
        return "Password cannot exceed 72 bytes.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        return "Password must contain an uppercase letter.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        return "Password must contain a lowercase letter.";
    }

    if (!preg_match('/[0-9]/', $password)) {
        return "Password must contain a number.";
    }

    if (!preg_match('/[^a-zA-Z0-9\s]/', $password)) {
        return "Password must contain a special character.";
    }

    return "";
}