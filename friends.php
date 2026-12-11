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
        // unadding a friend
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
} else {
    $query = "SELECT * FROM goals WHERE user_id = :user_id ORDER BY goal_id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':user_id' => $user_id]);
}

$goals = $stmt->fetchAll();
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
                    <th>Description</th>
                    <th>Category</th>
                    <th>Target</th>
                    <th>Current Progress</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($goals) > 0): ?>

                    <?php foreach ($goals as $goal): ?>

                    <tr>
                        <td><?= htmlspecialchars($goal['title']) ?></td>

                        <td><?= htmlspecialchars($goal['description'] ?? '') ?></td>

                        <td><?= htmlspecialchars($goal['category'] ?? '') ?></td>

                        <td><?= htmlspecialchars($goal['metric_target'] ?? '') ?></td>

                        <td>
                            <?= htmlspecialchars($goal['metric_current'] ? $goal['metric_current'] .  ' / ' : '') ?>
                            
                            <?= htmlspecialchars($goal['metric_target'] ?? '') ?>
                        </td>

                        <td>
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

                            <form method="POST" action="goals.php" style="display:inline"
                                onsubmit="return confirm('Delete this goal?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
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

    <!-- right hand side column for adding a friend -->
    <aside>
        <h3>Add Friend</h3>
        <form method="POST" action="friends.php">
            <input type="hidden" name="action" value="update" />
            <input type="text" name="username" placeholder="Username" />
            <button type="submit" class="btn btn-sm btn-secondary">Send Request</button>
        </form>
    </aside>
    </div>
</div>

</body>
</html>