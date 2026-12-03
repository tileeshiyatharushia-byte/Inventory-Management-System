
<?php

require_once "../includes/role_check.php";
requireRole(["admin"]);

require_once "../config/db.php";

$message = "";
$messageType = "";

// Add or Update Supplier
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $supplierName = trim($_POST["supplier_name"] ?? "");
    $contactPerson = trim($_POST["contact_person"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");

    $supplierId = isset($_POST["supplier_id"])
        ? (int)$_POST["supplier_id"]
        : 0;

    if ($supplierName === "") {

        $message = "Please enter a supplier name.";
        $messageType = "error";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        if ($supplierId > 0) {

            // Update Supplier
            $stmt = $conn->prepare("
                UPDATE suppliers
                SET supplier_name = ?,
                    contact_person = ?,
                    email = ?,
                    phone = ?,
                    address = ?
                WHERE supplier_id = ?
            ");

            $stmt->bind_param(
                "sssssi",
                $supplierName,
                $contactPerson,
                $email,
                $phone,
                $address,
                $supplierId
            );

        } else {

            // Add Supplier
            $stmt = $conn->prepare("
                INSERT INTO suppliers
                (supplier_name, contact_person, email, phone, address)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "sssss",
                $supplierName,
                $contactPerson,
                $email,
                $phone,
                $address
            );
        }

        if ($stmt->execute()) {

            $stmt->close();

            $status = ($supplierId > 0) ? "updated" : "added";

            header("Location: suppliers.php?message=" . $status);
            exit;

        } else {

            $message = "Unable to save supplier details.";
            $messageType = "error";

            $stmt->close();
        }
    }
}

// Delete Supplier
if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {

    $supplierId = (int)$_GET["delete"];

    $stmt = $conn->prepare("
        DELETE FROM suppliers
        WHERE supplier_id = ?
    ");

    $stmt->bind_param("i", $supplierId);

    if ($stmt->execute()) {

        if ($stmt->affected_rows > 0) {

            $stmt->close();

            header("Location: suppliers.php?message=deleted");
            exit;

        } else {

            $message = "Supplier not found.";
            $messageType = "error";
        }

    } else {

        $message = "Cannot delete this supplier. It may be linked to existing products.";
        $messageType = "error";
    }

    $stmt->close();
}

// Edit Supplier
$editSupplier = null;

if (isset($_GET["edit"]) && is_numeric($_GET["edit"])) {

    $supplierId = (int)$_GET["edit"];

    $stmt = $conn->prepare("
        SELECT *
        FROM suppliers
        WHERE supplier_id = ?
    ");

    $stmt->bind_param("i", $supplierId);
    $stmt->execute();

    $editSupplier = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Status Messages
if (isset($_GET["message"])) {

    $messages = [
        "added" => "Supplier added successfully!",
        "updated" => "Supplier updated successfully!",
        "deleted" => "Supplier deleted successfully!"
    ];

    $message = $messages[$_GET["message"]] ?? "";

    if ($message !== "") {
        $messageType = "success";
    }
}

// Get All Suppliers
$suppliers = $conn->query("
    SELECT *
    FROM suppliers
    ORDER BY supplier_id DESC
");

$totalSuppliers = 0;

if ($suppliers) {
    $totalSuppliers = $suppliers->num_rows;
}

// Load shared layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Supplier Management</h2>
        <p>Manage supplier details and maintain your supplier records.</p>
    </section>

    <!-- Supplier Overview -->
    <section class="stats-section">

        <h2>Supplier Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Suppliers</h3>
                <p><?php echo $totalSuppliers; ?></p>
            </div>

        </div>

    </section>

    <!-- Add / Edit Supplier -->
    <section class="dashboard-table-section">

        <h2>
            <?php echo $editSupplier ? "Edit Supplier" : "Add New Supplier"; ?>
        </h2>

        <?php if ($message !== ""): ?>

            <p class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <div class="chart-card supplier-form-card">

            <form method="POST" action="suppliers.php">

                <?php if ($editSupplier): ?>

                    <input
                        type="hidden"
                        name="supplier_id"
                        value="<?php echo (int)$editSupplier["supplier_id"]; ?>"
                    >

                <?php endif; ?>

                <label for="supplier_name">Supplier Name</label>

                <input
                    type="text"
                    id="supplier_name"
                    name="supplier_name"
                    value="<?php echo htmlspecialchars($editSupplier["supplier_name"] ?? ""); ?>"
                    placeholder="Enter supplier name"
                    required
                >

                <label for="contact_person">Contact Person</label>

                <input
                    type="text"
                    id="contact_person"
                    name="contact_person"
                    value="<?php echo htmlspecialchars($editSupplier["contact_person"] ?? ""); ?>"
                    placeholder="Enter contact person"
                >

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($editSupplier["email"] ?? ""); ?>"
                    placeholder="example@email.com"
                >

                <label for="phone">Phone Number</label>

                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($editSupplier["phone"] ?? ""); ?>"
                    placeholder="Enter phone number"
                >

                <label for="address">Address</label>

                <textarea
                    id="address"
                    name="address"
                    rows="3"
                    placeholder="Enter supplier address"
                ><?php echo htmlspecialchars($editSupplier["address"] ?? ""); ?></textarea>

                <div class="supplier-form-actions">

                    <button type="submit">
                        <?php echo $editSupplier ? "Update Supplier" : "Add Supplier"; ?>
                    </button>

                    <?php if ($editSupplier): ?>

                        <a href="suppliers.php" class="cancel-link">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </section>

    <!-- Supplier List -->
    <section class="dashboard-table-section">

        <h2>Supplier List</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Supplier ID</th>
                        <th>Supplier Name</th>
                        <th>Contact Person</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($suppliers && $suppliers->num_rows > 0): ?>

                        <?php while ($supplier = $suppliers->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$supplier["supplier_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($supplier["supplier_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($supplier["contact_person"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($supplier["email"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($supplier["phone"] ?? ""); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($supplier["address"] ?? ""); ?>
                                </td>

                                <td class="supplier-actions">

                                    <a href="suppliers.php?edit=<?php echo (int)$supplier["supplier_id"]; ?>">
                                        Edit
                                    </a>

                                    <a
                                        href="suppliers.php?delete=<?php echo (int)$supplier["supplier_id"]; ?>"
                                        onclick="return confirm('Are you sure you want to delete this supplier?');"
                                        class="delete-link"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">No suppliers found.</td>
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
