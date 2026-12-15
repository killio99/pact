<?php
    require_once 'auth.php';
    require_once 'db.php';

    if (!empty($_SESSION['username'])){
        header('Location: goals.php'); //send to home/goals page
        exit();
    }

    $error = null;
    //what happens if we enter a user that doesnt exist?
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        try {
            # Fetch user in the database
            $stmt = $pdo->prepare(
            'SELECT * FROM users WHERE username = :username'
            );

            // executes with the variable passed in
            $stmt->execute(['username' => $username]);

            //assigns to a user object. Fetch only reuturns one row, and
            // since username are unique, there should only ever be one row returned
            $user = $stmt->fetch(); 

            $valid = $user && password_verify($password, $user['password_hash']);

            if ($valid) {
                // should we add a last_login_date_time to users?

                // New session id on login, so an id someone saw before login is useless
                session_regenerate_id(true);

                // Use the database spelling, not what was typed
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['last_activity'] = time(); // Store the current timestamp for session timeout tracking
                header('Location: goals.php');
                exit();

            } else {
                $error = 'Invalid username or password'; #dont tell the user if the username or password was right, security issue.
            }
        } catch (PDOException $e) {
            $error = 'Error fetching user';
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Same card and form classes as Add / Edit Goal -->
<div class="card form-card">

    <h2>Log In</h2>

    <?php if ($error !== null): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="login.php" method="post">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" maxlength="255" required>
        </div>

        <button type="submit" class="btn">Log In</button>
    </form>

    <p class="form-link">Don't have an account? <a href="register.php">Register</a></p>

</div>
</body>
</html>
