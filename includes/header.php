<?php
/* header.php */

/*
    reusable header included at the top of website pages
    it contains the html head css link jquery link and navigation menu
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Gloucestershire Bicycle Theft Reduction System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- external css keeps the design separate from the page content -->
    <link rel="stylesheet" href="/bikeTheftWebsite/assets/css/style.css">

    <!-- jquery is used for small interactions such as confirmation messages -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>
    <header class="siteHeader">
        <div class="container headerFlex">
            <div>
                <h1>Gloucestershire Bicycle Theft Reduction System</h1>
                <p>Register bicycles, report thefts and track investigation progress</p>
            </div>

            <!--
                the navigation menu changes depending on the current session
                public users see public dashboard links
                police users see police dashboard links
                logged out visitors see register and login links
            -->
            <nav class="mainNav">
                <a href="/bikeTheftWebsite/index.php">Home</a>

                <?php if (isset($_SESSION['userId']) && $_SESSION['userRole'] === 'public'): ?>
                    <a href="/bikeTheftWebsite/public/dashboard.php">Public Dashboard</a>
                    <a href="/bikeTheftWebsite/public/logout.php">Logout</a>

                <?php elseif (isset($_SESSION['userId']) && ($_SESSION['userRole'] === 'officer' || $_SESSION['userRole'] === 'admin')): ?>
                    <a href="/bikeTheftWebsite/police/dashboard.php">Police Dashboard</a>
                    <a href="/bikeTheftWebsite/police/logout.php">Logout</a>

                <?php else: ?>
                    <a href="/bikeTheftWebsite/public/register.php">Register</a>
                    <a href="/bikeTheftWebsite/public/login.php">Public Login</a>
                    <a href="/bikeTheftWebsite/police/login.php">Police Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- main container opened here and closed in footer php -->
    <main class="container">