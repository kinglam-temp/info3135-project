<aside class="col-md-2">
    <nav class="nav flex-column">
        <a href="../pages/index.php">Dashboard</a>
        <a href="../products/index.php">Products</a>
        <a href="../categories/index.php">Categories</a>
        <a href="../suppliers/index.php">Suppliers</a>
        <a href="../stock_movements/index.php">Stock Movements</a>
        <?php if ($_SESSION["role_name"] === "Admin"): ?>
            <a class="nav-link" href="../users/index.php">Users</a>
        <?php endif; ?>
    </nav>
</aside>
