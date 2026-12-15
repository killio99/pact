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
    <form style="max-width: 600px" action="login.php" method="post">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" maxlength="50" required>
        <br>
        <br>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" maxlength="255" required>
        <br>
        <?php
            if ($error !== null){
                echo '<p>' . htmlspecialchars($error) . '</p>';
            }
        ?>
        <br>
        <button type="submit">Login</button>
    </form>
    <br>
    <a href="register.php">Register an account</a>
</body>
</html>
