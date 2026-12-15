<?php
    require_once 'db.php';

    $error = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST'){

        $username = trim($_POST['username'] ?? ''); // no leading/trailing spaces
        $email = $_POST['email'] ?? '';
        $first_name = $_POST['first_name'] ?? '';
        $last_name = $_POST['last_name'] ?? '';
        $password1 = $_POST['password1'] ?? '';
        $password2 = $_POST['password2'] ?? '';

                    
        if (!$username){
            //username is null
            $error = 'Please enter a username';
            
            //built in email validator
        } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $error = 'Please enter a valid email';
        } else if (strlen($password1) < 8) {
            $error = 'Password must be at least 8 characters';
        } else if(!matchingPasswords($password1, $password2)) {
            $error = 'Passwords do not match';
        } else {
            //create hashed password
            $hashed_password = password_hash($password1, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO users 
                    (username, email, first_name, last_name, password_hash) 
                    VALUES (:username, :email, :first_name, :last_name, :password_hash)'
                );

                //the fields role, and account_status are not included in the insert statement, 
                // so they will be set to their default values, which is user and active respectively
                $stmt->execute([
                    'username' => $username,
                    'email' => $email,
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'password_hash' => $hashed_password,
                ]);
                
                header('Location: login.php'); #redirect to login page after successful registration
                exit();


                //catch username already taken error 23000
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'Username or email already taken';
                } else {
                    $error = 'Error creating user';
                }
            }
        }

    }

    function matchingPasswords(string $pas1, string $pas2){
        return $pas1 === $pas2; // php allows for string comparison
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<!-- Same card and form classes as Add / Edit Goal -->
<div class="card form-card">

    <h2>Create an Account</h2>

    <?php if ($error !== null): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="register.php" method="post">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="50" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="255" required>
        </div>

        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" maxlength="50" required>
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" maxlength="50" required>
        </div>

        <div class="form-group">
            <label for="password1">Password</label>
            <input type="password" id="password1" name="password1" maxlength="255" required>
        </div>

        <div class="form-group">
            <label for="password2">Confirm Password</label>
            <input type="password" id="password2" name="password2" maxlength="255" required>
        </div>

        <button type="submit" class="btn">Register</button>
    </form>

    <p class="form-link">Already have an account? <a href="login.php">Log in</a></p>

</div>
</body>
</html>