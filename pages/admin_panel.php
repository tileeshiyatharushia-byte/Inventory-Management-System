
<?php

require_once "../includes/role_check.php";

// Only Admin users can access this page
requireRole(["admin"]);

require_once "../config/db.php";

// Get admin dashboard statistics
function getAdminTotal($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)$row["total"];
    }

    return 0;
}

$totalUsers = getAdminTotal($conn, "users");
$totalProducts = getAdminTotal($conn, "products");
$totalOrders = getAdminTotal($conn, "orders");
$totalCustomers = getAdminTotal($conn, "customers");

$userName = $_SESSION["full_name"] ?? "Admin";

require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Admin Control Center</h2>
        <p>
            Welcome, <strong><?php echo htmlspecialchars($userName); ?></strong>!
            Manage and monitor your inventory management system from here.
        </p>
    </section>

    <section class="stats-section">
        <h2>System Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Users</h3>
                <p><?php echo $totalUsers; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Products</h3>
                <p><?php echo $totalProducts; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Orders</h3>
                <p><?php echo $totalOrders; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Customers</h3>
                <p><?php echo $totalCustomers; ?></p>
            </div>

        </div>
    </section>

    <section class="analytics-section">
        <h2>Administration</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Product Management</h3>
                <p>Manage system products and stock details.</p>
                <a href="inventory.php">Open Inventory</a>
            </div>

            <div class="stat-card">
                <h3>Category Management</h3>
                <p>Create and manage product categories.</p>
                <a href="categories.php">Manage Categories</a>
            </div>

            <div class="stat-card">
                <h3>Supplier Management</h3>
                <p>Manage supplier information.</p>
                <a href="suppliers.php">Manage Suppliers</a>
            </div>

            <div class="stat-card">
                <h3>Customer Management</h3>
                <p>View and manage customer records.</p>
                <a href="customers.php">Manage Customers</a>
            </div>

            <div class="stat-card">
                <h3>Order Management</h3>
                <p>Monitor and manage customer orders.</p>
                <a href="orders.php">Manage Orders</a>
            </div>

            <div class="stat-card">
                <h3>Sales Reports</h3>
                <p>Review business sales and performance.</p>
                <a href="sales_report.php">View Reports</a>
            </div>

            <div class="stat-card">
                <h3>User Notifications</h3>
                <p>View system notifications.</p>
                <a href="notifications.php">View Notifications</a>
            </div>

            <div class="stat-card">
    <h3>Admin Management</h3>
    <p>Create and manage administrator login accounts.</p>
    <a href="manage_admins.php">Manage Admins</a>
</div>

<div class="stat-card">
    <h3>Staff Workspace</h3>
    <p>View the staff dashboard.</p>
    <a href="staff_panel.php">Staff Panel</a>
</div>

        </div>
    </section>

</div>

<?php

require_once "../includes/footer.php";

?>
