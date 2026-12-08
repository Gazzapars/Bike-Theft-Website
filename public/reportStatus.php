<?php
/* reportStatus.php */

/*
    this page lets a logged in public user view the status of their stolen bike reports
    it only shows reports linked to the current users userId
    this prevents one public user from seeing another users reports
*/

include "../includes/auth.php";
requireRole("public");

include "../includes/db.php";
include "../includes/header.php";

/*
    the logged in users id is taken from the session
    it is used in the sql query to filter reports by owner
*/
$userId = $_SESSION["userId"];

/*
    this prepared statement gets stolen bike reports for the logged in user
    it joins theftReports with bikes so the page can show bike details with the report status
*/
$stmt = $conn->prepare(
    "SELECT theftReports.reportId, theftReports.theftDate, theftReports.theftTime,
            theftReports.location, theftReports.description, theftReports.status,
            theftReports.reportedAt, theftReports.updatedAt,
            bikes.brand, bikes.model, bikes.colour, bikes.frameNumber, bikes.imagePath
     FROM theftReports
     INNER JOIN bikes ON theftReports.bikeId = bikes.bikeId
     WHERE theftReports.userId = ?
     ORDER BY theftReports.reportedAt DESC"
);

/*
    bind param attaches the logged in users id to the sql placeholder
    i means the value is an integer
*/
$stmt->bind_param("i", $userId);

/*
    execute runs the select query
*/
$stmt->execute();

/*
    get result stores the selected report records so they can be displayed
*/
$result = $stmt->get_result();
?>

<section class="card">
    <h2>Investigation Status</h2>

    <p>
        This page shows the progress of stolen bicycle reports submitted from your account.
    </p>

    <a class="btn" href="dashboard.php">Back to Dashboard</a>
</section>

<?php if ($result->num_rows > 0): ?>
    <!-- this table is shown when the user has at least one stolen bike report -->
    <table>
        <tr>
            <th>Bike</th>
            <th>Frame Number</th>
            <th>Theft Date</th>
            <th>Location</th>
            <th>Status</th>
            <th>Reported</th>
            <th>Last Updated</th>
        </tr>

        <?php while ($report = $result->fetch_assoc()): ?>
            <!-- each loop displays one stolen bike report -->
            <tr>
                <td>
                    <?php if (!empty($report["imagePath"])): ?>
                        <!-- escape output is used when displaying the image path from the database -->
                        <img class="bikeImage"
                             src="../<?php echo escapeOutput($report["imagePath"]); ?>"
                             alt="reported bicycle image">
                        <br>
                    <?php endif; ?>

                    <?php echo escapeOutput($report["brand"]); ?>
                    <?php echo escapeOutput($report["model"]); ?>
                    <br>
                    Colour:
                    <?php echo escapeOutput($report["colour"]); ?>
                </td>

                <td><?php echo escapeOutput($report["frameNumber"]); ?></td>
                <td><?php echo escapeOutput($report["theftDate"]); ?></td>
                <td><?php echo escapeOutput($report["location"]); ?></td>
                <td><?php echo escapeOutput($report["status"]); ?></td>
                <td><?php echo escapeOutput($report["reportedAt"]); ?></td>

                <td>
                    <?php if (!empty($report["updatedAt"])): ?>
                        <?php echo escapeOutput($report["updatedAt"]); ?>
                    <?php else: ?>
                        Not updated yet
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <!-- this message is shown when the user has not submitted any stolen bike reports -->
    <section class="card">
        <p>You have not submitted any stolen bicycle reports yet.</p>
    </section>
<?php endif; ?>

<?php
$stmt->close();
include "../includes/footer.php";
?>