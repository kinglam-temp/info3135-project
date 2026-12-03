<?php
require_once "../includes/auth_check.php";
require_once "../includes/flash_messages.php";
require_once "../config/db_connect.php";

$movements = [];
$movement_err = "";
$movement_labels = [
    "stock_in" => "Stock In",
    "stock_out" => "Stock Out",
    "adjustment" => "Adjustment"
];

$sql = "SELECT
    m.movement_type,
    m.previous_quantity,
    m.quantity,
    m.description,
    m.created_at,
    p.product_name,
    u.first_name,
    u.last_name
    FROM stock_movements m
    INNER JOIN products p ON m.product_id = p.product_id
    INNER JOIN users u ON m.user_id = u.user_id
    ORDER BY m.created_at DESC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $movements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    $movement_err = "Something went wrong. Please try again later.";
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Stock Movements</h1>
        <?php display_flash_message('movement');?>
    </div>
    <?php if (!empty($movement_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($movement_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Movement Type</th>
                            <th>Previous Quantity</th>
                            <th>Quantity Changed</th>
                            <th>Description</th>
                            <th>User</th>
                            <th>Created At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $movement): ?>
                            <tr>
                                <td><?= htmlspecialchars($movement["product_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["movement_type"] ?? $movement["movement_type"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["previous_quantity"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["quantity"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["description"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["first_name"] . " " . $movement["last_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($movement["created_at"], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($movement_err) && empty($movements)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No stock movements found.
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