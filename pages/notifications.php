
<?php

require_once "../includes/role_check.php";
requireRole(["admin", "staff"]);

require_once "../config/db.php";

$userId = (int)$_SESSION["user_id"];

// Mark Notification as Read
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mark_read"])) {

    $notificationId = (int)($_POST["notification_id"] ?? 0);

    if ($notificationId > 0) {

        $updateStmt = $conn->prepare("
            UPDATE notifications
            SET is_read = 1
            WHERE notification_id = ? AND user_id = ?
        ");

        $updateStmt->bind_param("ii", $notificationId, $userId);
        $updateStmt->execute();
        $updateStmt->close();
    }

    header("Location: notifications.php");
    exit;
}

// Get User Notifications
$stmt = $conn->prepare("
    SELECT notification_id, title, message, is_read, created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$result = $stmt->get_result();

$totalNotifications = $result->num_rows;
$notifications = [];
$unreadCount = 0;

while ($notification = $result->fetch_assoc()) {

    $notifications[] = $notification;

    if ((int)$notification["is_read"] === 0) {
        $unreadCount++;
    }
}

$readCount = $totalNotifications - $unreadCount;

// Load Shared Layout
require_once "../includes/header.php";

?>

<div class="dashboard-container">

    <section class="welcome-section">
        <h2>My Notifications</h2>
        <p>Stay updated with your orders, inventory and system activities.</p>
    </section>

    <!-- Notification Statistics -->
    <section class="stats-section">

        <div class="stats-container">

            <div class="stat-card">
                <h3>Total Notifications</h3>
                <p><?php echo $totalNotifications; ?></p>
            </div>

            <div class="stat-card">
                <h3>Unread Notifications</h3>
                <p><?php echo $unreadCount; ?></p>
            </div>

            <div class="stat-card">
                <h3>Read Notifications</h3>
                <p><?php echo $readCount; ?></p>
            </div>

        </div>

    </section>

    <!-- Notifications List -->
    <section class="dashboard-table-section">

        <h2>Recent Notifications</h2>

        <div class="notifications-list">

            <?php if (!empty($notifications)): ?>

                <?php foreach ($notifications as $notification): ?>

                    <div class="notification-card <?php echo (int)$notification["is_read"] === 0 ? "notification-unread" : "notification-read"; ?>">

                        <div class="notification-card-content">

                            <div class="notification-card-heading">

                                <h3>
                                    <?php echo htmlspecialchars($notification["title"]); ?>
                                </h3>

                                <span class="notification-status <?php echo (int)$notification["is_read"] === 0 ? "unread" : "read"; ?>">
                                    <?php echo (int)$notification["is_read"] === 0 ? "Unread" : "Read"; ?>
                                </span>

                            </div>

                            <p>
                                <?php echo htmlspecialchars($notification["message"]); ?>
                            </p>

                            <small>
                                <?php echo htmlspecialchars($notification["created_at"]); ?>
                            </small>

                        </div>

                        <?php if ((int)$notification["is_read"] === 0): ?>

                            <form method="POST" action="notifications.php">

                                <input
                                    type="hidden"
                                    name="notification_id"
                                    value="<?php echo (int)$notification["notification_id"]; ?>"
                                >

                                <button type="submit" name="mark_read">
                                    Mark as Read
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-notifications">
                    <h3>No Notifications Yet</h3>
                    <p>You are all caught up! New notifications will appear here.</p>
                </div>

            <?php endif; ?>

        </div>

    </section>

</div>

<?php

$stmt->close();

require_once "../includes/footer.php";

?>
