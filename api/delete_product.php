<?php

header("Content-Type: application/json");

require_once "../config/db.php";

require_once __DIR__ . "/middleware/auth.php";

requireApiRole(["admin"]);

// Allow only DELETE requests
if ($_SERVER["REQUEST_METHOD"] !== "DELETE") {
    http_response_code(405);

    echo json_encode([
        "status" => "error",
        "message" => "Only DELETE requests are allowed."
    ]);

    exit;
}

// Get JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Get product ID
$productId = (int)($data["product_id"] ?? 0);

// Validate product ID
if ($productId <= 0) {
    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => "Please provide a valid product ID."
    ]);

    exit;
}

// Delete product using prepared statement
$stmt = $conn->prepare("
    DELETE FROM products
    WHERE product_id = ?
");

$stmt->bind_param("i", $productId);

if ($stmt->execute()) {

    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "status" => "success",
            "message" => "Product deleted successfully."
        ]);
    } else {
        http_response_code(404);

        echo json_encode([
            "status" => "error",
            "message" => "Product not found."
        ]);
    }

} else {
    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to delete product."
    ]);
}

$stmt->close();

?>