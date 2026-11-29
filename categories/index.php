<?php
require_once "../includes/auth_check.php";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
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
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Categories</h1>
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
                            <th>Description</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= htmlspecialchars($category["category_name"]) ?></td>
                                <td><?= htmlspecialchars($category["description"] ?? "") ?></td>
                                <td><?= htmlspecialchars($category["created_at"]) ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $category["category_id"] ?>"
                                       class="btn btn-sm btn-warning">Edit</a>

                                    <form action="delete.php" method="post">
                                        <input type="hidden" name="category_id" value="<?= $category["category_id"] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Delete
                                        </button>
                                    </form>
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