<?php
/* dashboard.php */

/*
    this page is the public user dashboard
    it is only available to users who are logged in with the public role
    it provides links to the main public user features
*/

include "../includes/auth.php";
requireRole("public");

/*
    header php displays the shared page header and navigation
*/
include "../includes/header.php";
?>

<section class="card">
    <h2>Public Dashboard</h2>

    <p>
        <!--
            escape output is used because the users name originally came from the database
            this helps reduce cross site scripting risk when displaying user data
        -->
        Welcome, <?php echo escapeOutput($_SESSION["fullName"]); ?>.
    </p>

    <p>
        Use the dashboard to register bicycles, view your bicycles, report a
        stolen bicycle and check investigation progress.
    </p>

    <!--
        these links act as the main navigation options for a logged in public user
    -->
    <a class="btn" href="addBike.php">Register a Bicycle</a>
    <a class="btn" href="myBikes.php">Registered Bicycles</a>
    <a class="btn" href="reportStatus.php">Investigation Status</a>
    <a class="btn" href="logout.php">Logout</a>
</section>

<?php
include "../includes/footer.php";
?>