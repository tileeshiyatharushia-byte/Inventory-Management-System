
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";
require_once "../includes/notifications.php";

$message = "";
$messageType = "";

// Create New Order
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customerId = (int)($_POST["customer_id"] ?? 0);
    $productId = (int)($_POST["product_id"] ?? 0);
    $quantity = (int)($_POST["quantity"] ?? 0);
    $notes = trim($_POST["notes"] ?? "");
    $userId = (int)$_SESSION["user_id"];

    if ($customerId <= 0 || $productId <= 0 || $quantity <= 0) {

        $message = "Please enter valid order details.";
        $messageType = "error";

    } else {

        try {

            $conn->begin_transaction();

            // Check Customer
            $customerStmt = $conn->prepare("
                SELECT customer_id
                FROM customers
                WHERE customer_id = ?
            ");

            $customerStmt->bind_param("i", $customerId);
            $customerStmt->execute();

            $customerResult = $customerStmt->get_result();

            if ($customerResult->num_rows === 0) {
                throw new Exception("Customer not found.");
            }

            $customerStmt->close();

            // Get Product Price and Lock Stock Record
            $productStmt = $conn->prepare("
                SELECT selling_price, quantity
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $productStmt->bind_param("i", $productId);
            $productStmt->execute();

            $productResult = $productStmt->get_result();

            if ($productResult->num_rows === 0) {
                throw new Exception("Product not found.");
            }

            $product = $productResult->fetch_assoc();

            $productStmt->close();

            $availableStock = (int)$product["quantity"];
            $unitPrice = (float)$product["selling_price"];

            // Check Available Stock
            if ($quantity > $availableStock) {
                throw new Exception(
                    "Insufficient stock! Available quantity: " . $availableStock
                );
            }

            // Calculate Subtotal
            $subtotal = $unitPrice * $quantity;

            // Create Order
            $orderStmt = $conn->prepare("
                INSERT INTO orders
                (customer_id, user_id, total_amount, notes)
                VALUES (?, ?, ?, ?)
            ");

            $orderStmt->bind_param(
                "iids",
                $customerId,
                $userId,
                $subtotal,
                $notes
            );

            $orderStmt->execute();

            $orderId = $conn->insert_id;

            $orderStmt->close();

            // Insert Order Item
            $itemStmt = $conn->prepare("
                INSERT INTO order_items
                (order_id, product_id, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?)
            ");

            $itemStmt->bind_param(
                "iiidd",
                $orderId,
                $productId,
                $quantity,
                $unitPrice,
                $subtotal
            );

            $itemStmt->execute();
            $itemStmt->close();

            // Reduce Product Stock
            $newQuantity = $availableStock - $quantity;

            $updateStmt = $conn->prepare("
                UPDATE products
                SET quantity = ?
                WHERE product_id = ?
            ");

            $updateStmt->bind_param(
                "ii",
                $newQuantity,
                $productId
            );

            $updateStmt->execute();
            $updateStmt->close();

            // Create Notification
            $title = "New Order Created";
            $notificationMessage = "Order #" . $orderId . " has been created successfully.";

            createNotification(
                $conn,
                $userId,
                $title,
                $notificationMessage
            );

            // Save All Changes
            $conn->commit();

            header("Location: orders.php?message=success&order_id=" . $orderId);
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Get Customers
$customers = $conn->query("
    SELECT customer_id, customer_name
    FROM customers
    ORDER BY customer_name
");

// Get Products With Available Stock
$products = $conn->query("
    SELECT product_id, product_name, sku, selling_price, quantity
    FROM products
    WHERE quantity > 0
    ORDER BY product_name
");

// Get All Orders
$orders = $conn->query("
    SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.status,
        c.customer_name
    FROM orders o
    LEFT JOIN customers c
        ON o.customer_id = c.customer_id
    ORDER BY o.order_id DESC
");

$totalOrders = $orders ? $orders->num_rows : 0;

// Load Shared Layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <!-- Page Heading -->
    <section class="welcome-section">
        <h2>Order Management</h2>
        <p>Create customer orders, monitor order details and manage order statuses.</p>
    </section>

    <!-- Order Overview -->
    <section class="stats-section">

        <h2>Order Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Orders</h3>
                <p><?php echo $totalOrders; ?></p>
            </div>

        </div>

    </section>

    <!-- Create New Order -->
    <section class="dashboard-table-section">

        <h2>Create New Order</h2>

        <?php if (isset($_GET["message"]) && $_GET["message"] === "success"): ?>

            <p class="success-message">
                Order created successfully! Order ID:
                <?php echo (int)($_GET["order_id"] ?? 0); ?>
            </p>

        <?php elseif (isset($_GET["message"]) && $_GET["message"] === "status_updated"): ?>

            <p class="success-message">
                Order status updated successfully!
            </p>

        <?php elseif ($message !== ""): ?>

            <p class="error-message">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <div class="chart-card order-form-card">

            <form method="POST" action="orders.php">

                <label for="customer_id">Select Customer</label>

                <select name="customer_id" id="customer_id" required>

                    <option value="">Select Customer</option>

                    <?php if ($customers): ?>

                        <?php while ($customer = $customers->fetch_assoc()): ?>

                            <option value="<?php echo (int)$customer["customer_id"]; ?>">
                                <?php echo htmlspecialchars($customer["customer_name"]); ?>
                            </option>

                        <?php endwhile; ?>

                    <?php endif; ?>

                </select>

                <label for="product_id">Select Product</label>

                <select name="product_id" id="product_id" required>

                    <option value="">Select Product</option>

                    <?php if ($products): ?>

                        <?php while ($product = $products->fetch_assoc()): ?>

                            <option
                                value="<?php echo (int)$product["product_id"]; ?>"
                                data-price="<?php echo htmlspecialchars($product["selling_price"]); ?>"
                                data-stock="<?php echo (int)$product["quantity"]; ?>"
                            >
                                <?php echo htmlspecialchars($product["product_name"]); ?>
                                (Stock: <?php echo (int)$product["quantity"]; ?>)
                            </option>

                        <?php endwhile; ?>

                    <?php endif; ?>

                </select>

                <label for="available_stock">Available Stock</label>

                <input
                    type="number"
                    id="available_stock"
                    readonly
                    placeholder="Select a product first"
                >

                <label for="unit_price">Unit Price (Rs.)</label>

                <input
                    type="number"
                    id="unit_price"
                    step="0.01"
                    readonly
                    placeholder="0.00"
                >

                <label for="quantity">Quantity</label>

                <input
                    type="number"
                    name="quantity"
                    id="quantity"
                    min="1"
                    required
                    placeholder="Enter quantity"
                >

                <label for="subtotal">Subtotal (Rs.)</label>

                <input
                    type="number"
                    id="subtotal"
                    step="0.01"
                    readonly
                    placeholder="0.00"
                >

                <label for="notes">Order Notes</label>

                <textarea
                    name="notes"
                    id="notes"
                    rows="3"
                    placeholder="Enter any additional order notes"
                ></textarea>

                <div class="order-form-actions">
                    <button type="submit">Create Order</button>
                </div>

            </form>

        </div>

    </section>

    <!-- Order List -->
    <section class="dashboard-table-section">

        <h2>Order List</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Order Date</th>
                        <th>Total Amount (Rs.)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($orders && $orders->num_rows > 0): ?>

                        <?php while ($order = $orders->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    #<?php echo (int)$order["order_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($order["customer_name"] ?? "Unknown"); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($order["order_date"]); ?>
                                </td>

                                <td>
                                    Rs. <?php echo number_format((float)$order["total_amount"], 2); ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars(strtolower($order["status"])); ?>">
                                        <?php echo htmlspecialchars(ucfirst($order["status"])); ?>
                                    </span>
                                </td>

                                <td class="order-actions">

                                    <a href="view_order.php?id=<?php echo (int)$order["order_id"]; ?>">
                                        View Details
                                    </a>

                                    <form method="POST" action="update_order_status.php">

                                        <input
                                            type="hidden"
                                            name="order_id"
                                            value="<?php echo (int)$order["order_id"]; ?>"
                                        >

                                        <select
                                            name="status"
                                            required
                                            <?php echo in_array($order["status"], ["cancelled", "completed"], true) ? "disabled" : ""; ?>
                                        >

                                            <option
                                                value="pending"
                                                <?php echo $order["status"] === "pending" ? "selected" : ""; ?>
                                            >
                                                Pending
                                            </option>

                                            <option
                                                value="processing"
                                                <?php echo $order["status"] === "processing" ? "selected" : ""; ?>
                                            >
                                                Processing
                                            </option>

                                            <option
                                                value="completed"
                                                <?php echo $order["status"] === "completed" ? "selected" : ""; ?>
                                            >
                                                Completed
                                            </option>

                                            <option
                                                value="cancelled"
                                                <?php echo $order["status"] === "cancelled" ? "selected" : ""; ?>
                                            >
                                                Cancelled
                                            </option>

                                        </select>

                                        <button
                                            type="submit"
                                            <?php echo in_array($order["status"], ["cancelled", "completed"], true) ? "disabled" : ""; ?>
                                        >
                                            Update Status
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No orders found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<script>

const productSelect = document.getElementById("product_id");
const stockInput = document.getElementById("available_stock");
const priceInput = document.getElementById("unit_price");
const quantityInput = document.getElementById("quantity");
const subtotalInput = document.getElementById("subtotal");

function updateOrderDetails() {

    const selectedOption = productSelect.options[productSelect.selectedIndex];

    const price = parseFloat(selectedOption.dataset.price) || 0;
    const stock = parseInt(selectedOption.dataset.stock) || 0;
    const quantity = parseInt(quantityInput.value) || 0;

    stockInput.value = productSelect.value ? stock : "";
    priceInput.value = productSelect.value ? price.toFixed(2) : "";

    subtotalInput.value = (price * quantity).toFixed(2);

    quantityInput.max = stock;
}

productSelect.addEventListener("change", updateOrderDetails);
quantityInput.addEventListener("input", updateOrderDetails);

</script>

<?php

require_once "../includes/footer.php";

?>
