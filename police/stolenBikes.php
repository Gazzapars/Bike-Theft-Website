<?php
/* stolenBikes.php */

/*
    this page lets police users view stolen bicycle reports
    officers and admins can access this page
    reports can be filtered by week month or year
*/

include "../includes/auth.php";

if (!isLoggedIn() || ($_SESSION["userRole"] !== "officer" && $_SESSION["userRole"] !== "admin")) {
    header("Location: ../index.php");
    exit();
}

include "../includes/db.php";
include "../includes/header.php";

/*
    default filter values
    all reports are shown if no filter has been selected
*/
$filterType = "";
$filterValue = "";

/*
    these values are read from the url when the filter form is submitted
*/
if (isset($_GET["filterType"])) {
    $filterType = $_GET["filterType"];
}

if (isset($_GET["filterValue"])) {
    $filterValue = trim($_GET["filterValue"]);
}

/*
    base sql query used to show stolen bicycle reports
    the query joins theft reports bikes and users so police can see report bike and owner details
*/
$sql = "
    SELECT theftReports.reportId, theftReports.theftDate, theftReports.theftTime,
           theftReports.location, theftReports.status, theftReports.reportedAt,
           bikes.brand, bikes.model, bikes.colour, bikes.frameNumber, bikes.imagePath,
           users.fullName, users.email
    FROM theftReports
    INNER JOIN bikes ON theftReports.bikeId = bikes.bikeId
    INNER JOIN users ON theftReports.userId = users.userId
";

$whereClause = "";
$params = [];
$types = "";

/*
    week filter uses mysql yearweek
    the expected input format is yyyy-ww such as 2026-20
*/
if ($filterType === "week" && $filterValue !== "") {
    $weekParts = explode("-", $filterValue);

    if (count($weekParts) === 2) {
        $year = intval($weekParts[0]);
        $week = intval($weekParts[1]);

        $whereClause = " WHERE YEARWEEK(theftReports.theftDate, 1) = YEARWEEK(STR_TO_DATE(?, '%X-%V %W'), 1)";
        $params[] = $year . "-" . str_pad($week, 2, "0", STR_PAD_LEFT) . " Monday";
        $types .= "s";
    }
}

/*
    month filter expects yyyy-mm from the html month input
*/
if ($filterType === "month" && $filterValue !== "") {
    $whereClause = " WHERE DATE_FORMAT(theftReports.theftDate, '%Y-%m') = ?";
    $params[] = $filterValue;
    $types .= "s";
}

/*
    year filter expects a four digit year
*/
if ($filterType === "year" && $filterValue !== "") {
    $whereClause = " WHERE YEAR(theftReports.theftDate) = ?";
    $params[] = intval($filterValue);
    $types .= "i";
}

$sql .= $whereClause . " ORDER BY theftReports.reportedAt DESC";

/*
    the query is prepared so filter input is not directly placed into sql
*/
$stmt = $conn->prepare($sql);

/*
    bind param is only needed if a filter value is being used
*/
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<section class="card">
    <h2>Stolen Bicycle Reports</h2>

    <p>
        Police users can view reported stolen bicycles and filter reports by week month or year
    </p>

    <!-- this form submits filter choices using get so the selected filter appears in the url -->
    <form method="GET" action="stolenBikes.php">
        <div class="formGroup">
            <label for="filterType">Filter Type</label>
            <select id="filterType" name="filterType">
                <option value="">Show All</option>
                <option value="week" <?php if ($filterType === "week") echo "selected"; ?>>Week</option>
                <option value="month" <?php if ($filterType === "month") echo "selected"; ?>>Month</option>
                <option value="year" <?php if ($filterType === "year") echo "selected"; ?>>Year</option>
            </select>
        </div>

        <div class="formGroup">
            <label for="filterValue">Filter Value</label>
            <input type="text" id="filterValue" name="filterValue"
				   value="<?php echo escapeOutput($filterValue); ?>"
				   placeholder="week 2026-20 month 2026-05 or year 2026">

			<p>
				Use 2026-20 for week 20 of 2026, 2026-05 for may 2026, or 2026 for the whole year
			</p>
        </div>

        <input type="submit" value="Apply Filter">
        <a class="btn" href="stolenBikes.php">Clear Filter</a>
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </form>
</section>

<?php if ($result->num_rows > 0): ?>
    <!-- this table displays stolen bicycle reports found by the query -->
    <table>
        <tr>
            <th>Bike</th>
            <th>Owner</th>
            <th>Date Stolen</th>
            <th>Location</th>
            <th>Status</th>
            <th>Reported</th>
            <th>Action</th>
        </tr>

        <?php while ($report = $result->fetch_assoc()): ?>
            <tr>
                <td>
                    <?php if (!empty($report["imagePath"])): ?>
                        <img class="bikeImage"
                             src="../<?php echo escapeOutput($report["imagePath"]); ?>"
                             alt="stolen bicycle image">
                        <br>
                    <?php endif; ?>

                    <?php echo escapeOutput($report["brand"]); ?>
                    <?php echo escapeOutput($report["model"]); ?>
                    <br>
                    Colour:
                    <?php echo escapeOutput($report["colour"]); ?>
                    <br>
                    Frame:
                    <?php echo escapeOutput($report["frameNumber"]); ?>
                </td>

                <td>
                    <?php echo escapeOutput($report["fullName"]); ?>
                    <br>
                    <?php echo escapeOutput($report["email"]); ?>
                </td>

                <td>
                    <?php echo escapeOutput($report["theftDate"]); ?>
                    <?php if (!empty($report["theftTime"])): ?>
                        <br>
                        <?php echo escapeOutput($report["theftTime"]); ?>
                    <?php endif; ?>
                </td>

                <td><?php echo escapeOutput($report["location"]); ?></td>
                <td><?php echo escapeOutput($report["status"]); ?></td>
                <td><?php echo escapeOutput($report["reportedAt"]); ?></td>

                <td>
					<a class="btn" href="updateReport.php?reportId=<?php echo $report["reportId"]; ?>">
						Update
					</a>

					<?php if ($_SESSION["userRole"] === "admin"): ?>
						<a class="btn"
						   href="deleteReport.php?reportId=<?php echo $report["reportId"]; ?>"
						   onclick="return confirm('Are you sure you want to delete this stolen report completely?')">
							Delete
						</a>
					<?php endif; ?>
				</td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <section class="card">
        <p>No stolen bicycle reports found.</p>
    </section>
<?php endif; ?>

<?php
$stmt->close();
include "../includes/footer.php";
?>