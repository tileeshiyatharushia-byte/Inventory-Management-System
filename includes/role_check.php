
<?php

require_once __DIR__ . "/auth.php";

function requireRole($allowedRoles) {

    // Check whether the user is logged in
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }

    // Check whether the user has permission
    if (!in_array($_SESSION["role"], $allowedRoles, true)) {
        http_response_code(403);
        exit("Access Denied! You do not have permission to access this page.");
    }
}

?>
