
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

if (!isset($_GET["id"]) || !filter_var($_GET["id"], FILTER_VALIDATE_INT) || (int)$_GET["id"] <= 0) {
    exit("Invalid product ID.");
}

$productId = (int) $_GET["id"];
$message = "";
$messageType = "";

// Get product details
$stmt = $conn->prepare("
    SELECT * FROM products WHERE product_id = ?
");

$stmt->bind_param("i", $productId);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    exit("Product not found.");
}

// Update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $productName = trim($_POST["product_name"] ?? "");
    $sku = trim($_POST["sku"] ?? "");
    $categoryId = (int) ($_POST["category_id"] ?? 0);
    $supplierId = (int) ($_POST["supplier_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");
    $purchasePrice = filter_var($_POST["purchase_price"] ?? null, FILTER_VALIDATE_FLOAT);
    $sellingPrice = filter_var($_POST["selling_price"] ?? null, FILTER_VALIDATE_FLOAT);
    $quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT);
    $lowStockThreshold = filter_var($_POST["low_stock_threshold"] ?? null, FILTER_VALIDATE_INT);

    if (
        $productName === "" ||
        $sku === "" ||
        $categoryId <= 0 ||
        $supplierId <= 0 ||
        $purchasePrice === false ||
        $purchasePrice === null ||
        $purchasePrice < 0 ||
        $sellingPrice === false ||
        $sellingPrice === null ||
        $sellingPrice < 0 ||
        $quantity === false ||
        $quantity === null ||
        $quantity < 0 ||
        $lowStockThreshold === false ||
        $lowStockThreshold === null ||
        $lowStockThreshold < 0
    ) {
        $message = "Please enter valid product details.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare("
            UPDATE products
            SET
                product_name = ?,
                sku = ?,
                category_id = ?,
                supplier_id = ?,
                description = ?,
                purchase_price = ?,
                selling_price = ?,
                quantity = ?,
                low_stock_threshold = ?
            WHERE product_id = ?
        ");

        if ($stmt) {

            $stmt->bind_param(
                "ssiisddiii",
                $productName,
                $sku,
                $categoryId,
                $supplierId,
                $description,
                $purchasePrice,
                $sellingPrice,
                $quantity,
                $lowStockThreshold,
                $productId
            );

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: products.php?message=updated");
                exit;

            } else {

                if ($conn->errno === 1062) {
                    $message = "This SKU already exists.";
                } else {
                    $message = "Unable to update product. Please try again.";
                }

                $messageType = "error";
            }

            $stmt->close();

        } else {
            $message = "Unable to prepare product update.";
            $messageType = "error";
        }
    }

    // Keep entered values if validation fails
    $product["product_name"] = $productName;
    $product["sku"] = $sku;
    $product["category_id"] = $categoryId;
    $product["supplier_id"] = $supplierId;
    $product["description"] = $description;
    $product["purchase_price"] = $_POST["purchase_price"] ?? "";
    $product["selling_price"] = $_POST["selling_price"] ?? "";
    $product["quantity"] = $_POST["quantity"] ?? "";
    $product["low_stock_threshold"] = $_POST["low_stock_threshold"] ?? "";
}

// Get categories
$categories = $conn->query("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
");

// Get suppliers
$suppliers = $conn->query("
    SELECT supplier_id, supplier_name
    FROM suppliers
    ORDER BY supplier_name
");

require_once "../includes/header.php";

?>

<div class="products-page">

    <div class="products-heading">
        <div>
            <h1>Edit Product</h1>
            <p>Update product information and manage product details.</p>
        </div>

        <a href="products.php" class="product-secondary-button">
            ← Back to Products
        </a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="product-message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section class="product-form-card">

        <div class="product-section-heading">
            <div>
                <h2>Product Information</h2>
                <p>Product ID: #<?php echo (int)$productId; ?></p>
            </div>
        </div>

        <form method="POST" class="product-form">

            <div class="product-form-grid">

                <div class="product-field">
                    <label for="product_name">Product Name</label>
                    <input
                        type="text"
                        id="product_name"
                        name="product_name"
                        value="<?php echo htmlspecialchars($product["product_name"]); ?>"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="sku">SKU (Product Code)</label>
                    <input
                        type="text"
                        id="sku"
                        name="sku"
                        value="<?php echo htmlspecialchars($product["sku"]); ?>"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>

                        <?php if ($categories): ?>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                                <option
                                    value="<?php echo (int)$category["category_id"]; ?>"
                                    <?php echo ((int)$category["category_id"] === (int)$product["category_id"]) ? "selected" : ""; ?>
                                >
                                    <?php echo htmlspecialchars($category["category_name"]); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="product-field">
                    <label for="supplier_id">Supplier</label>
                    <select id="supplier_id" name="supplier_id" required>

                        <?php if ($suppliers): ?>
                            <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                                <option
                                    value="<?php echo (int)$supplier["supplier_id"]; ?>"
                                    <?php echo ((int)$supplier["supplier_id"] === (int)$product["supplier_id"]) ? "selected" : ""; ?>
                                >
                                    <?php echo htmlspecialchars($supplier["supplier_name"]); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="product-field full-width">
                    <label for="description">Description</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                    ><?php echo htmlspecialchars($product["description"] ?? ""); ?></textarea>
                </div>

                <div class="product-field">
                    <label for="purchase_price">Purchase Price (Rs.)</label>
                    <input
                        type="number"
                        id="purchase_price"
                        name="purchase_price"
                        min="0"
                        step="0.01"
                        value="<?php echo htmlspecialchars((string)$product["purchase_price"]); ?>"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="selling_price">Selling Price (Rs.)</label>
                    <input
                        type="number"
                        id="selling_price"
                        name="selling_price"
                        min="0"
                        step="0.01"
                        value="<?php echo htmlspecialchars((string)$product["selling_price"]); ?>"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="quantity">Quantity</label>
                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        min="0"
                        value="<?php echo htmlspecialchars((string)$product["quantity"]); ?>"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="low_stock_threshold">Low Stock Threshold</label>
                    <input
                        type="number"
                        id="low_stock_threshold"
                        name="low_stock_threshold"
                        min="0"
                        value="<?php echo htmlspecialchars((string)$product["low_stock_threshold"]); ?>"
                        required
                    >
                </div>

            </div>

            <div class="product-form-actions">

                <a href="products.php" class="product-secondary-button">
                    Cancel
                </a>

                <button type="submit" class="product-primary-button">
                    Save Changes
                </button>

            </div>

        </form>

    </section>

</div>

<?php require_once "../includes/footer.php"; ?>
