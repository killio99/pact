<?php
require_once 'auth.php';
require_once 'db.php';

// Get the goal ID from the URL
$id = $_GET['id'] ?? null;

// Get the user's ID
$user_id = $_SESSION['user_id'];

if (!$id) {
    header("Location: goals.php");
    exit();
}

// Find the selected goal in the database
$stmt = $pdo->prepare("SELECT * FROM goals WHERE goal_id = :id AND user_id = :user_id");
$stmt->execute([
    ':id' => $id,
    ':user_id' => $user_id
]);

$goal = $stmt->fetch();

if (!$goal) {
    die("Goal not found.");
}


// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = $_POST['category'];
    $metric_target = $_POST['metric_target'];
    $metric_current = $_POST['metric_current'];
    $due_date = $_POST['due_date'];

    // Check if title is empty
    if (empty($title)) {
        $error = "Please enter a goal title.";
    } else {

        $description = ($description === '') ? null : $description;
        $category = ($category === '') ? null : $category;
        $metric_target = ($metric_target === '') ? null : $metric_target;
        $metric_current = ($metric_current === '') ? null : $metric_current;
        $due_date = ($due_date === '') ? null : $due_date;

        // Update goal in the database
        $update_stmt = $pdo->prepare("UPDATE goals SET
            title = :title,
            description = :description,
            category = :category,
            metric_target = :metric_target,
            metric_current = :metric_current,
            due_date = :due_date
            WHERE goal_id = :id AND user_id = :user_id");

        $update_stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':category' => $category,
            ':metric_target' => $metric_target,
            ':metric_current' => $metric_current,
            ':due_date' => $due_date,
            ':id' => $id,
            ':user_id' => $user_id
        ]);

        // Send user back to goals page
        header("Location: goals.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Goal</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { font-family: sans-serif; background: #F8F9FA; padding: 20px; }
        .card { background: white; padding: 25px; max-width: 500px; margin: 0 auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        h2 { color: #287F81; margin-top: 0; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn { background: #287F81; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; }
        .error { background: #f8d7da; color: #12494a; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="card">

    <h2>Edit Goal #<?= htmlspecialchars($goal['goal_id']) ?></h2>

    <!-- Display error if title is empty -->
    <?php if (!empty($error)): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>


    <!-- Form to edit the selected goal -->
    <form method="POST" action="edit_goal.php?id=<?= $goal['goal_id'] ?>">

        <div class="form-group">
            <label>Goal Title</label>
            <input type="text" name="title"
                value="<?= htmlspecialchars($goal['title']) ?>" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?= htmlspecialchars($goal['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label>Category</label>
            <select name="category">
                <option value="">Select a category</option>
                <option value="Personal" <?= $goal['category'] === 'Personal' ? 'selected' : '' ?>>Personal</option>
                <option value="Health & Fitness" <?= $goal['category'] === 'Health & Fitness' ? 'selected' : '' ?>>Health & Fitness</option>
                <option value="Education" <?= $goal['category'] === 'Education' ? 'selected' : '' ?>>Education</option>
                <option value="Career" <?= $goal['category'] === 'Career' ? 'selected' : '' ?>>Career</option>
                <option value="Finance" <?= $goal['category'] === 'Finance' ? 'selected' : '' ?>>Finance</option>
                <option value="Other" <?= $goal['category'] === 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>

        <div class="form-group">
            <label>Goal Target</label>
            <input type="number" step="0.01" name="metric_target"
                value="<?= htmlspecialchars($goal['metric_target'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>Current Progress</label>
            <input type="number" step="0.01" name="metric_current"
                value="<?= htmlspecialchars($goal['metric_current'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label>Due Date</label>
            <input type="date" name="due_date"
                value="<?= htmlspecialchars($goal['due_date'] ?? '') ?>">
        </div>

        <button type="submit" class="btn">Update Goal</button>

        <a href="goals.php" style="margin-left: 10px; text-decoration: none; color: #666;">
            Cancel
        </a>

    </form>

</div>

</body>
</html>
