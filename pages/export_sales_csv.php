
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

// Get selected dates
$startDate = $_GET["start_date"] ?? "";
$endDate = $_GET["end_date"] ?? "";

// Validate dates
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
            die("Invalid date selected.");
        }
    }
}

// Validate date range
if (
    $startDate !== "" &&
    $endDate !== "" &&
    $startDate > $endDate
) {
    die("Start date cannot be after end date.");
}

// Set date range
$queryStartDate = $startDate !== "" ? $startDate : "1000-01-01";
$queryEndDate = $endDate !== "" ? $endDate : "9999-12-31";

// Get sales summary
$stmt = $conn->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN status = 'completed'
            THEN total_amount ELSE 0 END), 0) AS total_sales,
        COUNT(*) AS total_orders,
        SUM(status = 'completed') AS completed_orders,
        SUM(status = 'pending') AS pending_orders,
        SUM(status = 'cancelled') AS cancelled_orders
    FROM orders
    WHERE DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

// CSV download headers
header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=sales_report.csv");

// Open CSV output
$output = fopen("php://output", "w");

// Add UTF-8 BOM for Excel
fwrite($output, "\xEF\xBB\xBF");

// CSV headings
fputcsv($output, ["Sales Report"]);
fputcsv($output, ["Start Date", $startDate ?: "All Dates"]);
fputcsv($output, ["End Date", $endDate ?: "All Dates"]);
fputcsv($output, []);
fputcsv($output, ["Metric", "Value"]);

// Report data
fputcsv($output, ["Total Sales (Rs.)", $report["total_sales"]]);
fputcsv($output, ["Total Orders", $report["total_orders"]]);
fputcsv($output, ["Completed Orders", $report["completed_orders"]]);
fputcsv($output, ["Pending Orders", $report["pending_orders"]]);
fputcsv($output, ["Cancelled Orders", $report["cancelled_orders"]]);

fclose($output);
exit;