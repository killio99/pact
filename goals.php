<?php
require_once 'db.php';
require_once 'auth.php';
requireLogin();

//sets search to $_GET['search'] if it exists, otherwise its ''
$search = $_GET['search'] ?? '';

// Logged-in user; the only id used for changes (POST actions)
$user_id = $_SESSION['user_id'] ?? 0;

// Whose goals to show: a friend's id from the URL, or your own
$viewing_id = (int)($_GET['user_id'] ?? $user_id);
$is_owner   = ($viewing_id === (int)$user_id);

// Viewing someone else? Only allowed if you're friends (also gets their name)
if (!$is_owner) {
    $stmt = $pdo->prepare("SELECT u.username FROM users u
        INNER JOIN friendships f
            ON (f.user_id_1 = :user_id AND f.user_id_2 = u.user_id)
            OR (f.user_id_2 = :user_id AND f.user_id_1 = u.user_id)
        WHERE u.user_id = :viewing_id");
    $stmt->execute([':user_id' => $user_id, ':viewing_id' => $viewing_id]);
    $viewing_name = $stmt->fetchColumn();

    if (!$viewing_name) {
        header("Location: friends.php");
        exit();
    }
}

// Handle POST actions (delete / update) before loading goals
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = $_POST['id'] ?? '';

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM goals WHERE goal_id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
    }

    if ($action === 'increment') {
        // Increase current progress by 1
        $stmt = $pdo->prepare("UPDATE goals
                            SET metric_current = metric_current + 1
                            WHERE goal_id = :id
                            AND user_id = :user_id
                            AND metric_current IS NOT NULL
                            AND (metric_current < metric_target OR metric_target IS NULL)");
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);

        // Check if goal has reached its target
        $stmt = $pdo->prepare("UPDATE goals
                            SET completed_date = NOW()
                            WHERE goal_id = :id
                            AND user_id = :user_id
                            AND metric_current >= metric_target
                            AND metric_target IS NOT NULL
                            AND completed_date IS NULL");
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
         ]);
    }

    if ($action === 'decrement') {
        // Decrease current progress by 1, never below 0
        $stmt = $pdo->prepare("UPDATE goals
                            SET metric_current = metric_current - 1
                            WHERE goal_id = :id
                            AND user_id = :user_id
                            AND metric_current > 0");
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);
    }

    if ($action === 'complete') {
        // Goals without a metric are finished by hand; moves it to Goal History
        $stmt = $pdo->prepare("UPDATE goals
                            SET completed_date = NOW()
                            WHERE goal_id = :id
                            AND user_id = :user_id
                            AND metric_current IS NULL
                            AND metric_target IS NULL
                            AND completed_date IS NULL");
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $user_id
        ]);
    }

    header("Location: goals.php");
    exit();
}

// Active goals; an empty search becomes '%%', which matches every title
$query = "SELECT * FROM goals
          WHERE title LIKE :search
          AND user_id = :user_id
          AND completed_date IS NULL
          ORDER BY goal_id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([
    ':search' => '%' . $search . '%',
    ':user_id' => $viewing_id
]);

$goals = $stmt->fetchAll();

// Get completed goals for Goal History
$historyQuery = "SELECT * FROM goals
                 WHERE user_id = :user_id
                 AND completed_date IS NOT NULL
                 ORDER BY completed_date DESC";

$historyStmt = $pdo->prepare($historyQuery);
$historyStmt->execute([':user_id' => $viewing_id]);

$completedGoals = $historyStmt->fetchAll();




// Only fetch once per login; reloads reuse the saved quote
if (empty($_SESSION['quote'])) {
    // randomquotes gives a new quote each call (/v2/quotes always returns the same one)
    $ch = curl_init('https://api.api-ninjas.com/v2/randomquotes?categories=inspirational');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['X-Api-Key: ' . ($env['QUOTES_API_KEY'] ?? '')],
        CURLOPT_RETURNTRANSFER => true,   // return the JSON instead of printing it
        CURLOPT_TIMEOUT        => 3,      // don't hang the page if the API is slow
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    // The API returns an array of quotes; take the first
    $data = json_decode($response ?: '', true);
    if (!empty($data[0]['quote'])) {
        $_SESSION['quote'] = $data[0];
    } else {
        // No response: pick a random quote from the backup list
        $backup_quotes = require 'backup_quotes.php';
        $_SESSION['quote'] = $backup_quotes[array_rand($backup_quotes)];
    }
}

$quote = $_SESSION['quote'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pact Goal Manager</title>
    <link rel="stylesheet" href="styles.css">

</head>

<body>
     <!-- Main bar for goals, friends, add goal -->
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

                <?php if ($is_owner): ?>
                    <a href="add_goal.php" class="btn btn-light">
                        + Add Goal
                    </a>
                <?php endif; ?>

            </nav>
    </div>

    <!-- Quote sits above the layout so it isn't a flex column -->
    <?php if ($quote): ?>
        <p class="quote">
            "<?= htmlspecialchars($quote['quote']) ?>"
            <span>— <?= htmlspecialchars($quote['author']) ?></span>
        </p>
    <?php endif; ?>

    <!-- container for goal sections -->
    <div class="layout">

        <div class="card">

            <h2><?= $is_owner ? 'Goal Management' : htmlspecialchars($viewing_name) . "'s Goals" ?></h2>

            <!-- Search goals -->
            <form method="GET" action="goals.php" class="search-bar">

                <!-- keeps the search on whoever is being viewed (you or a friend) -->
                <input type="hidden" name="user_id" value="<?= $viewing_id ?>">

                <input type="text" name="search"
                    placeholder="Search goals..."
                    value="<?= htmlspecialchars($search) ?>">

                <button type="submit" class="btn">Search</button>

                <?php if (!empty($search)): ?>
                    <a href="goals.php?user_id=<?= $viewing_id ?>" class="btn btn-secondary">Clear</a>
                <?php endif; ?>

            </form>

            <!-- Table displaying goal information -->
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Current Progress</th>
                        <th>Due Date</th>
                        <th>Created</th>
                        <?php if ($is_owner): ?>
                            <th> </th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>
                    
                    <!-- Check if there's goals-->
                    <?php if (count($goals) > 0): ?>
                        
                        <!-- Display goal as a table -->
                        <?php foreach ($goals as $goal): ?>
                            <tr>
                                <td><?= htmlspecialchars($goal['title']) ?></td>
                                <td><?= htmlspecialchars($goal['description'] ?? '') ?></td>
                                <td><?= htmlspecialchars($goal['category'] ?? '') ?></td>
                                <td class="progress-cell">
                                    <!-- need both -->
                                    <?php if ($goal['metric_target'] !== null || $goal['metric_current'] !== null): ?>
                                        <!-- Metric goal: progress (current / target) and +/- buttons -->
                                        <?= htmlspecialchars($goal['metric_current']) ?>
                                        /
                                        <?= htmlspecialchars($goal['metric_target']) ?>
                                        
                                        <?php if ($is_owner): ?>
                                            <form method="POST" action="goals.php" style="display:inline">
                                                <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                                <!-- the clicked button sends its own action -->
                                                <button type="submit" name="action" value="increment" class="btn btn-sm btn-secondary"> + </button>
                                                <button type="submit" name="action" value="decrement" class="btn btn-sm btn-secondary"> - </button>
                                            </form>
                                        <?php endif; ?>

                                    <?php elseif ($is_owner): ?>
                                        <!-- No metric: only a Complete button -->
                                        <form method="POST" action="goals.php" style="display:inline">
                                            <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                            <button type="submit" name="action" value="complete" class="btn btn-sm">Complete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>

                                <!-- Dates; due date is optional -->
                                <td><?= $goal['due_date'] ? date('M j, Y', strtotime($goal['due_date'])) : '' ?></td>
                                <td><?= date('M j, Y', strtotime($goal['created_at'])) ?></td>

                                <!-- Dropdown menu for goal actions (owner only) -->
                                <?php if ($is_owner): ?>
                                <td>
                                    <!-- details/summary opens and closes without JS;
                                         sharing a name means only one menu is open at a time -->
                                    <details class="action-menu" name="goal-menu">
                                        <summary class="dots-button">⋮</summary>

                                        <div class="dropdown-content">

                                    
                                            <!-- send to edit page or modal form -->
                                            <a href="edit_goal.php?id=<?= $goal['goal_id'] ?>" class="btn btn-sm">
                                                Edit
                                            </a>

                                            <!-- Delete selected goal -->
                                            <form method="POST" action="goals.php" style="display:inline"
                                                onsubmit="return confirm('Delete this goal?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                         </div>
                                    </details>
                                </td>
                                <?php endif; ?>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $is_owner ? 7 : 6 ?>">No goals found.</td>
                        </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>
        


        <div class="card">

            <h2>Goal History</h2>

            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Date Completed</th>
                        <?php if ($is_owner): ?>
                            <th> </th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($completedGoals) > 0): ?>

                        <?php foreach ($completedGoals as $goal): ?>

                            <tr>
                                <td><?= htmlspecialchars($goal['title']) ?></td>
                                <td><?= htmlspecialchars($goal['completed_date']) ?></td>

                                <?php if ($is_owner): ?>
                                <td>
                                    <form method="POST" action="goals.php">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">

                                        <button type="submit" class="trash-button" title="Delete goal">
                                            ×
                                        </button>
                                    </form>
                                </td>
                                <?php endif; ?>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="<?= $is_owner ? 3 : 2 ?>">No completed goals yet.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>
</body>
</html>