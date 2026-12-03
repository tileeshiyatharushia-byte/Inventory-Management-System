<?php

header("Content-Type: application/json");

require_once "../config/db.php";

require_once __DIR__ . "/middleware/auth.php";

requireApiAuth();

// Allow only PUT requests
if ($_SERVER["REQUEST_METHOD"] !== "PUT") {
    http_response_code(405);

    echo json_encode([
        "status" => "error",
        "message" => "Only PUT requests are allowed."
    ]);

    exit;
}

// Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Get product details
$productId = (int)($data["product_id"] ?? 0);
$productName = trim($data["product_name"] ?? "");
$sku = trim($data["sku"] ?? "");
$categoryId = (int)($data["category_id"] ?? 0);
$supplierId = (int)($data["supplier_id"] ?? 0);
$purchasePrice = (float)($data["purchase_price"] ?? 0);
$sellingPrice = (float)($data["selling_price"] ?? 0);
$quantity = (int)($data["quantity"] ?? 0);
$lowStockThreshold = (int)($data["low_stock_threshold"] ?? 5);

// Validate input
if (
    $productId <= 0 ||
    $productName === "" ||
    $sku === "" ||
    $categoryId <= 0 ||
    $supplierId <= 0 ||
    $purchasePrice < 0 ||
    $sellingPrice < 0 ||
    $quantity < 0 ||
    $lowStockThreshold < 0
) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Please provide valid product details."
    ]);

    exit;
}

// Update product
$stmt = $conn->prepare("
    UPDATE products
    SET
        product_name = ?,
        sku = ?,
        category_id = ?,
        supplier_id = ?,
        purchase_price = ?,
        selling_price = ?,
        quantity = ?,
        low_stock_threshold = ?
    WHERE product_id = ?
");

$stmt->bind_param(
    "ssiiddiii",
    $productName,
    $sku,
    $categoryId,
    $supplierId,
    $purchasePrice,
    $sellingPrice,
    $quantity,
    $lowStockThreshold,
    $productId
);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "status" => "success",
            "message" => "Product updated successfully."
        ]);
    } else {
        echo json_encode([
            "status" => "success",
            "message" => "No changes made or product not found."
        ]);
    }

} else {
    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to update product."
    ]);
}

$stmt->close();

?>