<?php
require_once '../includes/auth_check.php';
require_once "../config/db_connect.php";

$supplier_count = $product_count = $low_stock_count = "";
$dashboard_err = "";
try {
    $sql = "SELECT COUNT(*) FROM suppliers";
    $stmt = $pdo->query($sql);
    $supplier_count = $stmt->fetchColumn();
    $sql = "SELECT COUNT(*) FROM products";
    $stmt = $pdo->query($sql);
    $product_count = $stmt->fetchColumn();
    $sql = "SELECT COUNT(*) FROM products WHERE quantity <= 5";
    $stmt = $pdo->query($sql);
    $low_stock_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    $dashboard_err = "Something went wrong. Please try again later.";
}


require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<main class="col-md-10">
    <h1 class="mb-4">Dashboard</h1>
    <?php if (!empty($dashboard_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($dashboard_err) ?>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <p class="card-text fs-3"><?php echo $product_count; ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Low Stock</h5>
                    <p class="card-text fs-3"><?php echo $low_stock_count; ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Suppliers</h5>
                    <p class="card-text fs-3"><?php echo $supplier_count; ?></p>
                </div>
            </div>
        </div>
    </div>

</main>
<?php require_once '../includes/footer.php'; ?>