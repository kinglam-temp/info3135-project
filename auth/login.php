<?php
session_start();
if (isset($_SESSION["user_id"])) {
    header("location: ../index.php");
    exit;
}
require_once "../config/db_connect.php";
require_once "../includes/csrf.php";
require_once "../includes/flash_messages.php";

$email = $password = "";
$email_err = $password_err = $login_err = "";
$password_hash = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!validateCSRF()) {
        $login_err = "Invalid form submission. Please try again.";
    } else {
        $email = trim($_POST["email"]);
        if (empty(trim($_POST["email"]))) {
            $email_err = "Please enter an email.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email_err = "Email must be in correct format";
        }

        if (empty(trim($_POST["password"]))) {
            $password_err = "Please enter a password.";
        } else {
            $password = trim($_POST["password"]);
        }

        if (empty($email_err) && empty($password_err) && empty($login_err)) {
            $sql = "SELECT users.user_id, users.role_id, roles.role_name,
        users.first_name, users.last_name, users.email, users.password_hash
        FROM users
        JOIN roles ON users.role_id = roles.role_id
        WHERE users.email = :email";
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':email' => $email]);
                $user = $stmt->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    regenerateCSRF();
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION["role_name"] = $user["role_name"];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    header("Location: ../pages/index.php");
                    exit;
                } else {
                    $login_err = "Invalid email or password.";
                }
            } catch (PDOException $e) {
                error_log("Login database error: " . $e->getMessage());
                $login_err = "Something went wrong. Please try again later.";
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font: 14px sans-serif;
        }

        .wrapper {
            width: 360px;
            padding: 20px;
        }
    </style>
</head>

<body>
    
    <div class="wrapper">
        <?php display_flash_message('login');?>
        <h2>Login</h2>
        <p>Please fill in your credentials to login.</p>

        <?php
        if (!empty($login_err)) {
            echo '<div class="alert alert-danger">' . $login_err . '</div>';
        }
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email); ?>">
                <span class="invalid-feedback"><?php echo $email_err; ?></span>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                <span class="invalid-feedback"><?php echo $password_err; ?></span>
            </div>
            <div class="form-group">
                <input type="submit" class="btn btn-primary" value="Login">
            </div>
            <p>Don't have an account? <a href="register.php">Sign up now</a>.</p>
        </form>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</html>