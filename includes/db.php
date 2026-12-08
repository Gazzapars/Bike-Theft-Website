<?php
/* db.php */

/*
    this file connects the website to the mysql database
    other php pages include this file when they need to read or write database records
*/

/*
    these variables store the database connection details
    localhost is used because the mysql database is hosted on the same plesk server as the website
*/
$host = "localhost";
$dbname = "YOUR_DATABASE_NAME";
$username = "YOUR_USERNAME";
$password = "YOUR_PASSWORD"; #these have been removed for upload on github

/*
    this creates a new mysqli database connection using the details above
*/
$conn = new mysqli($host, $username, $password, $dbname);

/*
    this checks whether the connection failed
    during development it is useful because it shows when database details are wrong
*/
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

/*
    utf8mb4 allows the database connection to handle a wide range of characters correctly
    this helps text display properly when it is saved and loaded from mysql
*/
$conn->set_charset("utf8mb4");
?>