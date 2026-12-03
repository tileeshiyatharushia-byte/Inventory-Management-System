
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

// Get Selected Dates
$startDate = $_GET["start_date"] ?? "";
$endDate = $_GET["end_date"] ?? "";

// Validate Dates
foreach ([$startDate, $endDate] as $date) {

    if ($date !== "") {

        $dateParts = explode("-", $date);

        if (
            count($dateParts) !== 3 ||
            !checkdate(
                (int)$dateParts[1],
                (int)$dateParts[2],
                (int)$dateParts[0]
            )
        ) {
            exit("Invalid date selected.");
        }
    }
}

// Validate Date Range
if (
    $startDate !== "" &&
    $endDate !== "" &&
    $startDate > $endDate
) {
    exit("Start date cannot be after end date.");
}

// Set Query Date Range
$queryStartDate = $startDate !== "" ? $startDate : "1000-01-01";
$queryEndDate = $endDate !== "" ? $endDate : "9999-12-31";

// Get Total Sales
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
    WHERE status = 'completed'
    AND DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$totalSales = $stmt->get_result()->fetch_assoc()["total_sales"];

$stmt->close();

// Get Total Orders
$stmt = $conn->prepare("
    SELECT COUNT(*) AS total_orders
    FROM orders
    WHERE DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$totalOrders = $stmt->get_result()->fetch_assoc()["total_orders"];

$stmt->close();

// Get Completed Orders
$stmt = $conn->prepare("
    SELECT COUNT(*) AS completed_orders
    FROM orders
    WHERE status = 'completed'
    AND DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$completedOrders = $stmt->get_result()->fetch_assoc()["completed_orders"];

$stmt->close();

// Get Pending Orders
$stmt = $conn->prepare("
    SELECT COUNT(*) AS pending_orders
    FROM orders
    WHERE status = 'pending'
    AND DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$pendingOrders = $stmt->get_result()->fetch_assoc()["pending_orders"];

$stmt->close();

// Get Cancelled Orders
$stmt = $conn->prepare("
    SELECT COUNT(*) AS cancelled_orders
    FROM orders
    WHERE status = 'cancelled'
    AND DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$cancelledOrders = $stmt->get_result()->fetch_assoc()["cancelled_orders"];

$stmt->close();

// Load Shared Layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <!-- Page Heading -->
    <section class="welcome-section">
        <h2>Sales Reports</h2>
        <p>Monitor sales performance and analyse order statistics.</p>
    </section>

    <!-- Date Filter -->
    <section class="dashboard-table-section">

        <h2>Report Filters</h2>

        <div class="chart-card sales-filter-card">

            <form method="GET" action="sales_report.php">

                <div class="sales-filter-fields">

                    <div>
                        <label for="start_date">Start Date</label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?php echo htmlspecialchars($startDate); ?>"
                        >
                    </div>

                    <div>
                        <label for="end_date">End Date</label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?php echo htmlspecialchars($endDate); ?>"
                        >
                    </div>

                </div>

                <div class="sales-filter-actions">

                    <button type="submit">Apply Filter</button>

                    <a href="sales_report.php">Clear Filter</a>

                </div>

            </form>

        </div>

    </section>

    <!-- Sales Statistics -->
    <section class="stats-section">

        <h2>Sales Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Sales</h3>
                <p>Rs. <?php echo number_format((float)$totalSales, 2); ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Orders</h3>
                <p><?php echo (int)$totalOrders; ?></p>
            </div>

            <div class="stat-card">
                <h3>Completed Orders</h3>
                <p><?php echo (int)$completedOrders; ?></p>
            </div>

            <div class="stat-card">
                <h3>Pending Orders</h3>
                <p><?php echo (int)$pendingOrders; ?></p>
            </div>

            <div class="stat-card">
                <h3>Cancelled Orders</h3>
                <p><?php echo (int)$cancelledOrders; ?></p>
            </div>

        </div>

    </section>

    <!-- Export Reports -->
    <section class="dashboard-table-section">

        <h2>Export Reports</h2>

        <div class="chart-card sales-export-card">

            <p>Download your sales report for the selected date range.</p>

            <div class="sales-export-actions">

                <a
                    href="export_sales_csv.php?start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>"
                    class="sales-export-button"
                >
                    Download CSV
                </a>

                <a
                    href="export_sales_pdf.php?start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>"
                    class="sales-export-button sales-pdf-button"
                >
                    Download PDF
                </a>

            </div>

        </div>

    </section>

</div>

<?php

require_once "../includes/footer.php";

?>
