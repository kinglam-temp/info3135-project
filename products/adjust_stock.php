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

$movement_type = $submitted_quantity = $description = "";
$movement_type_err = $quantity_err =  $description_err = $product_err = "";
$current_quantity = $new_quantity = 0;
$movement_types = [
    "stock_in" => "Stock In",
    "stock_out" => "Stock Out",
    "adjustment" => "Adjustment"
];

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
            'product',
            'Product not found.',
            FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    } else {
        $product_fields = [
            "product_name" => "Product Name",
            "sku" => "SKU",
            "unit_price" => "Unit Price",
            "quantity" => "Quantity"
        ];
    }
} catch (PDOException $e) {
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

    $submitted_quantity = trim($_POST["quantity"] ?? "");
    $movement_type = trim($_POST["movement_type"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($submitted_quantity === "") {
        $quantity_err = "Please enter a quantity.";
    } elseif (filter_var($submitted_quantity, FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 4294967295]]) === false) {
        $quantity_err = "Quantity must be a non-negative integer.";
    }
    if ($movement_type === "") {
        $movement_type_err = "Please select a movement type.";
    } elseif (!array_key_exists($movement_type, $movement_types)) {
        $movement_type_err = "Please select a valid movement type.";
    }
    if (mb_strlen($description) > 500) {
        $description_err = "Description cannot exceed 500 characters.";
    }



    if ($quantity_err === "" && $movement_type_err === "" && $description_err === "" && $product_err === "") {
        $submitted_quantity = (int)$submitted_quantity;
        $sql = "SELECT quantity FROM products WHERE product_id = :product_id FOR UPDATE";
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':product_id' => $product_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result) {
                $current_quantity = (int)$result["quantity"];
            } else {
                $pdo->rollBack();
                set_flash_message(
                    'product',
                    'Product no longer exists',
                    FLASH_ERROR
                );
                header("Location: index.php");
                exit;
            }

            if ($movement_type === "stock_in") {
                if ($submitted_quantity <= 0) {
                    $quantity_err = "Stock in quantity must be greater than zero.";
                } elseif ($current_quantity + $submitted_quantity > 4294967295) {
                    $quantity_err = "Stock quantity would exceed the maximum allowed.";
                }
            } elseif ($movement_type === "stock_out") {
                if ($submitted_quantity <= 0) {
                    $quantity_err = "Stock out quantity must be greater than zero.";
                } elseif ($submitted_quantity > $current_quantity) {
                    $quantity_err = "Cannot remove more stock than is currently available.";
                }
            } elseif ($movement_type === "adjustment") {
                if ($submitted_quantity === $current_quantity) {
                    $quantity_err = "New quantity must be different from the current quantity.";
                }
            }

            if ($quantity_err === "") {
                if ($movement_type === "stock_in") {
                    $new_quantity = $current_quantity + $submitted_quantity;
                } elseif ($movement_type === "stock_out") {
                    $new_quantity = $current_quantity - $submitted_quantity;
                } else {
                    $new_quantity = $submitted_quantity; // adjustment
                }
            }
            if ($quantity_err !== "") {
                $pdo->rollBack();
            } else {
                $sql = "UPDATE products SET quantity = :quantity WHERE product_id = :product_id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':product_id' => $product_id,
                    ':quantity' => $new_quantity
                ]);
                $sql = "INSERT INTO stock_movements (product_id, user_id, movement_type, previous_quantity, quantity, description) VALUES (:product_id, :user_id, :movement_type, :previous_quantity, :quantity, :description)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':product_id' => $product_id,
                    ':user_id' => $_SESSION["user_id"],
                    ':movement_type' => $movement_type,
                    ':previous_quantity' => $current_quantity,
                    ':quantity' => $submitted_quantity,
                    ':description' => $description
                ]);
                $pdo->commit();
                set_flash_message(
                    'product',
                    'Product stock successfully adjusted.',
                    FLASH_SUCCESS
                );
                header("Location: index.php");
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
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
        <h1>Adjust Stock</h1>
    </div>
    <?php if (!empty($product_err)): ?>
        <div class="alert alert-danger" id="product_err">
            <?= htmlspecialchars($product_err, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <div class="card mb-4">
        <div class="card-header">
            Product Information
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <?php foreach ($product_fields as $label): ?>
                                <th><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php foreach ($product_fields as $field => $label): ?>
                                <td><?= htmlspecialchars($product[$field], ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-header">
            Stock Adjustment
        </div>
        <div class="card-body">
            <form action="adjust_stock.php?id=<?= (int)$product_id ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="movement_type">Stock Movement Type</label>
                    <select name="movement_type" id="movement_type" required class="form-select <?= !empty($movement_type_err) ? 'is-invalid' : '' ?>">
                        <option value="" disabled <?= $movement_type === "" ? 'selected' : '' ?>>
                            Select movement type
                        </option>
                        <?php foreach ($movement_types as $value => $label): ?>
                            <option
                                value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                <?= $movement_type === $value ? 'selected' : '' ?>>
                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="invalid-feedback" id="movement_type_err">
                        <?= htmlspecialchars($movement_type_err, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label for="quantity">Quantity</label>
                        <input type="number" name="quantity" id="quantity" step="1" min="0" max="4294967295" required class="form-control <?php echo (!empty($quantity_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($submitted_quantity); ?>">
                        <span class="invalid-feedback" id="quantity_err">
                            <?= htmlspecialchars($quantity_err, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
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
                    <input type="submit" class="btn btn-primary" value="Adjust Stock">
                </div>
            </form>
        </div>
    </div>
</main>
<script src="../js/description-counter.js" defer></script>
<?php require_once "../includes/footer.php"; ?>