
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userRole = $_SESSION["role"] ?? "";
$userName = $_SESSION["full_name"] ?? "User";
$currentPage = basename($_SERVER["PHP_SELF"]);

$menuItems = [
    [
        "name" => "Dashboard",
        "icon" => "▦",
        "url" => "dashboard.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Products",
        "icon" => "▣",
        "url" => "products.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Categories",
        "icon" => "▤",
        "url" => "categories.php",
        "roles" => ["admin"]
    ],
    [
        "name" => "Suppliers",
        "icon" => "♧",
        "url" => "suppliers.php",
        "roles" => ["admin"]
    ],
    [
        "name" => "Customers",
        "icon" => "♙",
        "url" => "customers.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Orders",
        "icon" => "🛒",
        "url" => "orders.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Inventory",
        "icon" => "▦",
        "url" => "inventory.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Notifications",
        "icon" => "♧",
        "url" => "notifications.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Sales Reports",
        "icon" => "▥",
        "url" => "sales_report.php",
        "roles" => ["admin", "staff"]
    ],
    [
        "name" => "Admin Panel",
        "icon" => "⚙",
        "url" => "admin_panel.php",
        "roles" => ["admin"]
    ],
    [
       "name" => "Staff Management",
       "icon" => "♙",
       "url" => "manage_staff.php",
       "roles" => ["admin"]
    ],
    [
    "name" => "Admin Management",
    "icon" => "⚙",
    "url" => "manage_admins.php",
    "roles" => ["admin"]
],
    [
        "name" => "Staff Panel",
        "icon" => "⚙",
        "url" => "staff_panel.php",
        "roles" => ["staff"]
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management System</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=3">
</head>
<body>

<div class="app-layout">

    <aside class="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">I</div>
            <div>
                <h2>InventoryPro</h2>
                <span>Management System</span>
            </div>
        </div>

        <div class="sidebar-user">
            <div class="user-avatar">
                <?php echo strtoupper(substr($userName, 0, 1)); ?>
            </div>

            <div>
                <strong>
                    <?php echo htmlspecialchars($userName); ?>
                </strong>
                <span>
                    <?php echo htmlspecialchars(ucfirst($userRole)); ?> Account
                </span>
            </div>
        </div>

        <nav class="sidebar-navigation">

            <p class="menu-heading">MAIN MENU</p>

            <?php foreach ($menuItems as $item): ?>

                <?php if (in_array($userRole, $item["roles"], true)): ?>

                    <a
                        href="<?php echo htmlspecialchars($item["url"]); ?>"
                        class="sidebar-link <?php echo $currentPage === $item["url"] ? "active" : ""; ?>"
                    >

                        <span class="menu-icon">
                            <?php echo $item["icon"]; ?>
                        </span>

                        <span>
                            <?php echo htmlspecialchars($item["name"]); ?>
                        </span>

                    </a>

                <?php endif; ?>

            <?php endforeach; ?>

        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php" class="sidebar-logout">
                <span>↪</span>
                Logout
            </a>
        </div>

    </aside>

    <div class="main-area">

        <header class="topbar">
            <div>
                <h3>
                    <?php echo htmlspecialchars(ucwords(str_replace("_", " ", pathinfo($currentPage, PATHINFO_FILENAME)))); ?>
                </h3>
                <p>Welcome to your workspace</p>
            </div>

            <div class="topbar-user">
                <span><?php echo htmlspecialchars($userName); ?></span>
                <div class="topbar-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
            </div>
        </header>

        <main class="page-content">
