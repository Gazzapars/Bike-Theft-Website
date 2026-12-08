<?php
/* logout.php */

/*
    this page logs the police user out
    it clears the current session and sends the user back to the police login page
*/

session_start();

/*
    removes all session values
*/
session_unset();

/*
    destroys the current session
*/
session_destroy();

/*
    redirects back to police login
*/
header("Location: login.php");
exit();
?>