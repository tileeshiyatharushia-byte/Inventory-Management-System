
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

// Get Order ID from URL
if (!isset($_GET["id"]) || !filter_var($_GET["id"], FILTER_VALIDATE_INT)) {
    exit("Invalid Order ID.");
}

$orderId = (int)$_GET["id"];

// Get Order Information
$stmt = $conn->prepare("
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.status,
        o.notes,
        c.customer_name,
        c.email,
        c.phone,
        c.address
    FROM orders o
    LEFT JOIN customers c
        ON o.customer_id = c.customer_id
    WHERE o.order_id = ?
");

$stmt->bind_param("i", $orderId);
$stmt->execute();

$orderResult = $stmt->get_result();
$order = $orderResult->fetch_assoc();

$stmt->close();

if (!$order) {
    exit("Order not found.");
}

// Get Order Items
$stmt = $conn->prepare("
    SELECT
        p.product_name,
        p.sku,
        oi.quantity,
        oi.unit_price,
        oi.subtotal
    FROM order_items oi
    INNER JOIN products p
        ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");

$stmt->bind_param("i", $orderId);
$stmt->execute();

$items = $stmt->get_result();

// Load Shared Layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <!-- Page Heading -->
    <section class="welcome-section">
        <h2>Order Details</h2>
        <p>View complete information about this customer order.</p>
    </section>

    <!-- Order Summary -->
    <section class="order-details-card">

        <div class="order-details-heading">
            <div>
                <h2>Order #<?php echo (int)$order["order_id"]; ?></h2>
                <p>Order information and summary</p>
            </div>

            <span class="status-badge status-<?php echo htmlspecialchars(strtolower($order["status"])); ?>">
                <?php echo htmlspecialchars(ucfirst($order["status"])); ?>
            </span>
        </div>

        <div class="order-information-grid">

            <div class="order-information-item">
                <span>Order ID</span>
                <strong>#<?php echo (int)$order["order_id"]; ?></strong>
            </div>

            <div class="order-information-item">
                <span>Order Date</span>
                <strong><?php echo htmlspecialchars($order["order_date"]); ?></strong>
            </div>

            <div class="order-information-item">
                <span>Order Status</span>
                <strong><?php echo htmlspecialchars(ucfirst($order["status"])); ?></strong>
            </div>

            <div class="order-information-item">
                <span>Total Amount</span>
                <strong class="order-total-value">
                    Rs. <?php echo number_format((float)$order["total_amount"], 2); ?>
                </strong>
            </div>

        </div>

    </section>

    <!-- Customer Information -->
    <section class="dashboard-table-section">

        <h2>Customer Information</h2>

        <div class="chart-card customer-information-card">

            <div class="customer-information-grid">

                <div>
                    <span>Customer Name</span>
                    <strong>
                        <?php echo htmlspecialchars($order["customer_name"] ?? "Unknown"); ?>
                    </strong>
                </div>

                <div>
                    <span>Email Address</span>
                    <strong>
                        <?php echo htmlspecialchars($order["email"] ?? "Not provided"); ?>
                    </strong>
                </div>

                <div>
                    <span>Phone Number</span>
                    <strong>
                        <?php echo htmlspecialchars($order["phone"] ?? "Not provided"); ?>
                    </strong>
                </div>

                <div>
                    <span>Address</span>
                    <strong>
                        <?php echo htmlspecialchars($order["address"] ?? "Not provided"); ?>
                    </strong>
                </div>

            </div>

        </div>

    </section>

    <!-- Ordered Products -->
    <section class="dashboard-table-section">

        <h2>Ordered Products</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>SKU</th>
                        <th>Quantity</th>
                        <th>Unit Price (Rs.)</th>
                        <th>Subtotal (Rs.)</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($items && $items->num_rows > 0): ?>

                        <?php while ($item = $items->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($item["product_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($item["sku"]); ?>
                                </td>

                                <td>
                                    <?php echo (int)$item["quantity"]; ?>
                                </td>

                                <td>
                                    <?php echo number_format((float)$item["unit_price"], 2); ?>
                                </td>

                                <td>
                                    <?php echo number_format((float)$item["subtotal"], 2); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No products found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Order Total -->
    <section class="order-total-section">

        <span>Total Order Amount</span>

        <h2>
            Rs. <?php echo number_format((float)$order["total_amount"], 2); ?>
        </h2>

    </section>

    <!-- Order Notes -->
    <section class="dashboard-table-section">

        <h2>Order Notes</h2>

        <div class="chart-card order-notes-card">
            <p>
                <?php echo nl2br(htmlspecialchars($order["notes"] ?? "No notes")); ?>
            </p>
        </div>

    </section>

    <div class="back-to-orders">
        <a href="orders.php">← Back to Orders</a>
    </div>

</div>

<?php

$stmt->close();

require_once "../includes/footer.php";

?>
