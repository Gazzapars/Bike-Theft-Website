<?php
/* logout.php */

/*
    this page logs the public user out
    it starts the current session then removes all session values
    after the session is destroyed the user is sent back to the login page
*/

session_start();

/*
    session unset removes all values stored in the current session
*/
session_unset();

/*
    session destroy ends the current session completely
*/
session_destroy();

/*
    after logout the user is redirected to the public login page
*/
header("Location: login.php");
exit();
?>