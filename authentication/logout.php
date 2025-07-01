<?php
// Start the session
session_start();

// Clear all session variables
$_SESSION = array();

// If it's desired to kill the session cookie, do that too
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Finally, destroy the session
session_destroy();

// Redirect to login page without showing any confirmation
header("Location: index.php");
exit;
?>