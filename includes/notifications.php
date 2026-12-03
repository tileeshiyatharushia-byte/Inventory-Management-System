
<?php

function createNotification($conn, $userId, $title, $message) {

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, title, message)
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Notification prepare failed: " . $conn->error);
    }

    $stmt->bind_param(
        "iss",
        $userId,
        $title,
        $message
    );

    if (!$stmt->execute()) {
        throw new Exception("Notification insert failed: " . $stmt->error);
    }

    $stmt->close();
}

?>
