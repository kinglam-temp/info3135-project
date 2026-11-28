<?php
require_once "../includes/auth_check.php";
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
require_once "../config/db_connect.php";

$category_name = $description = "";
$category_name_err = $description_err = $category_err = "";
$category_success = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $category_name = trim($_POST["category_name"]);
    if (empty(trim($_POST["category_name"]))){
        $category_name_err = "Please enter a category name.";
    } else if (!preg_match("/^[\p{L}\p{N}\s&'-]+$/u", $category_name)){
        $category_name_err = "Category name contains invalid characters.";
    } else {
        $sql = "SELECT category_name FROM categories WHERE category_name = :category_name";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':category_name' => $category_name]);

            if ($stmt->fetchColumn()) {
                $category_name_err = "This category name already exists.";
            } else {
                $category_name = trim($_POST["category_name"]);
            }
        } catch (PDOException $e) {
            error_log("Category database error: " . $e->getMessage());
            $category_err = "Something went wrong. Please try again later.";
        }
    }

    $description = trim($_POST["description"]);

    if(empty($category_name_err) && empty($description_err) && empty($category_err)){
        $sql = "INSERT INTO categories (category_name, description) VALUES (:category_name, :description)";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':category_name' => $category_name,
                ':description' => $description
            ]);
            $category_name = $description = "";
            $category_success = "Category Added";
        } catch (PDOException $e) {
            error_log("Category database error: " . $e->getMessage());
            $category_err = "Something went wrong. Please try again later.";
        }
    }
}

?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Add Categories</h1>
    </div>

    <?php 
        if(!empty($category_err)){
            echo '<div class="alert alert-danger">' . $category_err . '</div>';
        }        
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Category Name</label>
                <input type="text" name="category_name" class="form-control <?php echo (!empty($category_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($category_name); ?>">
                <span class="invalid-feedback"><?php echo $category_name_err; ?></span>
            </div>    
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control <?php echo (!empty($description_err)) ? 'is-invalid' : ''; ?>"><?php echo htmlspecialchars($description); ?></textarea>
                <span class="invalid-feedback"><?php echo $description_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit">
            </div>
            <p><?php echo $category_success;?></p>
        </form>
</main>

<?php require_once "../includes/footer.php"; ?>