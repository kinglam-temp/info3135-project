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
        'supplier',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if (!validateCSRF()) {
    set_flash_message(
    'supplier',
    'Your session may have expired or the form submission was invalid. Please try again.',
    FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$supplier_id = filter_var(
    $_POST["supplier_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);
if ($supplier_id === false) {
    set_flash_message(
        'supplier',
        'Invalid supplier ID.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}


$sql = "DELETE FROM suppliers WHERE supplier_id = :supplier_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":supplier_id" => $supplier_id]);
    if ($stmt->rowCount() > 0) {
        set_flash_message(
            'supplier',
            'Supplier removed successfully.',
            FLASH_SUCCESS
        );
    } else {
        set_flash_message(
            'supplier',
            'Supplier not found.',
            FLASH_ERROR
        );
    }
} catch (PDOException $e) {
    error_log("Supplier database error: " . $e->getMessage());
    if ( // foreign key error
        $e->getCode() === "23000" &&
        ($e->errorInfo[1] ?? null) === 1451
    ) {
        set_flash_message(
            'supplier',
            'Cannot delete this supplier because products are assigned to it.',
            FLASH_ERROR
        );
    } else {
        set_flash_message(
            'supplier',
            'An unexpected database error occurred.',
            FLASH_ERROR
        );
    }
}

header("Location: index.php");
exit;
?>