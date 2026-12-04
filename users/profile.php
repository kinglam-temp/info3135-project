<?php
require_once "../includes/auth_check.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

$user_id = $_SESSION["user_id"];
$user = null;
$user_err = "";

$sql = "SELECT u.user_id, r.role_name, u.first_name, u.last_name, u.email, u.created_at
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.role_id
        WHERE u.user_id = :user_id";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":user_id" => $user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User database error: " . $e->getMessage());
    $user_err = "Something went wrong. Please try again later.";
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>My Profile</h1>
        <?php display_flash_message('user');?>
    </div>
    <?php if (!empty($user_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($user_err) ?>
        </div>
    <?php endif; ?>
    <?php if ($user !== null): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3><?= htmlspecialchars($user["first_name"] . " " . $user["last_name"], ENT_QUOTES, 'UTF-8') ?></h3>
                    <div class="d-flex gap-2">
                        <a href="../pages/index.php"
                            class="btn btn-sm btn-secondary">Back to Dashboard</a>
                        <a href="edit_profile.php"
                            class="btn btn-sm btn-primary">Edit Profile</a>
                        <a href="change_password.php"
                            class="btn btn-sm btn-warning">Change Password</a>
                    </div>
                </div>
                <dl class="row">
                    <dt class="col-sm-4">Role</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($user["role_name"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8') ?></dd>

                    <dt class="col-sm-4">Created At</dt>
                    <dd class="col-sm-8"><?= htmlspecialchars($user["created_at"], ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>
            </div>
        </div>
    <?php else: ?>
        <p>No user profile found.</p>
    <?php endif; ?>
    
</main>
<?php require_once "../includes/footer.php"; ?>