<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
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

$categories = $suppliers = [];
$product_name = $sku = $unit_price = $category_id = $supplier_id = $description = "";
$product_name_err = $sku_err = $unit_price_err = $category_id_err = $supplier_id_err = $description_err = $product_err = "";

try {
    $sql = "SELECT category_id, category_name FROM categories";
    $stmt = $pdo->query($sql);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $sql = "SELECT supplier_id, supplier_name FROM suppliers";
    $stmt = $pdo->query($sql);
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("product database error: " . $e->getMessage());
    $product_err = "Something went wrong. Please try again later.";
}

if ($product_id === false) {
    set_flash_message(
        'product',
        'Invalid product ID.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$sql = "SELECT * FROM products WHERE product_id = :product_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':product_id' => $product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        set_flash_message(
            'Product',
            'Product not found.',
            FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    } else {
        $product_name = $product["product_name"];
        $sku = $product["sku"];
        $unit_price = $product["unit_price"];
        $category_id = $product["category_id"];
        $supplier_id = $product["supplier_id"];
        $description = $product["description"];
    }
    
} catch (PDOException $e){
    error_log("Product database error: " . $e->getMessage());
    set_flash_message(
        'product',
        'Product database error.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCSRF()) {
        set_flash_message(
        'product',
        'Your session may have expired or the form submission was invalid. Please try again.',
        FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    }

    $product_name = trim($_POST["product_name"] ?? "");
    $sku = trim($_POST["sku"] ?? "");
    $unit_price = trim($_POST["unit_price"] ?? "");
    $category_id = trim($_POST["category_id"] ?? "");
    $supplier_id = trim($_POST["supplier_id"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (empty(trim($product_name))) {
        $product_name_err = "Please enter a product name.";
    } elseif (!preg_match("/^[\p{L}\p{N}\s&'-]+$/u", $product_name)) {
        $product_name_err = "Product name contains invalid characters.";
    } elseif (mb_strlen($product_name) > 150) {
        $product_name_err = "Product name cannot exceed 150 characters.";
    }
    if (empty(trim($sku))) {
        $sku_err = "Please enter a product SKU.";
    } elseif (!preg_match("/^[A-Za-z0-9_-]+$/", $sku)) {
        $sku_err = "Product SKU contains invalid characters.";
    } elseif (mb_strlen($sku) > 100) {
        $sku_err = "Product SKU cannot exceed 100 characters.";
    }
    if (empty($sku_err)) {
        $sql = "SELECT sku FROM products WHERE sku = :sku AND product_id != :product_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':sku' => $sku,
            ':product_id' => $product_id]);
            if ($stmt->fetchColumn()) {
                $sku_err = "This product SKU already exists.";
            }
        } catch (PDOException $e) {
            error_log("Product database error: " . $e->getMessage());
            $product_err = "Something went wrong. Please try again later.";
        }
    }
    if ($unit_price === "") {
        $unit_price_err = "Please enter a unit price.";
    } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $unit_price)) {
        $unit_price_err = "Please enter a valid price with up to two decimal places.";
    }

    if ($category_id === "") {
        $category_id_err = "Category can't be empty.";
    } elseif (filter_var($category_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $category_id_err = "Category ID must be a positive integer.";
    }
    if (!empty($category_id)) {
        $sql = "SELECT category_id FROM categories WHERE category_id = :category_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':category_id' => $category_id]);
            if (!$stmt->fetchColumn()) {
                $category_id_err = "Please select a valid category.";
            }
        } catch (PDOException $e) {
            error_log("Product database error: " . $e->getMessage());
            $category_id_err = "Fetching categories failed. Please try again later.";
        }
    }

    if ($supplier_id === "") {
        $supplier_id_err = "Supplier can't be empty.";
    } elseif (filter_var($supplier_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $supplier_id_err = "Supplier ID must be a positive integer.";
    }
    if (!empty($supplier_id)) {
        $sql = "SELECT supplier_id FROM suppliers WHERE supplier_id = :supplier_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':supplier_id' => $supplier_id]);
            if (!$stmt->fetchColumn()) {
                $supplier_id_err = "Please select a valid supplier.";
            }
        } catch (PDOException $e) {
            error_log("Product database error: " . $e->getMessage());
            $supplier_id_err = "Fetching suppliers failed. Please try again later.";
        }
    }

    if (mb_strlen($description) > 500) {
        $description_err = "Description cannot exceed 500 characters.";
    }

if (empty($product_name_err) && empty($sku_err) && empty($unit_price_err) && empty($category_id_err) && empty($supplier_id_err) && empty($description_err) && empty($product_err)) {
        $sql = "UPDATE products 
        SET product_name = :product_name,
        sku = :sku,
        unit_price = :unit_price,
        category_id = :category_id,
        supplier_id = :supplier_id, 
        description = :description
        WHERE product_id = :product_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':product_id' => $product_id,
            ':product_name' => $product_name,
            ':sku' => $sku,
            ':unit_price' => $unit_price,
            ':category_id' => $category_id,
            ':supplier_id' => $supplier_id,
            ':description' => $description
            ]);
            if ($stmt->rowCount() > 0) {
                set_flash_message(
                'product',
                'Product successfully edited',
                FLASH_SUCCESS
                );
                header("Location: index.php");
                exit;
            } else {
                $product_info = "No changes were made.";
            }
        } catch (PDOException $e) {
            error_log("Product database error: " . $e->getMessage());
            $product_err = "Something went wrong. Please try again later.";
        }
    }
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Edit Product</h1>
    </div>

    <?php if (!empty($product_err)): ?>
        <div class="alert alert-danger" id="product_err">
            <?= htmlspecialchars($product_err, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($product_info)): ?>
    <div class="alert alert-info" id="product_info">
        <?= htmlspecialchars($product_info, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form action="edit.php?id=<?= (int)$product_id ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="product_name">Product Name</label>
            <input type="text" name="product_name" id="product_name" maxlength="150" required class="form-control <?php echo (!empty($product_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($product_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="product_name_err">
                <?= htmlspecialchars($product_name_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="sku">SKU</label>
            <input type="text" name="sku" id="sku" maxlength="100" pattern="[A-Za-z0-9_-]+" required class="form-control <?php echo (!empty($sku_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($sku, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="sku_err">
                <?= htmlspecialchars($sku_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <label for="unit_price">Unit Price</label>
                    <input type="number" name="unit_price" id="unit_price" step="0.01" min="0.00" max="99999999.99" required class="form-control <?php echo (!empty($unit_price_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($unit_price, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="invalid-feedback" id="unit_price_err">
                        <?= htmlspecialchars($unit_price_err, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label for="category_id">Category</label>
            <select name="category_id" id="category_id" required class="form-select <?= !empty($category_id_err) ? 'is-invalid' : '' ?>">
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
        <div class="form-group">
            <label for="supplier_id">Supplier</label>
            <select name="supplier_id" id="supplier_id" required class="form-select <?= !empty($supplier_id_err) ? 'is-invalid' : '' ?>">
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
        <div class="form-group">
            <label for="description">Description</label>
            <textarea name="description" id="description" maxlength="500" class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>"><?php echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8'); ?></textarea>
            <span id="characterCount"></span>
            <span class="invalid-feedback" id="description_err">
                <?= htmlspecialchars($description_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="d-flex justify-content-between">
            <a href="index.php" class="btn btn-secondary">Cancel</a>
            <input type="submit" class="btn btn-primary" value="Save Changes">
        </div>
    </form>
</main>
<script src="../js/description-counter.js" defer></script>
<?php require_once "../includes/footer.php"; ?>