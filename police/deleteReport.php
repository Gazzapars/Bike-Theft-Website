<?php
/* deleteReport.php */

/*
    this page allows admin users to delete stolen bicycle reports
    it is admin only because deleting reports is a sensitive action
    deleting a report also removes linked investigation notes because of the database relationship
*/

include "../includes/auth.php";
requireRole("admin");

include "../includes/db.php";

/*
    the report id is required so the page knows which report to delete
*/
if (!isset($_GET["reportId"])) {
    header("Location: stolenBikes.php");
    exit();
}

$reportId = intval($_GET["reportId"]);

/*
    this prepared statement deletes the selected stolen report
    the report id is bound as an integer to reduce sql injection risk
*/
$stmt = $conn->prepare(
    "DELETE FROM theftReports
     WHERE reportId = ?"
);

$stmt->bind_param("i", $reportId);
$stmt->execute();
$stmt->close();

/*
    after deleting the report the admin is sent back to the stolen reports page
*/
header("Location: stolenBikes.php");
exit();
?>