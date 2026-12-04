<aside class="col-md-2">
    <nav class="nav nav-pills flex-column gap-1">
        <a class="nav-link" href="../pages/index.php">Dashboard</a>
        <a class="nav-link" href="../products/index.php">Products</a>
        <a class="nav-link" href="../categories/index.php">Categories</a>
        <a class="nav-link" href="../suppliers/index.php">Suppliers</a>
        <a class="nav-link" href="../stock_movements/index.php">Stock Movements</a>
        <?php if ($_SESSION["role_name"] === "Admin"): ?>
            <hr class="my-2">
            <span class="text-muted small px-3">Administration</span>
            <a class="nav-link" href="../users/index.php">Users</a>
        <?php endif; ?>
    </nav>
</aside>
