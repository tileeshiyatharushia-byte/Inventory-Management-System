
<?php

header("Content-Type: application/json");

require_once "../config/db.php";

require_once __DIR__ . "/middleware/auth.php";

requireApiAuth();

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "status" => "error",
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

// Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Validate JSON input
if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid JSON data."
    ]);

    exit;
}

// Get product details
$productName = trim($data["product_name"] ?? "");
$sku = trim($data["sku"] ?? "");
$categoryId = (int)($data["category_id"] ?? 0);
$supplierId = (int)($data["supplier_id"] ?? 0);
$purchasePrice = (float)($data["purchase_price"] ?? 0);
$sellingPrice = (float)($data["selling_price"] ?? 0);
$quantity = (int)($data["quantity"] ?? 0);
$lowStockThreshold = (int)($data["low_stock_threshold"] ?? 5);

// Validate required fields
if (
    $productName === "" ||
    $sku === "" ||
    strlen($productName) > 255 ||
    strlen($sku) > 100 ||
    !preg_match("/^[a-zA-Z0-9_-]+$/", $sku) ||
    $categoryId <= 0 ||
    $supplierId <= 0 ||
    !is_numeric($data["purchase_price"] ?? null) ||
    !is_numeric($data["selling_price"] ?? null) ||
    !is_numeric($data["quantity"] ?? null) ||
    !is_numeric($data["low_stock_threshold"] ?? null) ||
    $purchasePrice < 0 ||
    $sellingPrice < 0 ||
    $quantity < 0 ||
    $lowStockThreshold < 0
) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid product details. Please check all fields."
    ]);

    exit;
}

// Validate Category ID
$stmt = $conn->prepare("
    SELECT category_id FROM categories WHERE category_id = ?
");

$stmt->bind_param("i", $categoryId);
$stmt->execute();

$categoryResult = $stmt->get_result();

if ($categoryResult->num_rows === 0) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid category ID."
    ]);

    $stmt->close();
    exit;
}

$stmt->close();


// Validate Supplier ID
$stmt = $conn->prepare("
    SELECT supplier_id FROM suppliers WHERE supplier_id = ?
");

$stmt->bind_param("i", $supplierId);
$stmt->execute();

$supplierResult = $stmt->get_result();

if ($supplierResult->num_rows === 0) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Invalid supplier ID."
    ]);

    $stmt->close();
    exit;
}

$stmt->close();

// Check whether SKU already exists
$stmt = $conn->prepare("
    SELECT product_id FROM products WHERE sku = ?
");

$stmt->bind_param("s", $sku);
$stmt->execute();

$skuResult = $stmt->get_result();

if ($skuResult->num_rows > 0) {

    http_response_code(409);

    echo json_encode([
        "status" => "error",
        "message" => "This SKU already exists."
    ]);

    $stmt->close();
    exit;
}

$stmt->close();

error_log("Reached INSERT section in add_product.php");

// Insert product using prepared statement
$stmt = $conn->prepare("
    INSERT INTO products (
        product_name,
        sku,
        category_id,
        supplier_id,
        purchase_price,
        selling_price,
        quantity,
        low_stock_threshold
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to prepare product insertion."
    ]);

    exit;
}

$stmt->bind_param(
    "ssiidddi",
    $productName,
    $sku,
    $categoryId,
    $supplierId,
    $purchasePrice,
    $sellingPrice,
    $quantity,
    $lowStockThreshold
);

if ($stmt->execute()) {
    http_response_code(201);

    echo json_encode([
        "status" => "success",
        "message" => "Product added successfully.",
        "product_id" => $stmt->insert_id
    ]);
} else {

    if ($stmt->errno === 1062) {

        http_response_code(409);

        echo json_encode([
            "status" => "error",
            "message" => "This SKU already exists."
        ]);

    } else {

        http_response_code(500);

        echo json_encode([
            "status" => "error",
            "message" => "Failed to add product due to a database error."
        ]);

    }
}

$stmt->close();

?>
