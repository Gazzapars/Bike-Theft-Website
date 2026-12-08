<?php
/* reportStolen.php */

/*
    this page allows a logged in public user to report one of their own registered bicycles as stolen
    the page checks that a bike id has been passed in the url
    checks that the bike belongs to the logged in user
    checks that the bike does not already have an active stolen report
    inserts a new record into the theftReports table if the form is submitted
*/

/*
    auth php starts the session and checks access control
    only public users should be able to report a bicycle stolen
*/
include "../includes/auth.php";
requireRole("public");

/*
    db php provides the database connection
    header php displays the shared page header and navigation
*/
include "../includes/db.php";
include "../includes/header.php";

/*
    message stores feedback shown to the user
    userId is taken from the session so the report can be linked to the correct user
*/
$message = "";
$userId = $_SESSION["userId"];

/*
    the bike id is required because the page needs to know which bicycle is being reported
    if no bike id is provided the page stops and shows an error
*/
if (!isset($_GET["bikeId"])) {
    echo "<section class='card'><h2>Error</h2><p>No bicycle selected.</p></section>";
    include "../includes/footer.php";
    exit();
}

/*
    intval converts the bike id from the url into an integer
    this helps make sure the value is treated as a number before it is used
*/
$bikeId = intval($_GET["bikeId"]);

/*
    this prepared statement selects the chosen bicycle
    the query uses both bikeId and userId
    this prevents one public user from reporting another users bicycle
*/
$stmt = $conn->prepare(
    "SELECT bikeId, brand, model, colour, frameNumber
     FROM bikes
     WHERE bikeId = ? AND userId = ?"
);

/*
    both values are integers
*/
$stmt->bind_param("ii", $bikeId, $userId);

/*
    execute runs the select query
*/
$stmt->execute();

/*
    get result stores the selected bicycle record
*/
$bikeResult = $stmt->get_result();

/*
    if no matching bike is found the page stops
    this protects against invalid bike ids and unauthorised access
*/
if ($bikeResult->num_rows !== 1) {
    echo "<section class='card'><h2>Error</h2><p>Bicycle not found or access denied.</p></section>";
    include "../includes/footer.php";
    exit();
}

/*
    fetch assoc converts the selected bike row into an associative array
    this makes fields such as brand and model easier to display
*/
$bike = $bikeResult->fetch_assoc();

/*
    closing the statement
*/
$stmt->close();

/*
    this query checks whether the selected bike already has an active stolen report
    active reports are those with reported or under investigation status
    this prevents duplicate active theft reports for the same bike
*/
$checkStmt = $conn->prepare(
    "SELECT reportId
     FROM theftReports
     WHERE bikeId = ? AND status IN ('Reported', 'Under Investigation')"
);

/*
    bikeId is bound as an integer
*/
$checkStmt->bind_param("i", $bikeId);

/*
    execute runs the duplicate report check
*/
$checkStmt->execute();

/*
    the result is used to decide whether the report form should be accepted
*/
$existingReport = $checkStmt->get_result();

/*
    if an active report already exists an error message is shown
*/
if ($existingReport->num_rows > 0) {
    $message = "<div class='alert alertError'>This bicycle already has an active stolen report.</div>";
}

/*
    closing the statement frees server resources
*/
$checkStmt->close();

/*
    this block only runs when the stolen report form is submitted
    the message check prevents insertion if the bike already has an active report
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && $message === "") {

    /*
        form values are collected from the post request
        trim removes unnecessary spaces from the beginning and end of text values
    */
    $theftDate = $_POST["theftDate"];
    $theftTime = $_POST["theftTime"];
    $location = trim($_POST["location"]);
    $latitude = trim($_POST["latitude"]);
    $longitude = trim($_POST["longitude"]);
    $description = trim($_POST["description"]);

    /*
        theft date and location are required because they are essential report details
    */
    if (empty($theftDate) || empty($location)) {
        $message = "<div class='alert alertError'>Please enter the theft date and location.</div>";
    } else {

        /*
            latitude and longitude are optional
            if the user leaves them empty they are stored as null in the database
            this is cleaner than storing empty strings in decimal fields
        */
        $latitude = $latitude === "" ? null : $latitude;
        $longitude = $longitude === "" ? null : $longitude;

        /*
            this prepared statement inserts the stolen bicycle report
            the starting status is reported
            updatedAt is set to the current time using now
        */
        $stmt = $conn->prepare(
            "INSERT INTO theftReports
            (bikeId, userId, theftDate, theftTime, location, latitude, longitude, description, status, updatedAt)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Reported', NOW())"
        );

        /*
            bind param attaches the submitted values to the sql placeholders
            bikeId and userId are integers
            theft date theft time and location are strings
            latitude and longitude are decimals
            description is a string
        */
        $stmt->bind_param(
            "iisssdds",
            $bikeId,
            $userId,
            $theftDate,
            $theftTime,
            $location,
            $latitude,
            $longitude,
            $description
        );

        /*
            execute runs the insert query
            the user is shown a success message if the report is saved
            otherwise an error message is shown
        */
        if ($stmt->execute()) {
            $message = "<div class='alert alertSuccess'>Stolen bicycle report submitted successfully.</div>";
        } else {
            $message = "<div class='alert alertError'>Report submission failed.</div>";
        }

        /*
            closing the statement
        */
        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Report Bicycle Stolen</h2>

    <p>
        You are reporting the following bicycle:
    </p>

    <p>
        <!--
            escape output is used when displaying database values
            this helps reduce cross site scripting risk
        -->
        <strong><?php echo escapeOutput($bike["brand"]); ?></strong>
        <?php echo escapeOutput($bike["model"]); ?>,
        <?php echo escapeOutput($bike["colour"]); ?>,
        Frame Number:
        <?php echo escapeOutput($bike["frameNumber"]); ?>
    </p>

    <?php echo $message; ?>

    <!--
        the bike id is kept in the form action so the same selected bike is reported after submission
        confirmForm is used by javascript to ask the user to confirm before submitting
    -->
    <form method="POST" action="reportStolen.php?bikeId=<?php echo $bikeId; ?>" class="confirmForm">
        <div class="formGroup">
            <label for="theftDate">Date Stolen *</label>
            <input type="date" id="theftDate" name="theftDate" min="2000-01-01" max="<?php echo date('Y-m-d'); ?>" required>
        </div>

        <div class="formGroup">
            <label for="theftTime">Approximate Time Stolen</label>
            <input type="time" id="theftTime" name="theftTime">
        </div>

        <div class="formGroup">
            <label for="location">Location Stolen From *</label>
            <input type="text" id="location" name="location" minlength="5" maxlength="255" pattern="[A-Za-z0-9\s\-']+" placeholder="Example: Cheltenham High Street" required>
        </div>

        <div class="formGroup">
            <label for="latitude">Latitude</label>
            <input type="number" step="0.000001" min="-90" max="90" id="latitude" name="latitude">
        </div>

        <div class="formGroup">
            <label for="longitude">Longitude</label>
            <input type="number" step="0.000001" min="-180" max="180" id="longitude" name="longitude">
        </div>

        <div class="formGroup">
            <label for="description">Description of Incident</label>
            <textarea id="description" name="description" maxlength="1000" placeholder="Add any useful details about the theft."></textarea>
        </div>

        <input type="submit" value="Submit Stolen Report">
        <a class="btn" href="myBikes.php">Back to My Bicycles</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>