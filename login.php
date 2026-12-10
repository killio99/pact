<?php
    require_once 'auth.php';
    require_once 'db.php';

    if (!empty($_SESSION['username'])){
        header('Location: goals.php'); //send to home/goals page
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

                $_SESSION['username'] = $username;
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
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <form style="max-width: 600px" action="login.php" method="post">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" maxlength="50" required>
        <br>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" maxlength="255" required>
        <br>
        <?php
            if ($error !== null){
                echo '<p>' . htmlspecialchars($error) . '</p>';
            }
        ?>
        <button type="submit">Login</button>
    </form>

    <a href="register.php">Register an account</a>
</body>
</html>
