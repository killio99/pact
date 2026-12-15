<?php
require_once 'db.php';
// Shared session handling. Every page that uses sessions requires this file.
session_start();

//log out after 30 min
const SESSION_TIMEOUT = 1800;

// log out after SESSION_TIMEOUT seconds of inactivity
//runs on every page load that includes auth.php, so "activity" just means a page load from that user.
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start(); // fresh, empty session so a new login can still save data

} elseif (isset($_SESSION['username'])) {
    $_SESSION['last_activity'] = time(); // still active, so reset the timer
}

function requireLogin(): void {
    if (empty($_SESSION['username']) || empty($_SESSION['user_id'])) {
        session_unset();
        session_destroy();
        session_start(); // fresh, empty session so a new login can still save data
        header('Location: login.php');
        exit();
    }
}
?>