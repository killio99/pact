<?php
$env = parse_ini_file(__DIR__ . '/.env'); //used to return env file into a PHP array

$host   = $env['DB_HOST'];
$user   = $env['DB_USER'];
$pass   = $env['DB_PASS'];
$port   = $env['DB_PORT'];
$dbname = $env['DB_NAME'];

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>