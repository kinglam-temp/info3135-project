<?php require_once '../includes/auth_check.php';?>
<?php require_once '../includes/header.php'; ?>
<?php require_once '../includes/sidebar.php'; ?>
<main class="col-md-10">
    <h1 class="mb-4">Dashboard</h1>

    <!-- Statistics -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Products</h5>
                    <p class="card-text fs-3">0</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Low Stock</h5>
                    <p class="card-text fs-3">0</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Total Suppliers</h5>
                    <p class="card-text fs-3">0</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard sections -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    Low Stock Products
                </div>
                <div class="card-body">
                    <p class="text-muted">Low stock products will appear here.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    Recent Stock Movements
                </div>
                <div class="card-body">
                    <p class="text-muted">Recent stock movements will appear here.</p>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once '../includes/footer.php'; ?>