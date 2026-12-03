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
        'product',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if (!validateCSRF()) {
    set_flash_message(
    'product',
    'Your session may have expired or the form submission was invalid. Please try again.',
    FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$product_id = filter_var(
    $_POST["product_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);
if ($product_id === false) {
    set_flash_message(
        'product',
        'Invalid product ID.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}


$sql = "DELETE FROM products WHERE product_id = :product_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":product_id" => $product_id]);
    if ($stmt->rowCount() > 0) {
        set_flash_message(
            'product',
            'Product deleted successfully.',
            FLASH_SUCCESS
        );
    } else {
        set_flash_message(
            'product',
            'product not found.',
            FLASH_ERROR
        );
    }
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    if ( // foreign key error
        $e->getCode() === "23000" &&
        ($e->errorInfo[1] ?? null) === 1451
    ) {
        set_flash_message(
            'product',
            'Cannot delete this product because it is associated with a stock movement.',
            FLASH_ERROR
        );
    } else {
        set_flash_message(
            'product',
            'An unexpected database error occurred.',
            FLASH_ERROR
        );
    }
}

header("Location: index.php");
exit;
?>