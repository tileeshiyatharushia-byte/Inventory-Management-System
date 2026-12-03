
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

// Check product ID
if (
    !isset($_GET["id"]) ||
    !filter_var($_GET["id"], FILTER_VALIDATE_INT) ||
    (int)$_GET["id"] <= 0
) {
    exit("Invalid product ID.");
}

$productId = (int) $_GET["id"];
$message = "";

// Get product details
$stmt = $conn->prepare("
    SELECT product_id, product_name, sku, quantity
    FROM products
    WHERE product_id = ?
");

$stmt->bind_param("i", $productId);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    exit("Product not found.");
}

// Delete only after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_POST["confirm_delete"]) || $_POST["confirm_delete"] !== "yes") {
        $message = "Please confirm the deletion.";
    } else {

        $stmt = $conn->prepare("
            DELETE FROM products
            WHERE product_id = ?
        ");

        if ($stmt) {

            $stmt->bind_param("i", $productId);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: products.php?message=deleted");
                exit;

            } else {
                $stmt->close();
                $message = "Unable to delete product. It may be linked to existing orders or records.";
            }

        } else {
            $message = "Unable to prepare delete operation.";
        }
    }
}

require_once "../includes/header.php";

?>

<div class="products-page">

    <div class="products-heading">
        <div>
            <h1>Delete Product</h1>
            <p>Review the product details before deleting.</p>
        </div>

        <a href="products.php" class="product-secondary-button">
            ← Back to Products
        </a>
    </div>

    <section class="delete-product-card">

        <div class="delete-product-icon">!</div>

        <h2>Confirm Product Deletion</h2>

        <p class="delete-product-warning">
            Are you sure you want to delete this product?
            This action cannot be undone.
        </p>

        <?php if ($message !== ""): ?>
            <div class="product-message error">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="delete-product-details">

            <div>
                <span>Product ID</span>
                <strong>#<?php echo (int)$product["product_id"]; ?></strong>
            </div>

            <div>
                <span>Product Name</span>
                <strong><?php echo htmlspecialchars($product["product_name"]); ?></strong>
            </div>

            <div>
                <span>SKU</span>
                <strong><?php echo htmlspecialchars($product["sku"]); ?></strong>
            </div>

            <div>
                <span>Available Quantity</span>
                <strong><?php echo (int)$product["quantity"]; ?></strong>
            </div>

        </div>

        <form method="POST" class="delete-product-actions">

            <a href="products.php" class="product-secondary-button">
                Cancel
            </a>

            <button
                type="submit"
                name="confirm_delete"
                value="yes"
                class="product-confirm-delete-button"
                onclick="return confirm('Are you sure you want to permanently delete this product?');"
            >
                Delete Product
            </button>

        </form>

    </section>

</div>

<?php require_once "../includes/footer.php"; ?>
