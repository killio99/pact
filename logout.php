<?php
session_start();

// End the user's session
session_destroy();

// Redirect to the index page
header("Location: index.php");
exit;
?>