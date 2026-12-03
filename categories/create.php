<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin", "Staff"], true)) {
    set_flash_message(
        'category',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}

$category_name = $description = "";
$category_name_err = $description_err = $category_err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCSRF()) {
        set_flash_message(
        'category',
        'Your session may have expired or the form submission was invalid. Please try again.',
        FLASH_ERROR
        );
        header("Location: index.php");
        exit;
    }
    $category_name = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (empty(trim($category_name))) {
        $category_name_err = "Please enter a category name.";
    } elseif (!preg_match("/^[\p{L}\p{N}\s&'-]+$/u", $category_name)) {
        $category_name_err = "Category name contains invalid characters.";
    } elseif (mb_strlen($category_name) > 100) {
        $category_name_err = "Category name cannot exceed 100 characters.";
    }
    if (empty($category_name_err)) {
        $sql = "SELECT category_name FROM categories WHERE category_name = :category_name";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':category_name' => $category_name]);
            if ($stmt->fetchColumn()) {
                $category_name_err = "This category name already exists.";
            }
        } catch (PDOException $e) {
            error_log("Category database error: " . $e->getMessage());
            $category_err = "Something went wrong. Please try again later.";
        }
    }
    if (mb_strlen($description) > 500) {
    $description_err = "Description cannot exceed 500 characters.";
    }

    if (empty($category_name_err) && empty($description_err) && empty($category_err)) {
        $sql = "INSERT INTO categories (category_name, description) VALUES (:category_name, :description)";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':category_name' => $category_name,
                ':description' => $description
            ]);
            set_flash_message(
                'category',
                'Category successfully created',
                FLASH_SUCCESS
            );
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            error_log("Category database error: " . $e->getMessage());
            $category_err = "Something went wrong. Please try again later.";
        }
    }
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Add Category</h1>
    </div>

    <?php if (!empty($category_err)): ?>
    <div class="alert alert-danger" id="category_err">
        <?= htmlspecialchars($category_err, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="category_name">Category Name</label>
            <input type="text" name="category_name" id="category_name" maxlength="100" required class="form-control <?php echo (!empty($category_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($category_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="category_name_err">
                <?= htmlspecialchars($category_name_err, ENT_QUOTES, 'UTF-8') ?>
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
            <input type="submit" class="btn btn-primary" value="Add Category">
        </div>
    </form>
</main>
<script src="../js/description-counter.js" defer></script>
<?php require_once "../includes/footer.php"; ?>