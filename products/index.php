<?php
require_once "../includes/auth_check.php";
require_once "../includes/flash_messages.php";
require_once "../config/db_connect.php";

$products = [];
$product_err = "";

$sql = "SELECT
    p.product_id,
    p.product_name,
    p.sku,
    p.unit_price,
    p.quantity,
    p.created_at,
    c.category_name,
    s.supplier_name
    FROM products p
    INNER JOIN categories c ON p.category_id = c.category_id
    INNER JOIN suppliers s ON p.supplier_id = s.supplier_id
    ORDER BY p.product_name ASC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    $product_err = "Something went wrong. Please try again later.";
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Products</h1>
        <?php display_flash_message('product');?>
        <a href="create.php" class="btn btn-primary">Add Product</a>
    </div>
    <?php if (!empty($product_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($product_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Category</th>
                            <th>Supplier</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product["product_name"]) ?></td>
                                <td><?= htmlspecialchars($product["sku"]) ?></td>
                                <td><?= htmlspecialchars($product["unit_price"]) ?></td>
                                <td><?= htmlspecialchars($product["quantity"]) ?></td>
                                <td><?= htmlspecialchars($product["category_name"]) ?></td>
                                <td><?= htmlspecialchars($product["supplier_name"]) ?></td>
                                <td><?= htmlspecialchars($product["created_at"]) ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="edit.php?id=<?= $product["product_id"] ?>"
                                            class="btn btn-sm btn-primary">Edit</a>
                                        <a href="adjust_stock.php?id=<?= $product["product_id"] ?>"
                                            class="btn btn-sm btn-warning">Adjust Stock</a>

                                        <form action="delete.php" method="post" onsubmit="return confirm('Are you sure you want to delete this product?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="product_id" value="<?= $product["product_id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($product_err) && empty($products)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    No products found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once "../includes/footer.php"; ?>