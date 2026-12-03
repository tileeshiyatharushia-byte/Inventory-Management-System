
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: orders.php");
    exit;
}

$orderId = (int)($_POST["order_id"] ?? 0);
$newStatus = $_POST["status"] ?? "";

$allowedStatuses = [
    "pending",
    "processing",
    "completed",
    "cancelled"
];

if ($orderId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
    exit("Invalid order details.");
}

try {

    $conn->begin_transaction();

// Get current order status and user ID
$stmt = $conn->prepare("
    SELECT status, user_id
    FROM orders
    WHERE order_id = ?
    FOR UPDATE
");

    $stmt->bind_param("i", $orderId);
    $stmt->execute();

    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    $currentStatus = $order["status"];

    $orderUserId = (int)$order["user_id"];

// Prevent changes to completed orders
if ($currentStatus === "completed") {
    throw new Exception("Completed orders cannot be changed.");
}

// Prevent changes to cancelled orders
if ($currentStatus === "cancelled") {
    throw new Exception("Cancelled orders cannot be changed.");
}

// Validate allowed status transitions
$allowedTransitions = [
    "pending" => ["processing", "cancelled"],
    "processing" => ["completed", "cancelled"]
];

if (
    !isset($allowedTransitions[$currentStatus]) ||
    !in_array($newStatus, $allowedTransitions[$currentStatus], true)
) {
    throw new Exception("Invalid order status transition.");
}

    // Restore stock when cancelling an order
    if ($newStatus === "cancelled") {

        if ($currentStatus === "completed") {
            throw new Exception("Completed orders cannot be cancelled.");
        }

        $itemStmt = $conn->prepare("
            SELECT product_id, quantity
            FROM order_items
            WHERE order_id = ?
        ");

        $itemStmt->bind_param("i", $orderId);
        $itemStmt->execute();

        $items = $itemStmt->get_result();

        while ($item = $items->fetch_assoc()) {

            $productId = (int)$item["product_id"];
            $quantity = (int)$item["quantity"];

            $stockStmt = $conn->prepare("
                UPDATE products
                SET quantity = quantity + ?
                WHERE product_id = ?
            ");

            $stockStmt->bind_param("ii", $quantity, $productId);
            $stockStmt->execute();
            $stockStmt->close();

            $historyStmt = $conn->prepare("
    INSERT INTO stock_movements
    (product_id, user_id, movement_type, quantity, note)
    VALUES (?, ?, 'stock_in', ?, ?)
");

$note = "Order #" . $orderId . " cancelled";

$historyStmt->bind_param(
    "iiis",
    $productId,
    $_SESSION["user_id"],
    $quantity,
    $note
);

$historyStmt->execute();
$historyStmt->close();
        }

        $itemStmt->close();
    }

    // Update order status
    $updateStmt = $conn->prepare("
        UPDATE orders
        SET status = ?
        WHERE order_id = ?
    ");

    $updateStmt->bind_param("si", $newStatus, $orderId);
    $updateStmt->execute();
    $updateStmt->close();

    $conn->commit();

// Create cancellation notification
if ($newStatus === "cancelled") {

    require_once "../includes/notifications.php";

    $title = "Order Cancelled";
    $notificationMessage = "Order #" . $orderId . " has been cancelled.";

    createNotification(
        $conn,
        $orderUserId,
        $title,
        $notificationMessage
    );
}

header("Location: orders.php");
exit;

} catch (Throwable $e) {

    $conn->rollback();

    exit("Unable to update order status: " . htmlspecialchars($e->getMessage()));
}

?>
