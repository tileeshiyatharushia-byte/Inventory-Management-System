
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

$message = "";
$messageType = "";

// Add or Update Customer
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customerName = trim($_POST["customer_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    $customerId = isset($_POST["customer_id"])
        ? (int)$_POST["customer_id"]
        : 0;

    if ($customerName === "") {

        $message = "Please enter a customer name.";
        $messageType = "error";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        if ($customerId > 0) {

            // Update Customer
            $stmt = $conn->prepare("
                UPDATE customers
                SET customer_name = ?,
                    email = ?,
                    phone = ?,
                    address = ?
                WHERE customer_id = ?
            ");

            $stmt->bind_param(
                "ssssi",
                $customerName,
                $email,
                $phone,
                $address,
                $customerId
            );

        } else {

            // Add Customer
            $stmt = $conn->prepare("
                INSERT INTO customers
                (customer_name, email, phone, address)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssss",
                $customerName,
                $email,
                $phone,
                $address
            );
        }

        if ($stmt->execute()) {

            $stmt->close();

            $status = ($customerId > 0) ? "updated" : "added";

            header("Location: customers.php?message=" . $status);
            exit;

        } else {

            $message = "Unable to save customer details.";
            $messageType = "error";

            $stmt->close();
        }
    }
}

// Delete Customer
if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {

    $customerId = (int)$_GET["delete"];

    $stmt = $conn->prepare("
        DELETE FROM customers
        WHERE customer_id = ?
    ");

    $stmt->bind_param("i", $customerId);

    if ($stmt->execute()) {

        if ($stmt->affected_rows > 0) {

            $stmt->close();

            header("Location: customers.php?message=deleted");
            exit;

        } else {

            $message = "Customer not found.";
            $messageType = "error";
        }

    } else {

        $message = "Cannot delete this customer. The customer may have existing orders.";
        $messageType = "error";
    }

    $stmt->close();
}

// Edit Customer
$editCustomer = null;

if (isset($_GET["edit"]) && is_numeric($_GET["edit"])) {

    $customerId = (int)$_GET["edit"];

    $stmt = $conn->prepare("
        SELECT *
        FROM customers
        WHERE customer_id = ?
    ");

    $stmt->bind_param("i", $customerId);
    $stmt->execute();

    $editCustomer = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Status Messages
if (isset($_GET["message"])) {

    $messages = [
        "added" => "Customer added successfully!",
        "updated" => "Customer updated successfully!",
        "deleted" => "Customer deleted successfully!"
    ];

    $message = $messages[$_GET["message"]] ?? "";

    if ($message !== "") {
        $messageType = "success";
    }
}

// Get All Customers
$customers = $conn->query("
    SELECT *
    FROM customers
    ORDER BY customer_id DESC
");

$totalCustomers = 0;

if ($customers) {
    $totalCustomers = $customers->num_rows;
}

// Load shared layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Customer Management</h2>
        <p>Manage customer information and maintain your customer records.</p>
    </section>

    <!-- Customer Overview -->
    <section class="stats-section">

        <h2>Customer Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Customers</h3>
                <p><?php echo $totalCustomers; ?></p>
            </div>

        </div>

    </section>

    <!-- Add / Edit Customer -->
    <section class="dashboard-table-section">

        <h2>
            <?php echo $editCustomer ? "Edit Customer" : "Add New Customer"; ?>
        </h2>

        <?php if ($message !== ""): ?>

            <p class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <div class="chart-card customer-form-card">

            <form method="POST" action="customers.php">

                <?php if ($editCustomer): ?>

                    <input
                        type="hidden"
                        name="customer_id"
                        value="<?php echo (int)$editCustomer["customer_id"]; ?>"
                    >

                <?php endif; ?>

                <label for="customer_name">Customer Name</label>

                <input
                    type="text"
                    id="customer_name"
                    name="customer_name"
                    value="<?php echo htmlspecialchars($editCustomer["customer_name"] ?? ""); ?>"
                    placeholder="Enter customer name"
                    required
                >

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($editCustomer["email"] ?? ""); ?>"
                    placeholder="example@email.com"
                >

                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($editCustomer["phone"] ?? ""); ?>"
                    placeholder="Enter phone number"
                >

                <label for="address">Address</label>

                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    placeholder="Enter customer address"
                ><?php echo htmlspecialchars($editCustomer["address"] ?? ""); ?></textarea>

                <div class="customer-form-actions">

                    <button type="submit">
                        <?php echo $editCustomer ? "Update Customer" : "Add Customer"; ?>
                    </button>

                    <?php if ($editCustomer): ?>

                        <a href="customers.php" class="cancel-link">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </section>

    <!-- Customer List -->
    <section class="dashboard-table-section">

        <h2>Customer List</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Customer Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($customers && $customers->num_rows > 0): ?>

                        <?php while ($customer = $customers->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$customer["customer_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($customer["customer_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($customer["email"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($customer["phone"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($customer["address"] ?? ""); ?>
                                </td>

                                <td class="customer-actions">

                                    <a href="customers.php?edit=<?php echo (int)$customer["customer_id"]; ?>">
                                        Edit
                                    </a>

                                    <a
                                        href="customers.php?delete=<?php echo (int)$customer["customer_id"]; ?>"
                                        onclick="return confirm('Are you sure you want to delete this customer?');"
                                        class="delete-link"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No customers found.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

<?php

require_once "../includes/footer.php";

?>
