<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}
if (!in_array($_SESSION["role_name"], ["Admin", "Staff"], true)) {
    set_flash_message(
        'category',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if (!validateCSRF()) {
        set_flash_message(
        'category',
        'Your session may have expired or the form submission was invalid. Please try again.',
        FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    }

$category_id = filter_var(
    $_POST["category_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);
if ($category_id === false) {
    set_flash_message(
        'category',
        'Invalid category ID.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}


$sql = "DELETE FROM categories WHERE category_id = :category_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["category_id" => $category_id]);
    if ($stmt->rowCount() > 0) {
        set_flash_message(
            'category',
            'Category deleted successfully.',
            FLASH_SUCCESS
        );
    } else {
        set_flash_message(
            'category',
            'Category not found.',
            FLASH_ERROR
        );
    }
} catch (PDOException $e) {
    error_log("Category database error: " . $e->getMessage());
    if ( // foreign key error
        $e->getCode() === "23000" &&
        ($e->errorInfo[1] ?? null) === 1451
    ) {
        set_flash_message(
            'category',
            'Cannot delete this category because products are assigned to it.',
            FLASH_ERROR
        );
    } else {
        set_flash_message(
            'category',
            'An unexpected database error occurred.',
            FLASH_ERROR
        );
    }
}

header("Location: index.php");
exit;
?>