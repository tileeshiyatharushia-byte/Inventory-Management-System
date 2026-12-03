<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";
require_once "../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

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
        COALESCE(SUM(status = 'completed'), 0) AS completed_orders,
        COALESCE(SUM(status = 'pending'), 0) AS pending_orders,
        COALESCE(SUM(status = 'cancelled'), 0) AS cancelled_orders
    FROM orders
    WHERE DATE(order_date) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $queryStartDate, $queryEndDate);
$stmt->execute();

$report = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Create PDF HTML
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #333;
            font-size: 13px;
        }

        h1 {
            text-align: center;
            color: #2563eb;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background-color: #2563eb;
            color: white;
        }

        .total {
            font-weight: bold;
        }
    </style>
</head>
<body>

<h1>Sales Report</h1>

<p><strong>Start Date:</strong> ' . htmlspecialchars($startDate ?: "All Dates") . '</p>
<p><strong>End Date:</strong> ' . htmlspecialchars($endDate ?: "All Dates") . '</p>

<table>
    <tr>
        <th>Metric</th>
        <th>Value</th>
    </tr>
    <tr class="total">
        <td>Total Sales (Rs.)</td>
        <td>' . number_format((float)$report["total_sales"], 2) . '</td>
    </tr>
    <tr>
        <td>Total Orders</td>
        <td>' . (int)$report["total_orders"] . '</td>
    </tr>
    <tr>
        <td>Completed Orders</td>
        <td>' . (int)$report["completed_orders"] . '</td>
    </tr>
    <tr>
        <td>Pending Orders</td>
        <td>' . (int)$report["pending_orders"] . '</td>
    </tr>
    <tr>
        <td>Cancelled Orders</td>
        <td>' . (int)$report["cancelled_orders"] . '</td>
    </tr>
</table>

</body>
</html>
';

// Configure Dompdf
$options = new Options();
$options->set("isRemoteEnabled", false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper("A4", "portrait");
$dompdf->render();

// Download PDF
$dompdf->stream("sales_report.pdf", [
    "Attachment" => true
]);

exit;
?>