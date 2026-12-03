
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";


$message = "";
$messageType = "";

// Success messages
if (isset($_GET["message"])) {

    if ($_GET["message"] === "added") {
        $message = "Product added successfully!";
        $messageType = "success";

    } elseif ($_GET["message"] === "updated") {
        $message = "Product updated successfully!";
        $messageType = "success";

    } elseif ($_GET["message"] === "deleted") {
        $message = "Product deleted successfully!";
        $messageType = "success";
    }
}


// Add new product
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $productName = trim($_POST["product_name"] ?? "");
    $sku = trim($_POST["sku"] ?? "");
    $categoryId = (int) ($_POST["category_id"] ?? 0);
    $supplierId = (int) ($_POST["supplier_id"] ?? 0);
    $description = trim($_POST["description"] ?? "");
    $purchasePrice = (float) ($_POST["purchase_price"] ?? -1);
    $sellingPrice = (float) ($_POST["selling_price"] ?? -1);
    $quantity = filter_var($_POST["quantity"] ?? null, FILTER_VALIDATE_INT);
    $lowStockThreshold = filter_var($_POST["low_stock_threshold"] ?? null, FILTER_VALIDATE_INT);

    if (
        $productName === "" ||
        $sku === "" ||
        $categoryId <= 0 ||
        $supplierId <= 0 ||
        $purchasePrice < 0 ||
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
            INSERT INTO products
            (
                product_name,
                sku,
                category_id,
                supplier_id,
                description,
                purchase_price,
                selling_price,
                quantity,
                low_stock_threshold
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if ($stmt) {

            $stmt->bind_param(
                "ssiisddii",
                $productName,
                $sku,
                $categoryId,
                $supplierId,
                $description,
                $purchasePrice,
                $sellingPrice,
                $quantity,
                $lowStockThreshold
            );

            if ($stmt->execute()) {
                header("Location: products.php?message=added");
                exit;
            } else {
                if ($conn->errno === 1062) {
                    $message = "This SKU already exists.";
                } else {
                    $message = "Unable to add product. Please try again.";
                }

                $messageType = "error";
            }

            $stmt->close();

        } else {
            $message = "Unable to prepare product details.";
            $messageType = "error";
        }
    }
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

// Get product statistics
$stats = $conn->query("
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(quantity), 0) AS total_stock,
        COALESCE(SUM(
            CASE
                WHEN quantity <= low_stock_threshold THEN 1
                ELSE 0
            END
        ), 0) AS low_stock_products
    FROM products
");

$productStats = $stats ? $stats->fetch_assoc() : [
    "total_products" => 0,
    "total_stock" => 0,
    "low_stock_products" => 0
];

// Get all products
$result = $conn->query("
    SELECT
        p.product_id,
        p.product_name,
        p.sku,
        p.purchase_price,
        p.selling_price,
        p.quantity,
        p.low_stock_threshold,
        c.category_name,
        s.supplier_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN suppliers s ON p.supplier_id = s.supplier_id
    ORDER BY p.product_id DESC
");

require_once "../includes/header.php";

?>

<div class="products-page">

    <div class="products-heading">
        <div>
            <h1>Product Management</h1>
            <p>Manage, organize and monitor your products.</p>
        </div>

        <a href="#add-product" class="product-primary-button">
            + Add New Product
        </a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="product-message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="product-stat-grid">

        <div class="product-stat-card">
            <div class="product-stat-icon">▣</div>
            <div>
                <span>Total Products</span>
                <h2><?php echo number_format((int)$productStats["total_products"]); ?></h2>
            </div>
        </div>

        <div class="product-stat-card">
            <div class="product-stat-icon">▦</div>
            <div>
                <span>Total Stock Units</span>
                <h2><?php echo number_format((int)$productStats["total_stock"]); ?></h2>
            </div>
        </div>

        <div class="product-stat-card">
            <div class="product-stat-icon warning">!</div>
            <div>
                <span>Low Stock Products</span>
                <h2><?php echo number_format((int)$productStats["low_stock_products"]); ?></h2>
            </div>
        </div>

    </div>

    <section class="product-form-card" id="add-product">

        <div class="product-section-heading">
            <div>
                <h2>Add New Product</h2>
                <p>Enter the details below to add a product.</p>
            </div>
        </div>

        <form method="POST" action="products.php" class="product-form">

            <div class="product-form-grid">

                <div class="product-field">
                    <label for="product_name">Product Name</label>
                    <input
                        type="text"
                        id="product_name"
                        name="product_name"
                        placeholder="Enter product name"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="sku">SKU (Product Code)</label>
                    <input
                        type="text"
                        id="sku"
                        name="sku"
                        placeholder="e.g. PROD-001"
                        required
                    >
                </div>

                <div class="product-field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">Select Category</option>

                        <?php if ($categories): ?>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                                <option value="<?php echo (int)$category["category_id"]; ?>">
                                    <?php echo htmlspecialchars($category["category_name"]); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>

                    </select>
                </div>

                <div class="product-field">
                    <label for="supplier_id">Supplier</label>
                    <select id="supplier_id" name="supplier_id" required>
                        <option value="">Select Supplier</option>

                        <?php if ($suppliers): ?>
                            <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                                <option value="<?php echo (int)$supplier["supplier_id"]; ?>">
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
                        placeholder="Enter product description (optional)"
                    ></textarea>
                </div>

                <div class="product-field">
                    <label for="purchase_price">Purchase Price (Rs.)</label>
                    <input
                        type="number"
                        id="purchase_price"
                        name="purchase_price"
                        min="0"
                        step="0.01"
                        placeholder="0.00"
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
                        placeholder="0.00"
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
                        placeholder="Enter quantity"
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
                        value="5"
                        required
                    >
                </div>

            </div>

            <div class="product-form-actions">
                <button type="submit" class="product-primary-button">
                    + Add Product
                </button>
            </div>

        </form>

    </section>

    <section class="product-list-card">

        <div class="product-section-heading product-list-heading">
            <div>
                <h2>Product List</h2>
                <p>View and manage all available products.</p>
            </div>

            <div class="product-search">
                <span>⌕</span>
                <input
                    type="search"
                    id="productSearch"
                    placeholder="Search products..."
                    aria-label="Search products"
                >
            </div>
        </div>

        <div class="product-table-wrapper">

            <table class="product-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>Purchase Price</th>
                        <th>Selling Price</th>
                        <th>Quantity</th>
                        <th>Stock Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody id="productTableBody">

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($product = $result->fetch_assoc()): ?>

                            <tr class="product-row">

                                <td><?php echo (int)$product["product_id"]; ?></td>

                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($product["product_name"]); ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="product-sku">
                                        <?php echo htmlspecialchars($product["sku"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($product["category_name"] ?? "Uncategorized"); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($product["supplier_name"] ?? "No Supplier"); ?>
                                </td>

                                <td>Rs. <?php echo number_format((float)$product["purchase_price"], 2); ?></td>

                                <td>Rs. <?php echo number_format((float)$product["selling_price"], 2); ?></td>

                                <td>
                                    <strong><?php echo (int)$product["quantity"]; ?></strong>
                                </td>

                                <td>
                                    <?php if ((int)$product["quantity"] <= (int)$product["low_stock_threshold"]): ?>
                                        <span class="product-stock-badge low">Low Stock</span>
                                    <?php else: ?>
                                        <span class="product-stock-badge available">In Stock</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="product-action-buttons">

                                        <a
                                            href="edit_product.php?id=<?php echo (int)$product["product_id"]; ?>"
                                            class="product-edit-button"
                                        >
                                            Edit
                                        </a>

                                        <a
                                            href="delete_product.php?id=<?php echo (int)$product["product_id"]; ?>"
                                            class="product-delete-button"
                                            onclick="return confirm('Are you sure you want to delete this product?');"
                                        >
                                            Delete
                                        </a>

                                    </div>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="product-empty">
                                No products found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    <tr id="noSearchResults" style="display: none;">
                        <td colspan="10" class="product-empty">
                            No matching products found.
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </section>

</div>

<script>
const productSearch = document.getElementById("productSearch");

if (productSearch) {
    productSearch.addEventListener("input", function () {

        const searchValue = this.value.toLowerCase().trim();
        const rows = document.querySelectorAll(".product-row");
        let visibleCount = 0;

        rows.forEach(function (row) {
            const matches = row.textContent.toLowerCase().includes(searchValue);

            row.style.display = matches ? "" : "none";

            if (matches) {
                visibleCount++;
            }
        });

        const noResults = document.getElementById("noSearchResults");

        if (noResults) {
            noResults.style.display =
                visibleCount === 0 && rows.length > 0 ? "" : "none";
        }
    });
}
</script>

<?php require_once "../includes/footer.php"; ?>
