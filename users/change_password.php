<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";
require_once "../includes/password_validation.php";

$user_id = $_SESSION["user_id"];
$user = null;
$current_password = $new_password = $confirm_password = "";
$user_err = $current_password_err = $new_password_err = $confirm_password_err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCSRF()) {
        set_flash_message(
            'user',
            'Your session may have expired or the form submission was invalid. Please try again.',
            FLASH_ERROR
        );
        header("Location: profile.php");
        exit;
    }
    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($current_password === "") {
        $current_password_err = "Please enter your current password.";
    } else {
        $sql = "SELECT password_hash FROM users WHERE user_id = :user_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':user_id' => $user_id]);
            $user = $stmt->fetch();
            if ($user === false) {
                $user_err = "User account could not be found.";
            } elseif (!password_verify($current_password, $user["password_hash"])) {
                $current_password_err = "Current password is incorrect.";
            }
        } catch (PDOException $e) {
            error_log("User database error: " . $e->getMessage());
            $user_err = "Something went wrong. Please try again later.";
        }
    }
    if ($new_password === "") {
        $new_password_err = "Please enter your new password.";
    } else {
        $new_password_err = validate_password($new_password);
    }

    if ($confirm_password === "") {
        $confirm_password_err = "Please confirm your new password.";
    } elseif ($new_password_err === "" && $new_password !== $confirm_password) {
        $confirm_password_err = "Passwords do not match.";
    }
    if ($current_password_err === "" && $new_password_err === "" && $confirm_password_err === "" && $user_err === "") {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        if ($password_hash === false) {
            $user_err = "Unable to update password. Please try again later.";
        } else {
            $sql = "UPDATE users SET password_hash = :password_hash WHERE user_id = :user_id";
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':user_id' => $user_id,
                    ':password_hash' => $password_hash
                ]);
                if ($stmt->rowCount() !== 1) {
                    $user_err = "User account could not be found.";
                } else {
                    set_flash_message(
                        'login',
                        'Password change successful. Please login again.',
                        FLASH_SUCCESS
                    );
                    unset(
                        $_SESSION["user_id"],
                        $_SESSION["role_name"],
                        $_SESSION["first_name"],
                        $_SESSION["last_name"]
                    );
                    session_regenerate_id(true);
                    header("Location: ../auth/login.php");
                    exit;
                }
            } catch (PDOException $e) {
                error_log("User database error: " . $e->getMessage());
                $user_err = "Something went wrong. Please try again later.";
            }
        }
    }
}
require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Change Password</h1>
    </div>
    <?php if (!empty($user_err)): ?>
        <div class="alert alert-danger" id="user_err">
            <?= htmlspecialchars($user_err, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group col-md-3 mb-3">
            <label for="current_password">Current Password</label>
            <input type="password" name="current_password" id="current_password" autocomplete="current-password" required class="form-control <?php echo (!empty($current_password_err)) ? 'is-invalid' : ''; ?>">
            <span class="invalid-feedback"><?php echo $current_password_err; ?></span>
        </div>
        <div class="form-group col-md-3 mb-3">
            <label for="new_password">New Password</label>
            <input type="password" name="new_password" id="new_password" autocomplete="new-password" required class="form-control <?php echo (!empty($new_password_err)) ? 'is-invalid' : ''; ?>">
            <span class="invalid-feedback"><?php echo $new_password_err; ?></span>
        </div>
        <div class="form-group col-md-3 mb-3">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" name="confirm_password" id="confirm_password" autocomplete="new-password" required class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>">
            <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
        </div>
        <div class="d-flex gap-2">
            <a href="profile.php" class="btn btn-secondary">Cancel</a>
            <input type="submit" class="btn btn-primary" value="Save Changes">
        </div>
    </form>
</main>


<?php require_once "../includes/footer.php"; ?>