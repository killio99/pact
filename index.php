<? php

?>
<!DOCTYPE html>
<html lang="en">
    <style>
        /* Overall page styling */
        .rubik {
            font-family: "Rubik", sans-serif;
            font-optical-sizing: auto;
            font-weight: 900;
            font-style: normal;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Rubik, sans-serif;
            color: #111;
        }
        
        /* Navigation links */
        .navbar {
            display: flex;
            justify-content: flex-end;
            gap: 50px;
            padding: 40px 11% 0 0;
        }

        .navbar a {
            text-decoration: none;
            color: #111;
            font-size: 18px;
        }

        .navbar a:hover {
            opacity: 0.6;
        }

        /* Main title section */
        .main-content {
            text-align: center;
            margin-top: 200px;
        }

        .tagline {
            font-size: 34px;
            margin: 0 0 25px 0;
            font-weight: normal;
            color: #287F81;
        }

        .logo {
            font-size: 165px;
            font-weight: 900;
            letter-spacing: -8px;
            line-height: 1;
            margin: 0;
            color: #287F81;
        }
    </style>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <nav class="navbar">
        <a href="login.php">LOG IN</a>
        <a href="register.php">SIGN UP</a>
    </nav>

    <main class="main-content">
        <div class="title-container">
            <img src="img/logo.png" alt="PACT logo" class="title-image">

            <div>
                <p class="tagline">STAY ON TRACK WITH A</p>
                <h1 class="logo">PACT!</h1>
            </div>
        </div>
    </main>
</body>
</html>