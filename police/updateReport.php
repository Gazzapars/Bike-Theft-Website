<?php
/* updateReport.php */

/*
    this page lets police users update the investigation status of a stolen bicycle report
    officers and admins can access this page
    status changes are saved in the theftReports table
    optional investigation notes are saved in the investigationNotes table
*/

include "../includes/auth.php";

if (!isLoggedIn() || ($_SESSION["userRole"] !== "officer" && $_SESSION["userRole"] !== "admin")) {
    header("Location: ../index.php");
    exit();
}

include "../includes/db.php";
include "../includes/header.php";

$message = "";
$officerId = $_SESSION["userId"];

/*
    the report id is required so the page knows which stolen bike report is being updated
*/
if (!isset($_GET["reportId"])) {
    echo "<section class='card'><h2>Error</h2><p>No report selected.</p></section>";
    include "../includes/footer.php";
    exit();
}

/*
    intval converts the report id from the url into an integer
*/
$reportId = intval($_GET["reportId"]);

/*
    this block runs when the update form is submitted
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $status = $_POST["status"];
    $noteText = trim($_POST["noteText"]);

    /*
        status must match one of the fixed investigation options
    */
    $allowedStatuses = ["Reported", "Under Investigation", "Recovered", "Closed"];

    if (!in_array($status, $allowedStatuses)) {
        $message = "<div class='alert alertError'>Please select a valid status.</div>";
    } elseif ($noteText !== "" && strlen($noteText) > 1000) {
        $message = "<div class='alert alertError'>Investigation note must be less than 1000 characters.</div>";
    } else {
        /*
            this prepared statement updates the report status and update time
        */
        $updateStmt = $conn->prepare(
            "UPDATE theftReports
             SET status = ?, assignedOfficerId = ?, updatedAt = NOW()
             WHERE reportId = ?"
        );

        $updateStmt->bind_param("sii", $status, $officerId, $reportId);

        if ($updateStmt->execute()) {
            /*
                if the officer entered a note it is saved as a separate investigation note
            */
            if ($noteText !== "") {
                $noteStmt = $conn->prepare(
                    "INSERT INTO investigationNotes (reportId, officerId, noteText)
                     VALUES (?, ?, ?)"
                );

                $noteStmt->bind_param("iis", $reportId, $officerId, $noteText);
                $noteStmt->execute();
                $noteStmt->close();
            }

            $message = "<div class='alert alertSuccess'>Report updated successfully.</div>";
        } else {
            $message = "<div class='alert alertError'>Report update failed.</div>";
        }

        $updateStmt->close();
    }
}

/*
    this query gets the selected report with bike owner and bike details
*/
$stmt = $conn->prepare(
    "SELECT theftReports.reportId, theftReports.theftDate, theftReports.theftTime,
            theftReports.location, theftReports.latitude, theftReports.longitude,
            theftReports.description, theftReports.status, theftReports.reportedAt,
            theftReports.updatedAt,
            bikes.brand, bikes.model, bikes.colour, bikes.frameNumber, bikes.imagePath,
            users.fullName, users.email, users.phone
     FROM theftReports
     INNER JOIN bikes ON theftReports.bikeId = bikes.bikeId
     INNER JOIN users ON theftReports.userId = users.userId
     WHERE theftReports.reportId = ?"
);

$stmt->bind_param("i", $reportId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo "<section class='card'><h2>Error</h2><p>Report not found.</p></section>";
    include "../includes/footer.php";
    exit();
}

$report = $result->fetch_assoc();
$stmt->close();

/*
    this query gets previous investigation notes for the report
*/
$notesStmt = $conn->prepare(
    "SELECT investigationNotes.noteText, investigationNotes.createdAt, users.fullName
     FROM investigationNotes
     INNER JOIN users ON investigationNotes.officerId = users.userId
     WHERE investigationNotes.reportId = ?
     ORDER BY investigationNotes.createdAt DESC"
);

$notesStmt->bind_param("i", $reportId);
$notesStmt->execute();
$notesResult = $notesStmt->get_result();
?>

<section class="card">
    <h2>Update Stolen Bicycle Report</h2>

    <?php echo $message; ?>

    <h3>Report Details</h3>

    <?php if (!empty($report["imagePath"])): ?>
        <img class="bikeImage"
             src="../<?php echo escapeOutput($report["imagePath"]); ?>"
             alt="stolen bicycle image">
    <?php endif; ?>

    <p>
        <strong>Bike:</strong>
        <?php echo escapeOutput($report["brand"]); ?>
        <?php echo escapeOutput($report["model"]); ?>
        <?php echo escapeOutput($report["colour"]); ?>
    </p>

    <p>
        <strong>Frame Number:</strong>
        <?php echo escapeOutput($report["frameNumber"]); ?>
    </p>

    <p>
        <strong>Owner:</strong>
        <?php echo escapeOutput($report["fullName"]); ?>
        <br>
        <strong>Email:</strong>
        <?php echo escapeOutput($report["email"]); ?>
        <br>
        <strong>Phone:</strong>
        <?php echo escapeOutput($report["phone"]); ?>
    </p>

    <p>
        <strong>Date Stolen:</strong>
        <?php echo escapeOutput($report["theftDate"]); ?>
        <?php if (!empty($report["theftTime"])): ?>
            at <?php echo escapeOutput($report["theftTime"]); ?>
        <?php endif; ?>
    </p>

    <p>
        <strong>Location:</strong>
        <?php echo escapeOutput($report["location"]); ?>
    </p>

    <?php if (!empty($report["latitude"]) && !empty($report["longitude"])): ?>
        <p>
            <strong>Coordinates:</strong>
            <?php echo escapeOutput($report["latitude"]); ?>,
            <?php echo escapeOutput($report["longitude"]); ?>
        </p>
    <?php endif; ?>

    <p>
        <strong>Description:</strong>
        <?php echo escapeOutput($report["description"]); ?>
    </p>
</section>

<section class="card">
    <h3>Update Investigation</h3>

    <!-- this form updates the investigation status and can add an optional note -->
    <form method="POST" action="updateReport.php?reportId=<?php echo $reportId; ?>">
        <div class="formGroup">
            <label for="status">Investigation Status</label>
            <select id="status" name="status" required>
                <option value="Reported" <?php if ($report["status"] === "Reported") echo "selected"; ?>>Reported</option>
                <option value="Under Investigation" <?php if ($report["status"] === "Under Investigation") echo "selected"; ?>>Under Investigation</option>
                <option value="Recovered" <?php if ($report["status"] === "Recovered") echo "selected"; ?>>Recovered</option>
                <option value="Closed" <?php if ($report["status"] === "Closed") echo "selected"; ?>>Closed</option>
            </select>
        </div>

        <div class="formGroup">
            <label for="noteText">Investigation Note</label>
            <textarea id="noteText" name="noteText" maxlength="1000" placeholder="add an optional investigation update"></textarea>
        </div>

        <input type="submit" value="Update Report">
        <a class="btn" href="stolenBikes.php">Back to Stolen Reports</a>
    </form>
</section>

<section class="card">
    <h3>Investigation Notes</h3>

    <?php if ($notesResult->num_rows > 0): ?>
        <table>
            <tr>
                <th>Officer</th>
                <th>Note</th>
                <th>Date</th>
            </tr>

            <?php while ($note = $notesResult->fetch_assoc()): ?>
                <tr>
                    <td><?php echo escapeOutput($note["fullName"]); ?></td>
                    <td><?php echo escapeOutput($note["noteText"]); ?></td>
                    <td><?php echo escapeOutput($note["createdAt"]); ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No investigation notes have been added yet.</p>
    <?php endif; ?>
</section>

<?php
$notesStmt->close();
include "../includes/footer.php";
?>