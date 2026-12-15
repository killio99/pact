<?php
require_once 'db.php';
require_once 'auth.php';

//sets search to $_GET['search'] if it exists, otherwise its ''
$search = $_GET['search'] ?? '';

//can be current user, or also a different user you are viewing if its a friend
$user_id = $_SESSION['user_id'] ?? 0;

// Handle POST actions (delete / update) before loading goals
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = $_POST['id'] ?? '';

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM goals WHERE goal_id = :id AND user_id = :user_id");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
    }

    if ($action === 'update') {
        //is not null prevents unquantifiable goals from being incremented
        $stmt = $pdo->prepare("UPDATE goals SET metric_current = metric_current + 1
                                WHERE goal_id = :id AND user_id = :user_id
                                AND metric_current IS NOT NULL");
        $stmt->execute([':id' => $id, ':user_id' => $user_id]);
    }

    header("Location: goals.php");
    exit();
}

// Search Goals
if (!empty($search)) {
    $query = "SELECT * FROM goals 
            WHERE title LIKE :search 
            AND user_id = :user_id 
            ORDER BY goal_id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':search' => '%' . $search . '%',
        ':user_id' => $user_id
    ]);
} 

else {
    $query = "SELECT * FROM goals WHERE user_id = :user_id ORDER BY goal_id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
}

$goals = $stmt->fetchAll();

// Get completed goals for Goal History
$historyQuery = "SELECT * FROM goals
                 WHERE user_id = :user_id
                 AND completed_date IS NOT NULL
                 ORDER BY completed_date DESC";

$historyStmt = $pdo->prepare($historyQuery);
$historyStmt->execute([':user_id' => $user_id]);

$completedGoals = $historyStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pact Goal Manager</title>
    <link rel="stylesheet" href="styles.css">

</head>

<body>
     <!-- Main bar for goals, friends, notifications, add goal -->
    <div class="header">
        <h1 class="rubik">PACT</h1>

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

                <a href="add_goal.php" class="btn add-goal-btn">
                    + Add Goal
                </a>

            </nav>
    </div>

    <!-- container for goal sections -->
    <div class="goal-container">

        <div class="card">

            <h2>Goal Management</h2>

            <!-- Search goals -->
            <form method="GET" action="goals.php" class="search-bar">

                <input type="text" name="search"
                    placeholder="Search goals..."
                    value="<?= htmlspecialchars($search) ?>">

                <button type="submit" class="btn">Search</button>

                <?php if (!empty($search)): ?>
                    <a href="goals.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>

            </form>

            <!-- Table displaying goal information -->
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Category</th>
                        <!-- <th>Target</th> -->
                        <th>Current Progress</th>
                        <th> </th>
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
                                <td>
                                    <?= htmlspecialchars($goal['metric_current'] ? $goal['metric_current'] .  ' / ' : '') ?>
                                    <?= htmlspecialchars($goal['metric_target'] ?? '') ?>
                                </td>

                                <!-- Dropdown menu for goal actions -->
                                <td>


                                    <div class="action-menu">
                                         <button type="button" class="dots-button"
                                            onclick="toggleMenu(this)">⋮</button>

                                        <div class="dropdown-content">

                                            <!-- Changes use POST forms; Edit is a link since it only views a page -->
                                            <?php if ($goal['metric_current'] !== null): ?>
                                                <form method="POST" action="goals.php" style="display:inline">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-secondary">+ Progress</button>
                                                </form>
                                            <?php endif; ?>
                                    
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
                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="7">No goals found.</td>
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
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($completedGoals) > 0): ?>

                        <?php foreach ($completedGoals as $goal): ?>

                            <tr>
                                <td><?= htmlspecialchars($goal['title']) ?></td>
                                <td><?= htmlspecialchars($goal['completed_date']) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="2">No completed goals yet.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <!-- Three-Dot menu button -->
    <script>
        function toggleMenu(button) {
            // Get the dropdown menu next to the clicked button
            let menu = button.nextElementSibling;

            // Close any other open menus
            document.querySelectorAll('.dropdown-content').forEach(function(item) {
                if (item !== menu) {
                    item.classList.remove('show');
                }
            });

            // Toggle the selected menu
            menu.classList.toggle('show');
        }

        // Close menu when clicking somewhere else
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.action-menu')) {
                document.querySelectorAll('.dropdown-content').forEach(function(menu) {
                    menu.classList.remove('show');
                });
            }
        });
    </script>
</body>
</html>