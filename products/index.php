<?php
require_once "../includes/auth_check.php";
require_once "../includes/flash_messages.php";
require_once "../config/db_connect.php";

$categories = $suppliers = $products = [];
$search_err = $category_id_err = $supplier_id_err = $sort_err = $order_err = $product_err = "";
$search = trim($_GET["search"] ?? "");
$category_id = $_GET["category_id"] ?? "";
$supplier_id = $_GET["supplier_id"] ?? "";
$sort = $_GET["sort"] ?? "product_name";
$order = $_GET["order"] ?? "ASC";

$sort_options = [
    "product_name" => "Product Name",
    "sku" => "SKU",
    "unit_price" => "Unit Price",
    "quantity" => "Quantity",
    "created_at" => "Date Created"
];

$order_options = [
    "ASC" => "Ascending",
    "DESC" => "Descending"
];

try {
    $sql = "SELECT category_id, category_name FROM categories";
    $stmt = $pdo->query($sql);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $sql = "SELECT supplier_id, supplier_name FROM suppliers";
    $stmt = $pdo->query($sql);
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Product database error: " . $e->getMessage());
    $product_err = "Something went wrong. Please try again later.";
}
if (mb_strlen($search) > 100) {
    $search_err = "Search cannot exceed 100 characters.";
}
if ($category_id !== "") {
    if (filter_var($category_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $category_id_err = "Category ID must be a positive integer.";
    }
}
if ($supplier_id !== "") {
    if (filter_var($supplier_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $supplier_id_err = "Supplier ID must be a positive integer.";
    }
}
if (!array_key_exists($sort, $sort_options)) {
    $sort = "product_name";
}
if (!array_key_exists($order, $order_options)) {
    $order = "ASC";
}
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
    INNER JOIN suppliers s ON p.supplier_id = s.supplier_id";
$conditions = [];
$params = [];
if ($search !== ""  && $search_err === "") {
    $conditions[] = "(p.product_name LIKE :name_search OR p.sku LIKE :sku_search)";
    $search_term = "%" . $search . "%";
    $params[":name_search"] = $search_term;
    $params[":sku_search"] = $search_term;
}
if ($category_id !== ""  && $category_id_err === "") {
    $conditions[] = "p.category_id = :category_id";
    $params[":category_id"] = $category_id;
}
if ($supplier_id !== ""  && $supplier_id_err === "") {
    $conditions[] = "p.supplier_id = :supplier_id";
    $params[":supplier_id"] = $supplier_id;
}
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY " . $sort . " " . $order;
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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
        <?php display_flash_message('product'); ?>
        <a href="create.php" class="btn btn-primary">Add Product</a>
    </div>
    <?php if (!empty($product_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($product_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <form method="GET" action="index.php" class="mb-3">
                <div class="mb-3">
                    <label for="search" class="form-label">Search Products</label>
                    <div class="input-group" mb-3>
                        <input type="text" class="form-control <?php echo (!empty($search_err)) ? 'is-invalid' : ''; ?>" name="search" maxlength="100" id="search" placeholder="Search by product name or SKU" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="btn btn-primary" type="submit">
                            Search
                        </button>
                        <span class="invalid-feedback" id="search_err">
                            <?= htmlspecialchars($search_err, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="category_id" class="form-label">Category</label>
                            <select name="category_id" id="category_id" class="form-select <?= !empty($category_id_err) ? 'is-invalid' : '' ?>">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['category_id'] ?>"
                                        <?= ($category_id == $category['category_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="invalid-feedback" id="category_id_err">
                                <?= htmlspecialchars($category_id_err, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="supplier_id" class="form-label">Supplier</label>
                            <select name="supplier_id" id="supplier_id" class="form-select <?= !empty($supplier_id_err) ? 'is-invalid' : '' ?>">
                                <option value="">All Suppliers</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?= $supplier['supplier_id'] ?>"
                                        <?= ($supplier_id == $supplier['supplier_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($supplier['supplier_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="invalid-feedback" id="supplier_id_err">
                                <?= htmlspecialchars($supplier_id_err, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="sort" class="form-label">Sort by</label>
                            <select name="sort" id="sort" class="form-select <?= !empty($sort_err) ? 'is-invalid' : '' ?>">
                                <?php foreach ($sort_options as $value => $label): ?>
                                    <option
                                        value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $sort === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="invalid-feedback" id="sort_err">
                                <?= htmlspecialchars($sort_err, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="order" class="form-label">Order</label>
                            <select name="order" id="order" class="form-select <?= !empty($order_err) ? 'is-invalid' : '' ?>">
                                <?php foreach ($order_options as $value => $label): ?>
                                    <option
                                        value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $order === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="invalid-feedback" id="order_err">
                                <?= htmlspecialchars($order_err, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php" class="btn btn-secondary">Clear</a>
                    <input type="submit" class="btn btn-primary" value="Apply">
                </div>
            </form>
        </div>
    </div>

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
                                <td>
                                    <a href="view.php?id=<?= $product["product_id"] ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($product["product_name"], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($product["sku"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= number_format($product["unit_price"], 2) ?></td>
                                <td><?= htmlspecialchars($product["quantity"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($product["category_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($product["supplier_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($product["created_at"], ENT_QUOTES, 'UTF-8') ?></td>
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