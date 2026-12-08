<?php
/* editBike.php */

/*
    this page allows a logged in public user to edit one of their own bicycles
    it checks that the selected bike belongs to the logged in user
    it updates the bike details in the bikes table after validation
*/

include "../includes/auth.php";
requireRole("public");

include "../includes/db.php";
include "../includes/header.php";

$message = "";
$userId = $_SESSION["userId"];

/*
    the bike id is required so the page knows which bike is being edited
*/
if (!isset($_GET["bikeId"])) {
    echo "<section class='card'><h2>Error</h2><p>No bicycle selected.</p></section>";
    include "../includes/footer.php";
    exit();
}

$bikeId = intval($_GET["bikeId"]);

/*
    this query gets the selected bike and confirms it belongs to the logged in user
*/
$stmt = $conn->prepare(
    "SELECT bikeId, mpn, brand, model, bikeType, wheelSize, colour, gears,
            brakeType, suspension, gender, ageGroup, imagePath, frameNumber
     FROM bikes
     WHERE bikeId = ? AND userId = ?"
);

$stmt->bind_param("ii", $bikeId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo "<section class='card'><h2>Error</h2><p>Bicycle not found or access denied.</p></section>";
    include "../includes/footer.php";
    exit();
}

$bike = $result->fetch_assoc();
$stmt->close();

/*
    this block runs when the edit bike form is submitted
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mpn = trim($_POST["mpn"]);
    $brand = trim($_POST["brand"]);
    $model = trim($_POST["model"]);
    $bikeType = trim($_POST["bikeType"]);
    $wheelSize = trim($_POST["wheelSize"]);
    $colour = trim($_POST["colour"]);
    $gears = trim($_POST["gears"]);
    $brakeType = trim($_POST["brakeType"]);
    $suspension = trim($_POST["suspension"]);
    $gender = trim($_POST["gender"]);
    $ageGroup = trim($_POST["ageGroup"]);
    $frameNumber = trim($_POST["frameNumber"]);

    /*
        server side validation checks the updated values before saving them
    */
    if ($mpn !== "" && !preg_match("/^[a-zA-Z0-9\- ]{1,100}$/", $mpn)) {
        $message = "<div class='alert alertError'>Manufacturer part number contains invalid characters.</div>";
    } elseif (!isValidText($brand, 2, 20)) {
        $message = "<div class='alert alertError'>Brand must be 2-20 characters and contain only letters, numbers, spaces, hyphens or apostrophes.</div>";
    } elseif (!isValidText($model, 1, 20)) {
        $message = "<div class='alert alertError'>Model must be 1-20 characters and contain only letters, numbers, spaces, hyphens or apostrophes.</div>";
    } elseif ($bikeType !== "" && !isValidText($bikeType, 2, 100)) {
        $message = "<div class='alert alertError'>Bike type contains invalid characters.</div>";
    } elseif ($wheelSize !== "" && !isValidDecimal($wheelSize, 8, 36)) {
        $message = "<div class='alert alertError'>Wheel size must be a number between 8 and 36.</div>";
    } elseif (!isValidText($colour, 3, 15)) {
        $message = "<div class='alert alertError'>Colour must be 3-15 characters and contain only letters, numbers, spaces, hyphens or apostrophes.</div>";
    } elseif ($gears !== "" && !isValidInteger($gears, 1, 20)) {
        $message = "<div class='alert alertError'>Number of gears must be a whole number between 1 and 20.</div>";
    } elseif ($brakeType !== "" && !isValidText($brakeType, 2, 20)) {
        $message = "<div class='alert alertError'>Brake type contains invalid characters.</div>";
    } elseif ($suspension !== "" && !isValidText($suspension, 2, 20)) {
        $message = "<div class='alert alertError'>Suspension contains invalid characters.</div>";
    } elseif ($gender !== "" && !in_array($gender, ["Male", "Female", "Unisex"])) {
        $message = "<div class='alert alertError'>Please select a valid gender option.</div>";
    } elseif ($ageGroup !== "" && !isValidText($ageGroup, 1, 30)) {
        $message = "<div class='alert alertError'>Age group contains invalid characters.</div>";
    } elseif (!preg_match("/^[a-zA-Z0-9\- ]{5,30}$/", $frameNumber)) {
        $message = "<div class='alert alertError'>Frame number must be 5-30 characters and contain only letters, numbers, spaces and hyphens.</div>";
    } else {
        /*
            this prepared statement updates the selected bike
            the userId condition makes sure users can only update their own bikes
        */
        $updateStmt = $conn->prepare(
            "UPDATE bikes
             SET mpn = ?, brand = ?, model = ?, bikeType = ?, wheelSize = ?, colour = ?,
                 gears = ?, brakeType = ?, suspension = ?, gender = ?, ageGroup = ?, frameNumber = ?
             WHERE bikeId = ? AND userId = ?"
        );

        $updateStmt->bind_param(
            "ssssssssssssii",
            $mpn,
            $brand,
            $model,
            $bikeType,
            $wheelSize,
            $colour,
            $gears,
            $brakeType,
            $suspension,
            $gender,
            $ageGroup,
            $frameNumber,
            $bikeId,
            $userId
        );

        if ($updateStmt->execute()) {
            $message = "<div class='alert alertSuccess'>Bicycle details updated successfully.</div>";
        } else {
            $message = "<div class='alert alertError'>Bicycle update failed.</div>";
        }

        $updateStmt->close();

        /*
            reloads the bike details so the form shows the updated values
        */
        $stmt = $conn->prepare(
            "SELECT bikeId, mpn, brand, model, bikeType, wheelSize, colour, gears,
                    brakeType, suspension, gender, ageGroup, imagePath, frameNumber
             FROM bikes
             WHERE bikeId = ? AND userId = ?"
        );

        $stmt->bind_param("ii", $bikeId, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $bike = $result->fetch_assoc();
        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Edit Bicycle Details</h2>

    <p>
        Update your bicycle details below if something is incorrect
    </p>

    <?php echo $message; ?>

    <?php if (!empty($bike["imagePath"])): ?>
        <p>
            <img class="bikeImage"
                 src="../<?php echo escapeOutput($bike["imagePath"]); ?>"
                 alt="registered bicycle image">
        </p>
    <?php endif; ?>

    <!-- this form updates the logged in users selected bike -->
    <form method="POST" action="editBike.php?bikeId=<?php echo $bikeId; ?>">
        <div class="formGroup">
            <label for="mpn">Manufacturer Part Number</label>
            <input type="text" id="mpn" name="mpn" maxlength="100" pattern="[A-Za-z0-9\- ]+" value="<?php echo escapeOutput($bike["mpn"]); ?>">
        </div>

        <div class="formGroup">
            <label for="brand">Brand *</label>
            <input type="text" id="brand" name="brand" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["brand"]); ?>" required>
        </div>

        <div class="formGroup">
            <label for="model">Model *</label>
            <input type="text" id="model" name="model" minlength="1" maxlength="20" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["model"]); ?>" required>
        </div>

        <div class="formGroup">
            <label for="bikeType">Type</label>
            <input type="text" id="bikeType" name="bikeType" minlength="2" maxlength="100" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["bikeType"]); ?>">
        </div>

        <div class="formGroup">
            <label for="wheelSize">Wheel Size</label>
            <input type="number" step="0.1" min="8" max="36" id="wheelSize" name="wheelSize" value="<?php echo escapeOutput($bike["wheelSize"]); ?>">
        </div>

        <div class="formGroup">
            <label for="colour">Colour *</label>
            <input type="text" id="colour" name="colour" minlength="3" maxlength="15" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["colour"]); ?>" required>
        </div>

        <div class="formGroup">
            <label for="gears">Number of Gears</label>
            <input type="number" min="1" max="20" id="gears" name="gears" value="<?php echo escapeOutput($bike["gears"]); ?>">
        </div>

        <div class="formGroup">
            <label for="brakeType">Brake Type</label>
            <input type="text" id="brakeType" name="brakeType" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["brakeType"]); ?>">
        </div>

        <div class="formGroup">
            <label for="suspension">Suspension</label>
            <input type="text" id="suspension" name="suspension" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["suspension"]); ?>">
        </div>

        <div class="formGroup">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="">Select</option>
                <option value="Male" <?php if ($bike["gender"] === "Male") echo "selected"; ?>>Male</option>
                <option value="Female" <?php if ($bike["gender"] === "Female") echo "selected"; ?>>Female</option>
                <option value="Unisex" <?php if ($bike["gender"] === "Unisex") echo "selected"; ?>>Unisex</option>
            </select>
        </div>

        <div class="formGroup">
            <label for="ageGroup">Age Group</label>
            <input type="text" id="ageGroup" name="ageGroup" minlength="1" maxlength="30" pattern="[A-Za-z0-9\s\-']+" value="<?php echo escapeOutput($bike["ageGroup"]); ?>">
        </div>

        <div class="formGroup">
            <label for="frameNumber">Frame Number *</label>
            <input type="text" id="frameNumber" name="frameNumber" minlength="5" maxlength="30" pattern="[A-Za-z0-9\- ]+" value="<?php echo escapeOutput($bike["frameNumber"]); ?>" required>
        </div>

        <input type="submit" value="Update Bicycle">
        <a class="btn" href="myBikes.php">Back to My Bicycles</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>