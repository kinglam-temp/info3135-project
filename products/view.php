<?php
require_once "../includes/auth_check.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin", "Staff"], true)) {
    set_flash_message(
        'product',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$product_id = filter_var(
    $_GET["id"] ?? null,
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

$product = null;
$sql = "SELECT
    p.product_id,
    p.product_name,
    p.sku,
    p.unit_price,
    p.quantity,
    p.created_at,
    c.category_name,
    s.supplier_name,
    p.description
    FROM products p
    INNER JOIN categories c ON p.category_id = c.category_id
    INNER JOIN suppliers s ON p.supplier_id = s.supplier_id
    WHERE p.product_id = :product_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":product_id" => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        set_flash_message(
            'Product',
            'Product not found.',
            FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    $product_err = "Something went wrong. Please try again later.";
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>View Product</h1>
    </div>
    <?php if (!empty($product_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($product_err) ?>
        </div>
    <?php endif; ?>
    <?php if ($product !== null): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3><?= htmlspecialchars($product["product_name"], ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="d-flex gap-2">
                        <a href="index.php"
                            class="btn btn-sm btn-secondary">Back to Products</a>
                        <a href="edit.php?id=<?= $product["product_id"] ?>"
                            class="btn btn-sm btn-primary">Edit</a>
                        <a href="adjust_stock.php?id=<?= $product["product_id"] ?>"
                            class="btn btn-sm btn-warning">Adjust Stock</a>
                    </div>
                </div>
                <dl class="row">
                    <dt class="col-sm-4">SKU</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($product["sku"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Category</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($product["category_name"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Supplier</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($product["supplier_name"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Unit Price</dt>
                    <dd class="col-sm-8">$<?= number_format($product["unit_price"], 2) ?></dd>

                    <dt class="col-sm-4">Quantity</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($product["quantity"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Created At</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($product["created_at"], ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>

                <h5>Description</h5>
                <?php if (!empty(trim($product["description"] ?? ""))): ?>
                    <p><?= htmlspecialchars($product["description"], ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <p>No description provided.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</main>
<?php require_once "../includes/footer.php"; ?>