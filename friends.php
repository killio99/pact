<?php
require_once 'db.php';
require_once 'auth.php';

$username = $_SESSION['username'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM friendships WHERE user_id_1 = :username ORDER BY goal_id DESC");
$stmt->execute([':username' => $username]);


$goals = $stmt->fetchAll();

/* 
MAKE SURE WE INSERT USERS IN SORTED ORDER TO PREVENT DUPLICATES OF A 1,2 and 2,1 TYPE RELATIONSHIP!!

$stmt = $pdo->prepare("INSERT INTO friendships (user_id_1, user_id_2) VALUES (:a, :b)");
$stmt->execute([':a' => min($me, $them), ':b' => max($me, $them)]);
*/
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pact Goal Manager</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #F8F9FA;
            margin: 0;
            padding: 20px;
            color: #333;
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
    <a href="add_goal.php" class="btn" style="background: white; color: #426B8C;">
        + Add New Goal
    </a>
</div>

<div class="card">

    <h2>Goal Management</h2>

    <form method="GET" action="index.php" class="search-bar">

        <input type="text" name="search"
            placeholder="Search goals..."
            value="<?= htmlspecialchars($search) ?>">

        <button type="submit" class="btn">Search</button>

        <?php if (!empty($search)): ?>
            <a href="index.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>

    </form>

    <table>
        <thead>
            <tr>
                <th>Goal ID</th>
                <th>Title</th>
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
                    <td><?= htmlspecialchars($goal['username']) ?></td>

                    <td><?= htmlspecialchars($goal['title']) ?></td>

                    <td><?= htmlspecialchars($goal['description'] ?? '') ?></td>

                    <td><?= htmlspecialchars($goal['category'] ?? '') ?></td>

                    <td><?= htmlspecialchars($goal['metric_target'] ?? '') ?></td>

                    <td>
                        <?= htmlspecialchars($goal['metric_current'] ?? '0') ?>
                        /
                        <?= htmlspecialchars($goal['metric_target'] ?? '') ?>
                    </td>

                    <td>
                        <!-- Changes use POST forms; Edit is a link since it only views a page -->
                        <?php if ($goal['metric_current'] !== null): ?>
                            <form method="POST" action="index.php" style="display:inline">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= $goal['goal_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">+ Progress</button>
                            </form>
                        <?php endif; ?>
                        
                        <!-- send to edit page or modal form -->
                        <a href="edit_goal.php?id=<?= $goal['goal_id'] ?>" class="btn btn-sm">
                            Edit
                        </a>

                        <form method="POST" action="index.php" style="display:inline"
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

</body>
</html>