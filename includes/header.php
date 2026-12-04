<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Inventory Management System</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="/info3135-project/assets/css/style.css">
</head>
<body>

<header class="d-flex justify-content-between align-items-center p-4">
    <h2>Inventory Management System</h2>

    <div class="d-flex align-items-center gap-2">
    <a href="../users/profile.php" class="text-decoration-none mb-0">
        <?php echo htmlspecialchars($_SESSION["first_name"] . " " . $_SESSION["last_name"]); ?>
    </a>
    <span class="text-secondary">|</span>
    <form action="../auth/logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn btn-outline-secondary">Logout</button>
    </form>
    </div>
</header>
<div class="container-fluid">
    <div class="row">