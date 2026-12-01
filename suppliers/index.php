<?php
require_once "../includes/auth_check.php";
require_once "../includes/flash_messages.php";
require_once "../config/db_connect.php";

$suppliers = [];
$supplier_err = "";

$sql = "SELECT supplier_id, supplier_name, contact_name, email, phone, address, created_at
        FROM suppliers
        ORDER BY supplier_name ASC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Supplier database error: " . $e->getMessage());
    $supplier_err = "Something went wrong. Please try again later.";
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Suppliers</h1>
        <?php display_flash_message('supplier');?>
        <a href="create.php" class="btn btn-primary">Add Supplier</a>
    </div>
    <?php if (!empty($supplier_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($supplier_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Supplier Name</th>
                            <th>Contact Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $supplier): ?>
                            <tr>
                                <td><?= htmlspecialchars($supplier["supplier_name"]) ?></td>
                                <td><?= htmlspecialchars($supplier["contact_name"] ?? "") ?></td>
                                <td><?= htmlspecialchars($supplier["email"] ?? "") ?></td>
                                <td><?= htmlspecialchars($supplier["phone"] ?? "") ?></td>
                                <td><?= htmlspecialchars($supplier["address"] ?? "") ?></td>
                                <td><?= htmlspecialchars($supplier["created_at"]) ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="edit.php?id=<?= $supplier["supplier_id"] ?>"
                                            class="btn btn-sm btn-warning">Edit</a>

                                        <form action="delete.php" method="post" onsubmit="return confirm('Are you sure you want to delete this supplier?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="supplier_id" value="<?= $supplier["supplier_id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($supplier_err) && empty($suppliers)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No suppliers found.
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