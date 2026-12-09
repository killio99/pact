<?php
require_once 'db.php';

$search = isset($_GET['search']) ? $_GET['search'] : '';

// Search Goals
if (!empty($search)) {
    $query = "SELECT * FROM goals WHERE title LIKE :search ORDER BY goal_id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':search' => '%' . $search . '%']);
} else {
    $stmt = $pdo->query("SELECT * FROM goals ORDER BY goal_id DESC");
}

$goals = $stmt->fetchAll();

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delete_id = $_GET['id'];

    $del_stmt = $pdo->prepare("DELETE FROM goals WHERE goal_id = :id");
    $del_stmt->execute([':id' => $delete_id]);

    header("Location: index.php");
    exit();
}

// Handle Metric Update Request
if (isset($_GET['action']) && $_GET['action'] === 'update' && isset($_GET['id'])) {
    $goal_id = $_GET['id'];

    $get_goal = $pdo->prepare("SELECT metric_current FROM goals WHERE goal_id = :id");
    $get_goal->execute([':id' => $goal_id]);
    $current = $get_goal->fetch();

    if ($current) {
        $new_metric = $current['metric_current'] + 1;

        $update_goal = $pdo->prepare("UPDATE goals SET metric_current = :metric WHERE goal_id = :id");
        $update_goal->execute([':metric' => $new_metric, ':id' => $goal_id]);
    }

    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Chick-fil-A Corporate CRM - Menu Manager</title>
    <style>
        :root { --cfa-red: #E4002B; --cfa-dark: #222222; --cfa-bg: #F8F9FA; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: var(--cfa-bg); margin: 0; padding: 20px; color: #333; }
        .header { background: var(--cfa-red); color: white; padding: 20px 30px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 24px; letter-spacing: 0.5px; }
        .card { background: white; border-radius: 8px; padding: 25px; margin-top: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .btn { background: var(--cfa-red); color: white; text-decoration: none; padding: 10px 16px; border-radius: 5px; font-weight: bold; border: none; cursor: pointer; display: inline-block; }
        .btn-sm { padding: 5px 10px; font-size: 13px; }
        .btn-secondary { background: #6c757d; }
        .btn-danger { background: #dc3545; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f1f1f1; color: var(--cfa-dark); }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .search-bar { display: flex; gap: 10px; margin-bottom: 15px; }
        input[type="text"] { padding: 9px; border: 1px solid #ccc; border-radius: 4px; flex-grow: 1; }
    </style>
</head>
<body>
<div class="header">
    <h1>Chick-fil-A Corporate CRM</h1>
    <a href="add_item.php" class="btn" style="background: white; color: var(--cfa-red);">+ Add New Menu Item</a>
</div>

<div class="card">
    <h2>Menu Item Management</h2>
    
    <form method="GET" action="index.php" class="search-bar">
        <input type="text" name="search" placeholder="Search menu items..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn">Search</button>
        <?php if(!empty($search)): ?>
            <a href="index.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Calories</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) > 0): ?>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['sku']) ?></strong></td>
                    <td><?= htmlspecialchars($item['item_name']) ?></td>
                    <td><?= htmlspecialchars($item['category']) ?></td>
                    <td>$<?= number_format($item['price'], 2) ?></td>
                    <td><?= htmlspecialchars($item['calories']) ?> cal</td>
                    <td>
                        <?php if ($item['is_available']): ?>
                            <span class="badge badge-success">Available</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Unavailable</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="index.php?action=toggle&id=<?= $item['id'] ?>" class="btn btn-sm btn-secondary">Toggle Status</a>
                        <a href="edit_item.php?id=<?= $item['id'] ?>" class="btn btn-sm">Edit</a>
                        <a href="index.php?action=delete&id=<?= $item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this item?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7">No menu items found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>