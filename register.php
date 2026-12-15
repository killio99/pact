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
    <form action="register.php" method="post">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" maxlength="50" required>
        <br>
        <br>
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" maxlength="255" required>
        <br>
        <br>
        <label for="first_name">First Name:</label>
        <input type="text" id="first_name" name="first_name" maxlength="50" required>
        <br>
        <br>
        <label for="last_name">Last Name:</label>
        <input type="text" id="last_name" name="last_name" maxlength="50" required>
        <br>
        <br>
        <label for="password1">Password:</label>
        <input type="password" id="password1" name="password1" maxlength="255" required>
        <br>
        <br>
        <label for="password2">Confirm Password:</label>
        <input type="password" id="password2" name="password2" maxlength="255" required>
        <br>
        <br>
        <?php
            if ($error !== null){
                echo '<p>' . htmlspecialchars($error) . '</p>';
            }
        ?>
        <br>
        <button type="submit">Register</button>
    </form>
    <br>
    <a href="login.php">Back to login</a>    
</body>
</html>