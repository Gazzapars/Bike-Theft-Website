<?php
/* dashboard.php */

/*
    this page is the police dashboard
    it is available to officer and admin users
    it links police users to stolen reports and admin officer creation
*/

include "../includes/auth.php";

if (!isLoggedIn() || ($_SESSION["userRole"] !== "officer" && $_SESSION["userRole"] !== "admin")) {
    header("Location: ../index.php");
    exit();
}

include "../includes/header.php";
?>

<section class="card">
    <h2>Police Dashboard</h2>

    <p>
        Welcome, <?php echo escapeOutput($_SESSION["fullName"]); ?>.
    </p>

    <p>
        Use this dashboard to view stolen bicycle reports and update investigation progress.
    </p>

	<!-- the buttons on the police dashboard -->
	<a class="btn" href="stolenBikes.php">View Stolen Bicycle Reports</a>
	<a class="btn" href="stolenMap.php">View Stolen Bicycle Map</a>
	<a class="btn" href="accountSettings.php">Account Settings</a>

	<?php if ($_SESSION["userRole"] === "admin"): ?>
		<a class="btn" href="createOfficer.php">Create Police Officer Account</a>
	<?php endif; ?>

	<a class="btn" href="logout.php">Logout</a>
</section>

<?php
include "../includes/footer.php";
?>