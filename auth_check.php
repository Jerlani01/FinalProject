<?php
// Included at the top of every protected page
// Sends unauthenticated users back to the login screen before any content is shown
 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
 
// If there's no user_id in the session, the user isn't logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: Index.php");
    exit();
}
?>