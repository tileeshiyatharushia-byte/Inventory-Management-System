
<?php

header("Content-Type: application/json");

require_once "../config/db.php";

require_once __DIR__ . "/middleware/auth.php";

requireApiAuth();

// Get all products
$sql = "
    SELECT
        product_id,
        product_name,
        sku,
        selling_price,
        quantity
    FROM products
";

$result = $conn->query($sql);

$products = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }

    echo json_encode([
        "status" => "success",
        "data" => $products
    ]);
} else {
    http_response_code(500);

    echo json_encode([
        "status" => "error",
        "message" => "Failed to retrieve products."
    ]);
}

?>
