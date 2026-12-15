<?php
require_once 'db.php';
require_once 'auth.php';

//sets search to $_GET['search'] if it exists, otherwise its ''
$search = $_GET['search'] ?? '';

//can be current user
$user_id = $_SESSION['user_id'] ?? 0;

// Handle POST actions (delete / update) before loading friends
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = $_POST['id'] ?? '';

    if ($action === 'delete') {
        // $id is the other user's id; they can be in either column
        $stmt = $pdo->prepare("DELETE FROM friendships
            WHERE (user_id_1 = :user_id AND user_id_2 = :friend_id)
            OR (user_id_2 = :user_id AND user_id_1 = :friend_id)");
        $stmt->execute([
            ':user_id' => $user_id,
            ':friend_id' => $id
        ]);
    } else if ($action === 'acceptFR'){
        // $id is the request_id; both queries must succeed, or neither is saved. beginTransaction does this
        $pdo->beginTransaction();

        // Accepting invites
        // Only the receiver can accept, and only while it's pending
        $stmt = $pdo->prepare("UPDATE friend_requests SET status = 'accepted'
            WHERE request_id = :id AND receiver_id = :user_id AND status = 'pending'");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);


        // makes the row in the friendship table
        // === 1 check makes sure it worked before doing this
        if ($stmt->rowCount() === 1) {
            // Smaller id always goes first, so a pair can't be saved in both orders
            $stmt = $pdo->prepare("INSERT IGNORE INTO friendships (user_id_1, user_id_2)
                SELECT LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id)
                FROM friend_requests WHERE request_id = :id");
            $stmt->execute([':id' => $id]);
        }

        $pdo->commit(); // 
    } else if ($action === 'rejectFR'){

        $stmt = $pdo->prepare("UPDATE friend_requests SET status = 'rejected'
            WHERE request_id = :id AND receiver_id = :user_id AND status = 'pending'");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);

    } else if ($action === 'sendFR' && $user_id){
        // cleans user input of spaces
        $username = trim($_POST['username'] ?? '');

        // Get the receiver's id (false if the username doesn't exist)
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $friend_id = $stmt->fetchColumn();

        // TODO: Review this!!!!!!!!!!!1

        // REVIRE
        // Stops users from adding themselves; strcasecmp ignores capitalization (0 = same name)
        if ($friend_id && strcasecmp($username, $_SESSION['username']) !== 0) {
            $ids = [':user_id' => $user_id, ':friend_id' => $friend_id];

            // Already friends?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM friendships
                WHERE (user_id_1 = :user_id AND user_id_2 = :friend_id)
                OR (user_id_2 = :user_id AND user_id_1 = :friend_id)");
            $stmt->execute($ids);
            $is_friend = $stmt->fetchColumn() > 0;

            // Already a pending request, in either direction?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM friend_requests
                WHERE status = 'pending'
                AND ((sender_id = :user_id AND receiver_id = :friend_id)
                OR (receiver_id = :user_id AND sender_id = :friend_id))");
            $stmt->execute($ids);
            $is_pending = $stmt->fetchColumn() > 0;

            if (!$is_friend && !$is_pending) {
                $stmt = $pdo->prepare("INSERT INTO friend_requests (sender_id, receiver_id)
                    VALUES (:user_id, :friend_id)");
                $stmt->execute($ids);
            }
        }
    }

    header("Location: friends.php");
    exit();
}

// Search Friends for user
if (!empty($search)) {
    $query = "SELECT u.user_id, u.username, u.email, u.first_name, u.last_name, f.created_at
        FROM friendships f
        INNER JOIN users u
            ON (f.user_id_1 = :user_id AND u.user_id = f.user_id_2)
            OR (f.user_id_2 = :user_id AND u.user_id = f.user_id_1)
        WHERE u.username LIKE :search
        ORDER BY f.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':search' => '%' . $search . '%',
        ':user_id' => $user_id
    ]);
} else {
    $query = "SELECT u.user_id, u.username, u.email, u.first_name, u.last_name, f.created_at
        FROM friendships f
        INNER JOIN users u
            ON (f.user_id_1 = :user_id AND u.user_id = f.user_id_2)
            OR (f.user_id_2 = :user_id AND u.user_id = f.user_id_1)
        ORDER BY f.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':user_id' => $user_id
    ]);
}

$friends = $stmt->fetchAll();

// Pending friend requests sent to the user
$query = "SELECT r.request_id, r.created_at, u.username, u.first_name, u.last_name
    FROM friend_requests r
    INNER JOIN users u ON u.user_id = r.sender_id
    WHERE r.receiver_id = :user_id
    AND r.status = 'pending'
    ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([':user_id' => $user_id]);

$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <title>Pact Friends</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #F8F9FA;
            margin: 0;
            padding: 20px;
            color: #333;
        }

        .layout {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .layout .main {
            flex: 1;
        }

        aside {
            width: 260px;
            background: #f1f1f1;
            padding: 15px;
        }

        aside form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .header {
            background: #426B8C;
            color: white;
            padding: 20px 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 25px;
            margin-top: 20px;
        }

        .btn {
            background: #426B8C;
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            display: inline-block;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 13px;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-danger {
            background: #dc3545;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #f1f1f1;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        input[type="text"] {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 4px;
            flex-grow: 1;
        }
    </style>
</head>

<body>

<div class="header">
    <h1>Pact</h1>
</div>

<div class="card">

    <h2>Friends</h2>

    <!-- friend search bar -->
    <form method="GET" action="friends.php" class="search-bar">

        <input type="text" name="search"
            placeholder="Search friends..."
            value="<?= htmlspecialchars($search) ?>">

        <button type="submit" class="btn">Search</button>

        <?php if (!empty($search)): ?>
            <a href="friends.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>

    </form>

    <div class="layout">
        <div class="main">
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>First</th>
                    <th>Last</th>
                    <th>Friended At</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($friends) > 0): ?>

                    <?php foreach ($friends as $friend): ?>

                    <tr>
                        <td><?= htmlspecialchars($friend['username']) ?></td>

                        <td><?= htmlspecialchars($friend['email']) ?></td>

                        <td><?= htmlspecialchars($friend['first_name']) ?></td>

                        <td><?= htmlspecialchars($friend['last_name']) ?></td>

                        <td><?= date('M j, Y', strtotime($friend['created_at'])) ?></td>

                        <td>
                            <form method="POST" action="friends.php" style="display:inline"
                                onsubmit="return confirm('Remove this friend?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $friend['user_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">No friends found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

    <!-- right hand side column for adding a friend -->
    <aside>
        <h3>Friend Requests</h3>
        <ul>
            <?php if (count($requests) > 0): ?>
                <?php foreach ($requests as $request): ?>
                    <li>
                        <?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?>
                        (<?= htmlspecialchars($request['username']) ?>)
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li>No pending requests.</li>
            <?php endif; ?>
        </ul>
    </aside>
    </div>
</div>

</body>
</html>