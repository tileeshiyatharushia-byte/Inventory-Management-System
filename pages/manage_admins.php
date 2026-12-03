
<?php

require_once "../includes/role_check.php";
requireRole(["admin"]);

require_once "../includes/csrf.php";
require_once "../config/db.php";

// Verify CSRF token for POST requests
verifyCsrfToken();

$message = "";
$messageType = "";

// Create Admin Account
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (
        $fullName === "" ||
        $username === "" ||
        $email === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {
        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        $check = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE username = ? OR email = ?
        ");

        if ($check) {

            $check->bind_param("ss", $username, $email);
            $check->execute();

            $result = $check->get_result();

            if ($result->num_rows > 0) {

                $message = "Username or email already exists.";
                $messageType = "error";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $role = "admin";

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (full_name, username, email, password, role)
                    VALUES (?, ?, ?, ?, ?)
                ");

                if ($stmt) {

                    $stmt->bind_param(
                        "sssss",
                        $fullName,
                        $username,
                        $email,
                        $hashedPassword,
                        $role
                    );

                    if ($stmt->execute()) {

                        $stmt->close();
                        $check->close();

                        header("Location: manage_admins.php?message=created");
                        exit;

                    } else {

                        $message = "Unable to create admin account.";
                        $messageType = "error";
                    }

                    $stmt->close();

                } else {

                    $message = "Something went wrong. Please try again.";
                    $messageType = "error";
                }
            }

            $check->close();

        } else {

            $message = "Unable to check user details.";
            $messageType = "error";
        }
    }
}

// Success message
if (isset($_GET["message"]) && $_GET["message"] === "created") {
    $message = "Admin account created successfully!";
    $messageType = "success";
}

// Get admin accounts
$adminResult = $conn->query("
    SELECT user_id, full_name, username, email, created_at
    FROM users
    WHERE role = 'admin'
    ORDER BY user_id DESC
");

require_once "../includes/header.php";

?>

<div class="products-page">

    <div class="products-heading">
        <div>
            <h1>Admin Management</h1>
            <p>Create and manage administrator accounts.</p>
        </div>
    </div>

    <?php if ($message !== ""): ?>
        <div class="product-message <?php echo htmlspecialchars($messageType); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <section class="product-form-card">

        <div class="product-section-heading">
            <h2>Create New Admin Account</h2>
            <p>Enter the details to create an administrator login account.</p>
        </div>

        <form method="POST">

        <input
    type="hidden"
    name="csrf_token"
    value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
>

    <input
        type="hidden"
        name="csrf_token"
        value="<?php echo htmlspecialchars(generateCsrfToken()); ?>"
    >

            <div class="product-form-grid">

                <div class="product-field">
                    <label>Full Name</label>
                    <input type="text" name="full_name"
                        placeholder="Enter full name" required>
                </div>

                <div class="product-field">
                    <label>Username</label>
                    <input type="text" name="username"
                        placeholder="Enter username" required>
                </div>

                <div class="product-field">
                    <label>Email Address</label>
                    <input type="email" name="email"
                        placeholder="Enter email address" required>
                </div>

                <div class="product-field">
                    <label>Password</label>
                    <input type="password" name="password"
                        placeholder="Minimum 8 characters"
                        autocomplete="new-password" required>
                </div>

                <div class="product-field">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password"
                        placeholder="Re-enter password"
                        autocomplete="new-password" required>
                </div>

            </div>

            <div class="product-form-actions">
                <button type="submit" class="product-primary-button">
                    + Create Admin Account
                </button>
            </div>

        </form>

    </section>

    <section class="product-form-card">

        <div class="product-section-heading">
            <h2>Registered Admins</h2>
            <p>View all administrator accounts in the system.</p>
        </div>

        <div class="product-table-wrapper">

            <table class="product-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Created Date</th>
                        <th>Role</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($adminResult && $adminResult->num_rows > 0): ?>

                        <?php while ($admin = $adminResult->fetch_assoc()): ?>

                            <tr>
                                <td>#<?php echo (int)$admin["user_id"]; ?></td>

                                <td><?php echo htmlspecialchars($admin["full_name"]); ?></td>

                                <td><?php echo htmlspecialchars($admin["username"]); ?></td>

                                <td><?php echo htmlspecialchars($admin["email"]); ?></td>

                                <td><?php echo htmlspecialchars($admin["created_at"]); ?></td>

                                <td>
                                    <span class="status-badge status-completed">
                                        Admin
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="product-empty">
                                No admin accounts found.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php require_once "../includes/footer.php"; ?>
