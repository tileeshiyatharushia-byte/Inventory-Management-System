
<?php

require_once "../includes/role_check.php";
requireRole(["admin"]);

require_once "../config/db.php";

$message = "";
$messageType = "";

// Add or Update Category
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $categoryName = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $categoryId = isset($_POST["category_id"])
        ? (int)$_POST["category_id"]
        : 0;

    if ($categoryName === "") {

        $message = "Please enter a category name.";
        $messageType = "error";

    } else {

        if ($categoryId > 0) {

            // Update category
            $stmt = $conn->prepare("
                UPDATE categories
                SET category_name = ?, description = ?
                WHERE category_id = ?
            ");

            $stmt->bind_param(
                "ssi",
                $categoryName,
                $description,
                $categoryId
            );

        } else {

            // Add category
            $stmt = $conn->prepare("
                INSERT INTO categories (category_name, description)
                VALUES (?, ?)
            ");

            $stmt->bind_param("ss", $categoryName, $description);
        }

        if ($stmt->execute()) {

            $stmt->close();

            header(
                "Location: categories.php?message=" .
                ($categoryId > 0 ? "updated" : "added")
            );

            exit;

        } else {

            $message = "Unable to save category. Check whether the category already exists.";
            $messageType = "error";

            $stmt->close();
        }
    }
}

// Delete category
if (isset($_GET["delete"]) && is_numeric($_GET["delete"])) {

    $categoryId = (int)$_GET["delete"];

    $stmt = $conn->prepare("
        DELETE FROM categories
        WHERE category_id = ?
    ");

    $stmt->bind_param("i", $categoryId);

    if ($stmt->execute()) {

        if ($stmt->affected_rows > 0) {

            $stmt->close();

            header("Location: categories.php?message=deleted");
            exit;

        } else {

            $message = "Category not found.";
            $messageType = "error";
        }

    } else {

        $message = "Cannot delete this category. It may be used by existing products.";
        $messageType = "error";
    }

    $stmt->close();
}

// Edit category - get existing details
$editCategory = null;

if (isset($_GET["edit"]) && is_numeric($_GET["edit"])) {

    $categoryId = (int)$_GET["edit"];

    $stmt = $conn->prepare("
        SELECT *
        FROM categories
        WHERE category_id = ?
    ");

    $stmt->bind_param("i", $categoryId);
    $stmt->execute();

    $editCategory = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

// Status messages
if (isset($_GET["message"])) {

    $messages = [
        "added" => "Category added successfully!",
        "updated" => "Category updated successfully!",
        "deleted" => "Category deleted successfully!"
    ];

    $message = $messages[$_GET["message"]] ?? "";
    if ($message !== "") {
        $messageType = "success";
    }
}

// Get all categories
$categories = $conn->query("
    SELECT *
    FROM categories
    ORDER BY category_id DESC
");

$totalCategories = 0;

if ($categories) {
    $totalCategories = $categories->num_rows;
}

// Load shared layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>Category Management</h2>
        <p>Create, update and organize product categories.</p>
    </section>

    <!-- Category Overview -->
    <section class="stats-section">

        <h2>Category Overview</h2>

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Categories</h3>
                <p><?php echo $totalCategories; ?></p>
            </div>

        </div>

    </section>

    <!-- Add / Edit Category -->
    <section class="dashboard-table-section">

        <h2>
            <?php echo $editCategory ? "Edit Category" : "Add New Category"; ?>
        </h2>

        <?php if ($message !== ""): ?>

            <p class="<?php echo $messageType === 'success' ? 'success-message' : 'error-message'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <div class="chart-card category-form-card">

            <form method="POST" action="categories.php">

                <?php if ($editCategory): ?>

                    <input
                        type="hidden"
                        name="category_id"
                        value="<?php echo (int)$editCategory["category_id"]; ?>"
                    >

                <?php endif; ?>

                <label for="category_name">Category Name</label>

                <input
                    type="text"
                    id="category_name"
                    name="category_name"
                    value="<?php echo htmlspecialchars($editCategory["category_name"] ?? ""); ?>"
                    placeholder="Enter category name"
                    required
                >

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="Enter category description"
                ><?php echo htmlspecialchars($editCategory["description"] ?? ""); ?></textarea>

                <div class="category-form-actions">

                    <button type="submit">
                        <?php echo $editCategory ? "Update Category" : "Add Category"; ?>
                    </button>

                    <?php if ($editCategory): ?>

                        <a href="categories.php" class="cancel-link">
                            Cancel
                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </section>

    <!-- Category List -->
    <section class="dashboard-table-section">

        <h2>Category List</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Category ID</th>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($categories && $categories->num_rows > 0): ?>

                        <?php while ($category = $categories->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?php echo (int)$category["category_id"]; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($category["category_name"]); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($category["description"] ?? ""); ?>
                                </td>

                                <td class="category-actions">

                                    <a href="categories.php?edit=<?php echo (int)$category["category_id"]; ?>">
                                        Edit
                                    </a>

                                    <a
                                        href="categories.php?delete=<?php echo (int)$category["category_id"]; ?>"
                                        onclick="return confirm('Are you sure you want to delete this category?');"
                                        class="delete-link"
                                    >
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">No categories found.</td>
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
