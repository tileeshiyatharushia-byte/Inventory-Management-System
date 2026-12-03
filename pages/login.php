
<?php

require_once "../config/db.php";
require_once "../includes/auth.php";
require_once "../config/mail.php";

$message = "";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $message = "Please enter username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, username, email, password, role
             FROM users
             WHERE username = ?"
        );

        if ($stmt) {

            $stmt->bind_param("s", $username);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($password, $user["password"])) {

                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["role"] = $user["role"];

                    // Prepare role-specific welcome email
                    $roleLabel = ucfirst($user["role"]);

                    if ($user["role"] === "admin") {

                        $emailSubject = "Welcome Admin - InventoryPro";

                        $emailBody = "
                            <h2>Welcome, " . htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") . "!</h2>
                            <p>You have successfully logged in to InventoryPro.</p>
                            <p>Your account role is <strong>Admin</strong>.</p>
                            <p>You can now manage inventory, products, orders and other system activities.</p>
                            <br>
                            <p>Thank you for using InventoryPro!</p>
                        ";

                    } else {

                        $emailSubject = "Welcome Staff - InventoryPro";

                        $emailBody = "
                            <h2>Welcome, " . htmlspecialchars($user["full_name"], ENT_QUOTES, "UTF-8") . "!</h2>
                            <p>You have successfully logged in to InventoryPro.</p>
                            <p>Your account role is <strong>Staff</strong>.</p>
                            <p>You can now access your assigned inventory management tasks.</p>
                            <br>
                            <p>Thank you for using InventoryPro!</p>
                        ";
                    }

                    // Send email without interrupting login
                    if (!empty($user["email"])) {

                        $emailSent = sendEmail(
                            $user["email"],
                            $user["full_name"],
                            $emailSubject,
                            $emailBody
                        );

                        if (!$emailSent) {
                            error_log("Welcome email could not be sent for user ID: " . $user["user_id"]);
                        }

                    } else {
                        error_log("No email address found for user ID: " . $user["user_id"]);
                    }

                    $stmt->close();

                    header("Location: dashboard.php");
                    exit;

                } else {
                    $message = "Invalid username or password.";
                }

            } else {
                $message = "Invalid username or password.";
            }

            $stmt->close();

        } else {
            $message = "Something went wrong. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | InventoryPro</title>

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
                <h2>Welcome Back!</h2>
                <p>Sign in to access your account</p>
            </div>

            <?php if ($message !== ""): ?>
                <div class="auth-error">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="auth-form-group">
                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        autocomplete="username"
                        value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="auth-form-group">
                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="auth-submit-button">
                    Sign In
                </button>

            </form>

            <div class="auth-register-link">
                Don't have an account?
                <a href="register.php">Create an account</a>
            </div>

        </div>

        <p class="auth-footer">
            © 2026 InventoryPro. All rights reserved.
        </p>

    </div>

</body>
</html>
