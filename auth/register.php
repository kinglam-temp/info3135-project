<?php
require_once "../config/db_connect.php";
require_once "../includes/password_validation.php";

$first_name = $last_name = $email = $password = $confirm_password = "";
$first_name_err = $last_name_err = $email_err = $password_err = $confirm_password_err = "";
$register_err = "";
$role_id = ""; 

if($_SERVER["REQUEST_METHOD"] == "POST"){

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $email = trim($_POST["email"] ?? "");

    if ($first_name === "") {
    $first_name_err = "Please enter your first name.";
    } elseif (strlen($first_name) > 50) {
        $first_name_err = "First name cannot exceed 50 characters.";
    }
    if ($last_name === "") {
    $last_name_err = "Please enter your last name.";
    } elseif (strlen($last_name) > 50) {
        $last_name_err = "Last name cannot exceed 50 characters.";
    }

    if ($email === ""){
        $email_err = "Please enter an email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $email_err = "Email must be in correct format";
    } elseif (strlen($email) > 255) {
        $email_err = "Email cannot exceed 255 characters.";
    } else {
        $sql = "SELECT user_id FROM users WHERE email = :email";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':email' => $email]);

            if ($stmt->fetchColumn()) {
                $email_err = "This email is already registered.";
            }


        } catch (PDOException $e) {
            error_log("Registration database error: " . $e->getMessage());
            $register_err = "Something went wrong. Please try again later.";
        }
    }

    $password = $_POST["password"] ?? "";
    $password_err = validate_password($password);
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($confirm_password === "") {
        $confirm_password_err = "Please confirm password.";
    } elseif (empty($password_err) && $password !== $confirm_password) {
        $confirm_password_err = "Passwords do not match.";
    }

    if(empty($first_name_err) && empty($last_name_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err) && empty($register_err)){
        $sql = "SELECT role_id FROM roles WHERE role_name = :role_name";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':role_name' => 'Staff']); // hard coded to Staff role
            $role_id = $stmt->fetchColumn();
            if ($role_id !== false) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (role_id, first_name, last_name, email, password_hash) VALUES (:role_id, :first_name, :last_name, :email, :password_hash)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':role_id' => $role_id, 
                ':first_name' => $first_name, 
                ':last_name' => $last_name, 
                ':email' => $email, 
                ':password_hash' => $password_hash]);
                $first_name = $last_name = $email = "";
                $password = $confirm_password = "";
                header("Location: login.php");
                exit;
            } else {
                $register_err = "Unable to assign default user role.";
            }
        } catch (PDOException $e) {
            error_log("Registration database error: " . $e->getMessage());
            $register_err = "Something went wrong. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body{ font: 14px sans-serif; }
        .wrapper{ width: 360px; padding: 20px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2>Sign Up</h2>
        <p>Please fill this form to create an account.</p>
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>First Name</label>
                <input type="text" name="first_name" maxlength="50" class="form-control <?php echo (!empty($first_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($first_name); ?>">
                <span class="invalid-feedback"><?php echo $first_name_err; ?></span>
            </div>
            <div class="form-group">
                <label>Last Name</label>
                <input type="text" name="last_name" maxlength="50" class="form-control <?php echo (!empty($last_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($last_name); ?>">
                <span class="invalid-feedback"><?php echo $last_name_err; ?></span>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" maxlength="50" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>">
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>    
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Submit">
                <input type="reset" class="btn btn-secondary ml-2" value="Reset">
            </div>
            <p>Already have an account? <a href="login.php">Login here</a>.</p>
            <p class="text-danger"><?php echo $register_err; ?></p>
        </form>
    </div>    
</body>
</html>

