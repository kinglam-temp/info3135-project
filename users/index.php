<?php
require_once "../includes/auth_check.php";
require_once "../config/db_connect.php";
require_once "../includes/flash_messages.php";

if (!in_array($_SESSION["role_name"], ["Admin"], true)) { // only admins should be able to see a list of users
    set_flash_message(
        'user',
        'You do not have permission to perform this action.',
        FLASH_ERROR
    );
    header("Location: ../pages/index.php");
    exit;
}

$users = [];
$user_err = "";

$sql = "SELECT u.user_id, r.role_name, u.first_name, u.last_name, u.email, u.created_at
        FROM users u 
        INNER JOIN roles r ON u.role_id = r.role_id
        ORDER BY u.last_name ASC, u.first_name ASC";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User database error: " . $e->getMessage());
    $user_err = "Something went wrong. Please try again later.";
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<main class="col-md-10">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Users</h1>
        <?php display_flash_message('user');?>
    </div>
    <?php if (!empty($user_err)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($user_err) ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Email</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user["first_name"] . " " . $user["last_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($user["role_name"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($user["email"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($user["created_at"], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="change_role.php?id=<?= $user["user_id"] ?>"
                                            class="btn btn-sm btn-warning">Change Role</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($user_err) && empty($users)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">
                                    No users found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php require_once "../includes/footer.php"; ?>