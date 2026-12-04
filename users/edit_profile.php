<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

$user_id = $_SESSION["user_id"];
$user = null;
$first_name = $last_name = $email = "";
$first_name_err = $last_name_err = $email_err = $user_err = "";

try {
    $sql = "SELECT user_id, first_name, last_name, email FROM users where user_id = :user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            set_flash_message(
            'user',
            'User not found.',
            FLASH_ERROR
            );
            header("Location: profile.php");
            exit;
        } else {
            $first_name = $user["first_name"];
            $last_name = $user["last_name"];
            $email = $user["email"];
        }
    } catch (PDOException $e) {
    error_log("User database error: " . $e->getMessage());
    $user_err = "Something went wrong. Please try again later.";
}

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

    if ($email === "") {
        $email_err = "Please enter an email.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_err = "Email must be in correct format";
    } elseif (strlen($email) > 255) {
        $email_err = "Email cannot exceed 255 characters.";
    } else {
        $sql = "SELECT user_id FROM users WHERE email = :email AND user_id != :user_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':email' => $email
            ]);
            if ($stmt->fetchColumn()) {
                $email_err = "This email is already registered.";
            }
        } catch (PDOException $e) {
            error_log("User database error: " . $e->getMessage());
            $user_err = "Something went wrong. Please try again later.";
        }
    }
    if ($first_name_err === "" && $last_name_err === "" && $email_err === "" && $user_err === "") {
        $sql = "UPDATE users
        SET first_name = :first_name,
        last_name = :last_name,
        email = :email
        WHERE user_id = :user_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $user_id,
                ':first_name' => $first_name,
                ':last_name' => $last_name,
                ':email' => $email
            ]);
            $_SESSION["first_name"] = $first_name;
            $_SESSION["last_name"] = $last_name;
            set_flash_message(
                'user',
                'Profile change successful.',
                FLASH_SUCCESS
            );
            header("Location: ../users/profile.php");
            exit;
        } catch (PDOException $e) {
            error_log("User database error: " . $e->getMessage());
            $user_err = "Something went wrong. Please try again later.";
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Edit Profile</h1>
    </div>
    <?php if (!empty($user_err)): ?>
        <div class="alert alert-danger" id="user_err">
            <?= htmlspecialchars($user_err, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" name="first_name" id="first_name" maxlength="50" class="form-control <?php echo (!empty($first_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="first_name_err">
                <?= htmlspecialchars($first_name_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" name="last_name" id="last_name" maxlength="50" class="form-control <?php echo (!empty($last_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($last_name, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="last_name_err">
                <?= htmlspecialchars($last_name_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" maxlength="255" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="invalid-feedback" id="email_err">
                <?= htmlspecialchars($email_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="profile.php" class="btn btn-secondary">Cancel</a>
            <input type="submit" class="btn btn-primary" value="Save Changes">
        </div>
    </form>
</main>