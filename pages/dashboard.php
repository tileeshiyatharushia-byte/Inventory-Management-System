
<?php

require_once "../includes/auth.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/db.php";

// Get dashboard statistics
function getTotal($conn, $table) {
    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)$row["total"];
    }

    return 0;
}

$totalProducts = getTotal($conn, "products");
$totalOrders = getTotal($conn, "orders");
$totalCustomers = getTotal($conn, "customers");

// Get total completed sales
$totalSalesResult = $conn->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status = 'completed'
");

$totalSales = 0;

if ($totalSalesResult) {
    $totalSales = (float)$totalSalesResult->fetch_assoc()["total_sales"];
}

// Get order status analytics
$orderStatusResult = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM orders
    GROUP BY status
");

$orderStatuses = [];
$orderCounts = [];

if ($orderStatusResult) {
    while ($row = $orderStatusResult->fetch_assoc()) {
        $orderStatuses[] = ucfirst($row["status"]);
        $orderCounts[] = (int)$row["total"];
    }
}

// Get monthly sales analytics
$monthlySales = $conn->query("
    SELECT
        DATE_FORMAT(order_date, '%Y-%m') AS month,
        SUM(total_amount) AS total_sales
    FROM orders
    WHERE status = 'completed'
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY month ASC
");

$months = [];
$salesAmounts = [];

if ($monthlySales) {
    while ($row = $monthlySales->fetch_assoc()) {
        $months[] = $row["month"];
        $salesAmounts[] = (float)$row["total_sales"];
    }
}

// Get recent orders
$recentOrders = $conn->query("
    SELECT *
    FROM orders
    ORDER BY order_id DESC
    LIMIT 5
");

// Get low stock products
$lowStockProducts = $conn->query("
    SELECT *
    FROM products
    WHERE quantity <= low_stock_threshold
    ORDER BY quantity ASC
    LIMIT 5
");

// Get user information
$userRole = $_SESSION["role"];
$userId = (int)$_SESSION["user_id"];
$userName = $_SESSION["full_name"];

// Get unread notifications count
$unreadCount = 0;

$unreadStmt = $conn->prepare("
    SELECT COUNT(*) AS unread_count
    FROM notifications
    WHERE user_id = ? AND is_read = 0
");

if ($unreadStmt) {
    $unreadStmt->bind_param("i", $userId);
    $unreadStmt->execute();

    $unreadResult = $unreadStmt->get_result();
    $unreadData = $unreadResult->fetch_assoc();

    $unreadCount = (int)$unreadData["unread_count"];

    $unreadStmt->close();
}

// Load shared header
require_once "../includes/header.php";

?>

<script src="../assets/js/chart.umd.min.js"></script>

<div class="dashboard-container">

    <!-- Welcome Section -->
    <section class="welcome-section">

        <h2>
            Welcome, <?php echo htmlspecialchars($userName); ?>!
        </h2>

        <p>
            You are logged in as
            <strong>
                <?php echo htmlspecialchars(ucfirst($userRole)); ?>
            </strong>.
        </p>

    </section>

    <!-- Dashboard Statistics -->
    <section class="stats-section">

        <h2>Dashboard Overview</h2>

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

            <div class="stat-card">
                <h3>Total Sales</h3>
                <p>
                    Rs. <?php echo number_format($totalSales, 2); ?>
                </p>
            </div>

        </div>

    </section>

    <!-- Analytics Charts -->
    <section class="analytics-section">

        <h2>Business Analytics</h2>

        <div class="charts-container">

            <div class="chart-card">

                <h3>Monthly Sales Analytics</h3>

                <canvas id="monthlySalesChart"></canvas>

            </div>

            <div class="chart-card">

                <h3>Order Status Analytics</h3>

                <canvas id="orderStatusChart"></canvas>

            </div>

        </div>

    </section>

    <!-- Notification Summary -->
    <section class="notification-summary">

        <h2>Notifications</h2>

        <p>
            You have
            <strong><?php echo $unreadCount; ?></strong>
            unread notifications.
        </p>

        <a href="notifications.php">
            View Notifications
        </a>

    </section>

    <!-- Recent Orders -->
    <section class="dashboard-table-section">

        <h2>Recent Orders</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer ID</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>

                        <?php while ($order = $recentOrders->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo htmlspecialchars($order["order_id"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($order["customer_id"]); ?>
                                </td>

                                <td>
                                    Rs.
                                    <?php echo number_format((float)$order["total_amount"], 2); ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars($order["status"]); ?>">
                                        <?php echo htmlspecialchars(ucfirst($order["status"])); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No orders available.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Low Stock Alerts -->
    <section class="dashboard-table-section">

        <h2>Low Stock Alerts</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Available Quantity</th>
                        <th>Minimum Stock</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($lowStockProducts && $lowStockProducts->num_rows > 0): ?>

                        <?php while ($product = $lowStockProducts->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($product["product_id"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($product["product_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($product["quantity"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($product["low_stock_threshold"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No low stock products.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<!-- Monthly Sales Chart -->
<script>

const monthlySalesCanvas = document.getElementById("monthlySalesChart");

new Chart(monthlySalesCanvas, {

    type: "bar",

    data: {
        labels: <?php echo json_encode($months); ?>,

        datasets: [{
            label: "Monthly Sales (Rs.)",
            data: <?php echo json_encode($salesAmounts); ?>,
            backgroundColor: "rgba(59, 130, 246, 0.7)",
            borderColor: "#2563eb",
            borderWidth: 1,
            borderRadius: 6
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true
            }
        }
    }

});

</script>

<!-- Order Status Chart -->
<script>

const orderStatusCanvas = document.getElementById("orderStatusChart");

new Chart(orderStatusCanvas, {

    type: "doughnut",

    data: {
        labels: <?php echo json_encode($orderStatuses); ?>,

        datasets: [{
            label: "Orders",
            data: <?php echo json_encode($orderCounts); ?>,

            backgroundColor: [
                "#f59e0b",
                "#3b82f6",
                "#22c55e",
                "#ef4444"
            ],

            borderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false
    }

});

</script>

<?php

// Load shared footer
require_once "../includes/footer.php";

?>
