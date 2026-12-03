<?php

require_once __DIR__ . "/../../includes/auth.php";

// Check whether the user is logged in
function requireApiAuth() {

    if (!isset($_SESSION["user_id"])) {

        http_response_code(401);

        echo json_encode([
            "status" => "error",
            "message" => "Authentication required. Please log in."
        ]);

        exit;
    }
}

// Check user role for API access
function requireApiRole($allowedRoles) {

    requireApiAuth();

    if (
        !isset($_SESSION["role"]) ||
        !in_array($_SESSION["role"], $allowedRoles, true)
    ) {

        http_response_code(403);

        echo json_encode([
            "status" => "error",
            "message" => "Access denied. You do not have permission."
        ]);

        exit;
    }
}

?>