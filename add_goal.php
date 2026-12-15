<?php
    require_once 'auth.php';
    require_once 'db.php';

    $error = null;

    // Get the logged-in user's ID
    $user_id = $_SESSION['user_id'];

    // Check if form was submitted
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = $_POST['category'] ?? '';
        $metric_target = $_POST['metric_target'] ?? '';
        $metric_current = $_POST['metric_current'] ?? '';
        $due_date = $_POST['due_date'] ?? '';

        // Make sure the title is not empty
        if ($title === '') {
            $error = 'Please enter a goal title.';
        } else {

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

            try {
                // Insert the new goal into the database
                $stmt = $pdo->prepare(
                    'INSERT INTO goals
                    (user_id, title, description, category,
                    metric_target, metric_current, due_date)
                    VALUES
                    (:user_id, :title, :description, :category,
                    :metric_target, :metric_current, :due_date)'
                );

                $stmt->execute([
                    'user_id' => $user_id,
                    'title' => $title,
                    'description' => $description,
                    'category' => $category,
                    'metric_target' => $metric_target,
                    'metric_current' => $metric_current,
                    'due_date' => $due_date
                ]);

                // Send user back to goals page
                header('Location: goals.php');
                exit();

            } catch (PDOException $e) {
                $error = 'Error creating goal.';
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Goal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <form style="max-width: 600px" action="add_goal.php" method="post">

        <label for="title">Goal Title:</label>
        <input type="text" id="title" name="title" maxlength="100" required>
        <br>

        <label for="description">Description:</label>
        <textarea id="description" name="description" maxlength="255"></textarea>
        <br>

        <label for="category">Category:</label>
        <select id="category" name="category">
            <option value="">Select a category</option>
            <option value="Personal">Personal</option>
            <option value="Health & Fitness">Health & Fitness</option>
            <option value="Education">Education</option>
            <option value="Career">Career</option>
            <option value="Finance">Finance</option>
            <option value="Other">Other</option>
        </select>
        <br>

        <label for="metric_target">Goal Target:</label>
        <input type="number" id="metric_target" name="metric_target" step="0.01">
        <br>

        <label for="metric_current">Current Progress:</label>
        <input type="number" id="metric_current" name="metric_current" step="0.01">
        <br>

        <label for="due_date">Due Date:</label>
        <input type="date" id="due_date" name="due_date">
        <br>

        <?php
            if ($error !== null) {
                echo '<p>' . htmlspecialchars($error) . '</p>';
            }
        ?>

        <button type="submit">Create Goal</button>

    </form>

    <a href="goals.php">Cancel</a>

</body>
</html>