
<?php

require_once "../includes/auth.php";

// Logged-in users should go to the dashboard
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$message = "Public registration is currently disabled. Please contact your system administrator to create an account.";

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registration Disabled | InventoryPro</title>

    <link rel="stylesheet" href="../assets/css/style.css?v=4">
</head>

<body class="auth-body">

    <div class="auth-container">

        <div class="auth-brand">
            <div class="auth-brand-icon">I</div>
            <h1>InventoryPro</h1>
            <p>Inventory Management System</p>
        </div>

        <div class="auth-card">

            <div class="auth-heading">
                <h2>Registration Unavailable</h2>
                <p>Account creation is managed by the administrator.</p>
            </div>

            <div class="auth-error">
                <?php echo htmlspecialchars($message); ?>
            </div>

            <a href="login.php" class="auth-submit-button" style="display:block; text-align:center; text-decoration:none;">
                Back to Login
            </a>

        </div>

        <p class="auth-footer">
            © 2026 InventoryPro. All rights reserved.
        </p>

    </div>

</body>
</html>
