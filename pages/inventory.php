
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";
require_once "../includes/notifications.php";

$message = "";
$messageType = "";

// Process Stock In / Stock Out
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $productId = (int)($_POST["product_id"] ?? 0);
    $movementType = $_POST["movement_type"] ?? "";
    $quantity = (int)($_POST["quantity"] ?? 0);
    $note = trim($_POST["note"] ?? "");
    $userId = (int)$_SESSION["user_id"];

    if (
        $productId <= 0 ||
        !in_array($movementType, ["stock_in", "stock_out"], true) ||
        $quantity <= 0
    ) {

        $message = "Please enter valid stock details.";
        $messageType = "error";

    } else {

        try {

            // Start database transaction
            $conn->begin_transaction();

            // Get current product quantity and lock the row
            $stmt = $conn->prepare("
                SELECT quantity, low_stock_threshold, product_name
                FROM products
                WHERE product_id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $productId);
            $stmt->execute();

            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$product) {
                throw new Exception("Product not found.");
            }

            $currentQuantity = (int)$product["quantity"];

            // Calculate new stock quantity
            if ($movementType === "stock_in") {

                $newQuantity = $currentQuantity + $quantity;

            } else {

                if ($quantity > $currentQuantity) {
                    throw new Exception(
                        "Insufficient stock! Available quantity: " . $currentQuantity
                    );
                }

                $newQuantity = $currentQuantity - $quantity;
            }

            // Update product quantity
            $stmt = $conn->prepare("
                UPDATE products
                SET quantity = ?
                WHERE product_id = ?
            ");

            $stmt->bind_param("ii", $newQuantity, $productId);
            $stmt->execute();
            $stmt->close();

            // Record stock movement history
            $stmt = $conn->prepare("
                INSERT INTO stock_movements
                (product_id, user_id, movement_type, quantity, note)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisis",
                $productId,
                $userId,
                $movementType,
                $quantity,
                $note
            );

            $stmt->execute();
            $stmt->close();

            // Check low stock threshold
            $lowStockThreshold = (int)$product["low_stock_threshold"];

            if (
                $currentQuantity > $lowStockThreshold &&
                $newQuantity <= $lowStockThreshold
            ) {

                // Get all admin users
                $adminResult = $conn->query("
                    SELECT user_id
                    FROM users
                    WHERE role = 'admin'
                ");

                // Send notification to each admin
                while ($admin = $adminResult->fetch_assoc()) {

                    $adminId = (int)$admin["user_id"];

                    $title = "Low Stock Alert";

                    $notificationMessage =
                        $product["product_name"] .
                        " stock is low. Available quantity: " .
                        $newQuantity . ".";

                    createNotification(
                        $conn,
                        $adminId,
                        $title,
                        $notificationMessage
                    );
                }

                $adminResult->free();
            }

            // Save database changes
            $conn->commit();

            header("Location: inventory.php?message=success");
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            $message = $e->getMessage();
            $messageType = "error";
        }
    }
}

// Display success message
if (isset($_GET["message"]) && $_GET["message"] === "success") {
    $message = "Stock movement recorded successfully!";
    $messageType = "success";
}

// Get products
$products = $conn->query("
    SELECT product_id, product_name, sku, quantity
    FROM products
    ORDER BY product_name
");

// Get low stock products
$lowStockProducts = $conn->query("
    SELECT product_id, product_name, quantity, low_stock_threshold
    FROM products
    WHERE quantity <= low_stock_threshold
    ORDER BY quantity ASC
");

// Get stock movement history
$history = $conn->query("
    SELECT
        sm.movement_id,
        p.product_name,
        sm.movement_type,
        sm.quantity,
        sm.note,
        sm.created_at
    FROM stock_movements sm
    INNER JOIN products p
        ON sm.product_id = p.product_id
    ORDER BY sm.movement_id DESC
    LIMIT 20
");

// Get summary information
$totalProducts = 0;
$totalLowStock = 0;
$totalMovements = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM products");
if ($result) {
    $totalProducts = (int)$result->fetch_assoc()["total"];
}

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE quantity <= low_stock_threshold
");
if ($result) {
    $totalLowStock = (int)$result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM stock_movements");
if ($result) {
    $totalMovements = (int)$result->fetch_assoc()["total"];
}

// Load shared layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Inventory Management</h2>
        <p>Monitor stock levels, record stock movements and manage inventory operations.</p>
    </section>

    <!-- Inventory Overview -->
    <section class="stats-section">

        <h2>Inventory Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Products</h3>
                <p><?php echo $totalProducts; ?></p>
            </div>

            <div class="stat-card">
                <h3>Low Stock Products</h3>
                <p><?php echo $totalLowStock; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Stock Movements</h3>
                <p><?php echo $totalMovements; ?></p>
            </div>

        </div>

    </section>

    <!-- Stock Movement Form -->
    <section class="dashboard-table-section">

        <h2>Stock In / Stock Out</h2>

        <?php if ($message !== ""): ?>

            <p class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <div class="chart-card">

            <form method="POST" action="inventory.php">

                <label for="product_id">Select Product</label>

                <select name="product_id" id="product_id" required>

                    <option value="">Select Product</option>

                    <?php if ($products): ?>

                        <?php while ($product = $products->fetch_assoc()): ?>

                            <option value="<?php echo (int)$product["product_id"]; ?>">

                                <?php
                                echo htmlspecialchars($product["product_name"]);
                                echo " (Available: " . (int)$product["quantity"] . ")";
                                ?>

                            </option>

                        <?php endwhile; ?>

                    <?php endif; ?>

                </select>

                <label for="movement_type">Movement Type</label>

                <select name="movement_type" id="movement_type" required>

                    <option value="">Select Movement Type</option>
                    <option value="stock_in">Stock In</option>
                    <option value="stock_out">Stock Out</option>

                </select>

                <label for="quantity">Quantity</label>

                <input
                    type="number"
                    name="quantity"
                    id="quantity"
                    min="1"
                    required
                >

                <label for="note">Note</label>

                <textarea
                    name="note"
                    id="note"
                    rows="3"
                    placeholder="Enter a note (optional)"
                ></textarea>

                <button type="submit">Submit Stock Movement</button>

            </form>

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
                                <td><?php echo (int)$product["product_id"]; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($product["product_name"]); ?>
                                </td>

                                <td>
                                    <?php echo (int)$product["quantity"]; ?>
                                </td>

                                <td>
                                    <?php echo (int)$product["low_stock_threshold"]; ?>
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

    <!-- Stock Movement History -->
    <section class="dashboard-table-section">

        <h2>Stock Movement History</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Movement ID</th>
                        <th>Product Name</th>
                        <th>Movement Type</th>
                        <th>Quantity</th>
                        <th>Note</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($history && $history->num_rows > 0): ?>

                        <?php while ($movement = $history->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$movement["movement_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($movement["product_name"]); ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars($movement["movement_type"]); ?>">
                                        <?php
                                        echo htmlspecialchars(
                                            ucwords(str_replace("_", " ", $movement["movement_type"]))
                                        );
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo (int)$movement["quantity"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($movement["note"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($movement["created_at"]); ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No stock movements found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php

require_once "../includes/footer.php";

?>
