<?php
require_once 'db.php';
require_once 'auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Your notifications, newest first, with who sent each one
$stmt = $pdo->prepare("SELECT n.message, n.is_read, n.sent_at, u.username
    FROM notifications n
    INNER JOIN users u ON u.user_id = n.sender_id
    WHERE n.receiver_id = :user_id
    ORDER BY n.sent_at DESC");
$stmt->execute([':user_id' => $user_id]);
$notifications = $stmt->fetchAll();

// Mark them read after fetching, so this visit still shows which were new
$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE receiver_id = :user_id AND is_read = 0");
$stmt->execute([':user_id' => $user_id]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pact Notifications</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <!-- Main bar for goals, friends, notifications, add goal -->
    <div class="header">

        <details class="logo-menu">
        <summary class="rubik">PACT</summary>

            <div class="logo-dropdown">
                <a href="logout.php">Log Out</a>
            </div>
        </details>

            <nav class="nav-bar">

                <a href="goals.php" class="nav-link">
                    Goals
                </a>

                <a href="friends.php" class="nav-link">
                    Friends
                </a>

                <a href="notifications.php" class="nav-icon" title="Notifications">
                    <img src="img/notification.png" alt="Notifications">
                </a>

                <a href="add_goal.php" class="btn btn-light">
                    + Add Goal
                </a>

            </nav>
    </div>

    <div class="card">

        <h2>Notifications</h2>

        <ul class="notif-list">
            <?php if (count($notifications) > 0): ?>

                <?php foreach ($notifications as $notification): ?>
                    <!-- Unread ones are bold -->
                    <li class="<?= $notification['is_read'] ? '' : 'unread' ?>">
                        <?= htmlspecialchars($notification['message']) ?>
                        <small><?= date('M j, g:i a', strtotime($notification['sent_at'])) ?></small>
                    </li>
                <?php endforeach; ?>

            <?php else: ?>
                <li>No notifications yet.</li>
            <?php endif; ?>
        </ul>

    </div>
</body>
</html>
