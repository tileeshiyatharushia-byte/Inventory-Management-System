
<?php

require_once __DIR__ . "/auth.php";

// Generate CSRF token
function generateCsrfToken() {

    if (empty($_SESSION["csrf_token"])) {

        $_SESSION["csrf_token"] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION["csrf_token"];
}

// Verify CSRF token
function verifyCsrfToken() {

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        return;
    }

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (
        !is_string($submittedToken) ||
        empty($_SESSION["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid security token. Please refresh the page and try again.");
    }
}

?>
