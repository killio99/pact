<?php
require_once 'db.php';
require_once 'auth.php';
requireLogin();

//sets search to $_GET['search'] if it exists, otherwise its ''
$search = $_GET['search'] ?? '';

$friend_error = '';

//can be current user
$user_id = $_SESSION['user_id'] ?? 0;

// Handle POST actions (delete / update) before loading friends
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    //id is the id of user selected, or the FRQ selected
    $id = $_POST['id'] ?? '';

    //for delete, acceptFR, and rejectFR we have IDs from the row, for sendFR we query them here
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

        // Accepting invite with the id passed in
        // Only the receiver can accept, and only while it's pending
        $stmt = $pdo->prepare("UPDATE friend_requests SET status = 'accepted'
            WHERE request_id = :id AND receiver_id = :user_id AND status = 'pending'");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);


        // makes the row in the friendship table
        // === 1 check makes sure friend_requst status update worked before doing this
        if ($stmt->rowCount() === 1) {

            // The SELECT reads both user ids from the request row, and its result
            // is inserted as the new friendship (no separate lookup needed).
            // Smaller id always goes first, so a pair can't be saved in both orders
            $stmt = $pdo->prepare("INSERT INTO friendships (user_id_1, user_id_2)
                SELECT LEAST(sender_id, receiver_id), GREATEST(sender_id, receiver_id)
                FROM friend_requests WHERE request_id = :id");
            $stmt->execute([':id' => $id]);
        }

        $pdo->commit();
    } else if ($action === 'rejectFR'){

        $stmt = $pdo->prepare("UPDATE friend_requests SET status = 'rejected'
            WHERE request_id = :id AND receiver_id = :user_id AND status = 'pending'");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);

    } else if ($action === 'sendFR'){
        // cleans user input of spaces
        $username = strtolower(trim($_POST['username'] ?? ''));
        
        // see if that user exists, and grab their id
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $friend_id = $stmt->fetchColumn();


        if ($friend_id === $user_id){
            $friend_error = 'You cannot friend yourself!';
        } else if (!$friend_id){
            $friend_error = 'No account found with that username';
        } else{
            // Already friends?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM friendships
                WHERE (user_id_1 = :user_id AND user_id_2 = :friend_id)
                OR (user_id_2 = :user_id AND user_id_1 = :friend_id)");
            $stmt->execute([':user_id' => $user_id, ':friend_id' => $friend_id]);
            $is_friend = $stmt->fetchColumn() > 0;

            if ($is_friend){
                $friend_error = 'Already friends with this user';
            } else {
                // Already a pending request, in either direction?
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM friend_requests
                    WHERE status = 'pending'
                    AND ((sender_id = :user_id AND receiver_id = :friend_id)
                    OR (receiver_id = :user_id AND sender_id = :friend_id))");
                $stmt->execute([':user_id' => $user_id, ':friend_id' => $friend_id]);
                $is_pending = $stmt->fetchColumn() > 0;

                if ($is_pending){
                    $friend_error = 'Request already sent';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO friend_requests (sender_id, receiver_id) VALUES (:user_id, :friend_id)");
                    $stmt->execute([':user_id' => $user_id, ':friend_id' => $friend_id]);
                }
            }   
        }
    } else if ($action === 'cancelFR'){
        $stmt = $pdo->prepare("DELETE FROM friend_requests WHERE request_id = :id AND sender_id = :user_id AND status = 'pending'");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
    }

    // If all went well it refreshes
    if (!$friend_error) {
        header("Location: friends.php");
        exit();
    }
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

// Pending friend requests the user sent (joins on receiver to show who it went to)
$query = "SELECT r.request_id, r.created_at, u.username, u.first_name, u.last_name
    FROM friend_requests r
    INNER JOIN users u ON u.user_id = r.receiver_id
    WHERE r.sender_id = :user_id
    AND r.status = 'pending'
    ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([':user_id' => $user_id]);

$sent_requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <title>Pact Friends</title>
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


                <!-- Form with a text box and single click, no seperate page like in goals -->
                <form method="POST" action="friends.php" class="friendRequest">
                    <input type="hidden" name="action" value="sendFR" />

                    <!-- Text box and button in one row; error goes underneath -->
                    <div class="friend-search">
                        <input type="text" name="username"
                            placeholder="Enter Username..."
                            required/>
                        <button type="submit" class="btn btn-light"> + Add Friend </button>
                    </div>

                    <?php if ($friend_error): ?>
                        <p class="error-text"><?= htmlspecialchars($friend_error) ?></p>
                    <?php endif; ?>
                </form>

            </nav>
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
                    <th>Friended On</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($friends) > 0): ?>

                    <?php foreach ($friends as $friend): ?>

                    <tr>
                        <!-- Opens this friend's goals; their id goes in the URL -->
                        <td>
                            <a href="goals.php?user_id=<?= $friend['user_id'] ?>">
                                <?= htmlspecialchars($friend['username']) ?>
                            </a>
                        </td>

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
        <h3>Incoming</h3>
        <ul>
            <?php if (count($requests) > 0): ?>
                <?php foreach ($requests as $request): ?>
                    <li>
                        <?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?>
                        (<?= htmlspecialchars($request['username']) ?>)

                        <form method="POST" action="friends.php">
                            <input type="hidden" name="id" value="<?= $request['request_id'] ?>">
                            <button type="submit" name="action" value="acceptFR" class="btn btn-sm">Accept</button>
                            <button type="submit" name="action" value="rejectFR" class="btn btn-sm btn-danger">Deny</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li>No pending requests.</li>
            <?php endif; ?>
        </ul>

        <h3>Your Requests</h3>
        <ul>
            <?php if (count($sent_requests) > 0): ?>
                <?php foreach ($sent_requests as $request): ?>
                    <li>
                        <?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?>
                        (<?= htmlspecialchars($request['username']) ?>)

                        <form method="POST" action="friends.php">
                            <input type="hidden" name="id" value="<?= $request['request_id'] ?>">
                            <button type="submit" name="action" value="cancelFR" class="btn btn-sm">Cancel</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li>No sent requests.</li>
            <?php endif; ?>
        </ul>
    </aside>
    </div>
</div>

</body>
</html>