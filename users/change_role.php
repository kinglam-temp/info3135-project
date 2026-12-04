<?php
require_once "../includes/auth_check.php";
require_once "../includes/csrf.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin"], true)) {
    set_flash_message(
        'user',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: index.php");
    exit;
}
$current_user = $_SESSION["user_id"];
$current_role = $_SESSION["role_name"];
$users = $roles = [];
$user_id = $role_id = "";
$user_err = $role_err = $db_err =  "";
$role_name = "Staff";
try {
    $sql = "SELECT u.user_id, u.first_name, u.last_name, r.role_name
        FROM users u
        INNER JOIN roles r ON u.role_id = r.role_id";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $sql = "SELECT role_id, role_name FROM roles ORDER BY role_id ASC";
    $stmt = $pdo->query($sql);
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User database error: " . $e->getMessage());
    $db_err = "Something went wrong. Please try again later.";
}
$admin_role_id = null;

foreach ($roles as $role) {
    if ($role["role_name"] === "Admin") {
        $admin_role_id = $role["role_id"];
        break;
    }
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
    $role_id = $_POST["role_id"] ?? "";
    $user_id = $_POST["user_id"] ?? "";

    if ($user_id === "") {
        $user_err = "Please enter an user.";
    } elseif (filter_var($user_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $user_err = "User ID must be a positive integer.";
    }
    if ($role_id === "") {
        $role_err = "Please enter a role.";
    } elseif (filter_var($role_id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 4294967295]]) === false) {
        $role_err = "Role ID must be a positive integer.";
    }
    $target_user = null;

    if ($user_err === "") {
        $sql = "SELECT user_id, role_id FROM users WHERE user_id = :user_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':user_id' => $user_id]);
            $target_user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($target_user === false) {
                $user_err = "Please select a valid user.";
            }
        } catch (PDOException $e) {
            error_log("User database error: " . $e->getMessage());
            $db_err = "Something went wrong. Please try again later.";
        }
    }
    if (!empty($role_id)) {
        $sql = "SELECT role_id FROM roles WHERE role_id = :role_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':role_id' => $role_id]);
            if (!$stmt->fetchColumn()) {
                $role_err = "Please select a valid role.";
            }
        } catch (PDOException $e) {
            error_log("Role database error: " . $e->getMessage());
            $db_err = "Fetching roles failed. Please try again later.";
        }
    }
    if ($user_err === "" && $role_err === "" && $user_id == $current_user && $role_id != $admin_role_id) {
        $role_err = "Cannot demote your own role as Admin.";
    }
    $admin_count = null;
    if ($user_err === "" && $role_err === "" && $target_user !== null && $target_user["role_id"] == $admin_role_id && $role_id != $admin_role_id) {
        $sql = "SELECT COUNT(*) FROM users WHERE role_id = :admin_role_id";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':admin_role_id' => $admin_role_id]);
            $admin_count = $stmt->fetchColumn();
            if ((int)$admin_count === 1) {
                $role_err = "Cannot demote admin as there would be no admins left.";
            }
        } catch (PDOException $e) {
            error_log("Role database error: " . $e->getMessage());
            $db_err = "Fetching roles failed. Please try again later.";
        }
    }

    if ($db_err === "" && $role_err === "" && $user_err === "") {
        if ($target_user["role_id"] == $role_id) {
            $user_err = "The user already has this role.";
        }
        if ($user_err === "") {
            $sql = "UPDATE users SET role_id = :role_id WHERE user_id = :user_id";
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':user_id' => $user_id,
                    ':role_id' => $role_id,
                ]);
                if ($stmt->rowCount() !== 1) {
                    $user_err = "User account could not be found.";
                } else {
                    set_flash_message(
                        'user',
                        'Role change successful.',
                        FLASH_SUCCESS
                    );
                    header("Location: index.php");
                    exit;
                }
            } catch (PDOException $e) {
                error_log("User database error: " . $e->getMessage());
                $db_err = "Something went wrong. Please try again later.";
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>


<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Change User Roles</h1>
    </div>

    <?php if (!empty($db_err)): ?>
        <div class="alert alert-danger" id="_err">
            <?= htmlspecialchars($db_err, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form action="change_role.php" method="post">
        <div class="form-group mb-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
            <label for="user_id" class="form-label">User</label>
            <select name="user_id" id="user_id" class="form-select <?= !empty($user_err) ? 'is-invalid' : '' ?>">
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user['user_id'] ?>"
                        <?= ($user_id == $user['user_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['first_name'] . " " . $user['last_name'] . " (" . $user['role_name'] . ")", ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="invalid-feedback" id="order_err">
                <?= htmlspecialchars($user_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="form-group mb-3">
            <label for="role_id" class="form-label">Role</label>
            <select name="role_id" id="role_id" class="form-select <?= !empty($role_err) ? 'is-invalid' : '' ?>">
                <?php foreach ($roles as $role): ?>
                    <option value="<?= $role['role_id'] ?>"
                        <?= ($role_id == $role['role_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($role['role_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="invalid-feedback" id="role_err">
                <?= htmlspecialchars($role_err, ENT_QUOTES, 'UTF-8') ?>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-secondary">Cancel</a>
            <input type="submit" class="btn btn-primary" value="Save Changes">
        </div>
    </form>
</main>
<?php require_once "../includes/footer.php"; ?>