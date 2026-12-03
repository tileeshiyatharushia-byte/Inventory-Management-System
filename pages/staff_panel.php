
<?php

require_once "../includes/role_check.php";

// Only Staff users can access this page
requireRole(["staff"]);

require_once "../config/db.php";

// Get staff dashboard statistics
function getStaffTotal($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)$row["total"];
    }

    return 0;
}

$totalProducts = getStaffTotal($conn, "products");
$totalOrders = getStaffTotal($conn, "orders");
$totalCustomers = getStaffTotal($conn, "customers");

// Get staff information
$userName = $_SESSION["full_name"] ?? "Staff";

require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Staff Workspace</h2>
        <p>
            Welcome, <strong><?php echo htmlspecialchars($userName); ?></strong>!
            Manage your daily inventory and order operations from here.
        </p>
    </section>

    <section class="stats-section">
        <h2>Work Overview</h2>

        <div class="stats-container">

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
        <h2>Daily Operations</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Product Management</h3>
                <p>View, add, edit and manage products.</p>
                <a href="inventory.php">Manage Products</a>
            </div>

            <div class="stat-card">
                <h3>Customer Management</h3>
                <p>View and manage customer information.</p>
                <a href="customers.php">Manage Customers</a>
            </div>

            <div class="stat-card">
                <h3>Order Management</h3>
                <p>View and process customer orders.</p>
                <a href="orders.php">Manage Orders</a>
            </div>

            <div class="stat-card">
                <h3>Inventory Management</h3>
                <p>Monitor stock levels and stock movements.</p>
                <a href="inventory.php">Manage Inventory</a>
            </div>

            <div class="stat-card">
                <h3>Sales Reports</h3>
                <p>Review available sales information.</p>
                <a href="sales_report.php">View Reports</a>
            </div>

            <div class="stat-card">
                <h3>Notifications</h3>
                <p>Check your system notifications.</p>
                <a href="notifications.php">View Notifications</a>
            </div>

        </div>
    </section>

</div>

<?php

require_once "../includes/footer.php";

?>
