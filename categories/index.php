<?php
require_once "../includes/auth_check.php";
require_once "../includes/flash_messages.php";
require_once "../config/db_connect.php";

$categories = [];
$category_err = "";

$sql = "SELECT category_id, category_name, description, created_at
        FROM categories
        ORDER BY category_name ASC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Category database error: " . $e->getMessage());
    $category_err = "Something went wrong. Please try again later.";
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Categories</h1>
        <?php display_flash_message('category');?>
        <a href="create.php" class="btn btn-primary">Add Category</a>
    </div>
    <?php if (!empty($category_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($category_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th style="width: 35%;">Description</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= htmlspecialchars($category["category_name"]) ?></td>
                                <td style="max-width: 350px; overflow-wrap: anywhere;"><?= htmlspecialchars($category["description"] ?? "") ?></td>
                                <td><?= htmlspecialchars($category["created_at"]) ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="edit.php?id=<?= $category["category_id"] ?>"
                                            class="btn btn-sm btn-warning">Edit</a>

                                        <form action="delete.php" method="post" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="category_id" value="<?= $category["category_id"] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($category_err) && empty($categories)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    No categories found.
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