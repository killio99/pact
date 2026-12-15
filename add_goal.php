<?php
require_once 'auth.php';
require_once 'db.php';

$errors = [];

// Get the user's ID
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = $_POST['category'];
    $metric_target = $_POST['metric_target'];
    $metric_current = $_POST['metric_current'];
    $due_date = $_POST['due_date'];

    // Check if required fields are empty
    if (empty($title)) {
        $errors[] = "Please enter a goal title.";
    }

    if (empty($errors)) {

        // Convert empty optional fields to NULL
        $description = ($description === '') ? null : $description;
        $category = ($category === '') ? null : $category;
        $metric_target = ($metric_target === '') ? null : $metric_target;
        $due_date = ($due_date === '') ? null : $due_date;

        // Set starting progress to 0 if a target is entered
        if ($metric_target !== null && $metric_current === '') {
            $metric_current = 0;
        } else {
            $metric_current = ($metric_current === '') ? null : $metric_current;
        }

        // Insert the new goal into the database
        $stmt = $pdo->prepare("INSERT INTO goals
            (user_id, title, description, category, metric_target, metric_current, due_date)
            VALUES
            (:user_id, :title, :description, :category, :metric_target, :metric_current, :due_date)");

        $stmt->execute([
            ':user_id' => $user_id,
            ':title' => $title,
            ':description' => $description,
            ':category' => $category,
            ':metric_target' => $metric_target,
            ':metric_current' => $metric_current,
            ':due_date' => $due_date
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
    <title>Add Goal</title>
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

    <h2>Add New Goal</h2>

    <!-- Display errors if any fields are missing -->
    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e) echo "<div>" . htmlspecialchars($e) . "</div>"; ?>
        </div>
    <?php endif; ?>


    <!-- Form to create a new goal -->
    <form method="POST" action="add_goal.php">

        <div class="form-group">
            <label>Goal Title</label>
            <input type="text" name="title" maxlength="100" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description" maxlength="255"></textarea>
        </div>

        <div class="form-group">
            <label>Category</label>
            <select name="category">
                <option value="">Select a category</option>
                <option value="Personal">Personal</option>
                <option value="Health & Fitness">Health & Fitness</option>
                <option value="Education">Education</option>
                <option value="Career">Career</option>
                <option value="Finance">Finance</option>
                <option value="Other">Other</option>
            </select>
        </div>

        <div class="form-group">
            <label>Goal Target</label>
            <input type="number" step="0.01" name="metric_target">
        </div>

        <div class="form-group">
            <label>Current Progress</label>
            <input type="number" step="0.01" name="metric_current">
        </div>

        <div class="form-group">
            <label>Due Date</label>
            <input type="date" name="due_date">
        </div>

        <button type="submit" class="btn">Create Goal</button>

        <a href="goals.php" style="margin-left: 10px; text-decoration: none; color: #666;">
            Cancel
        </a>

    </form>

</div>

</body>
</html>