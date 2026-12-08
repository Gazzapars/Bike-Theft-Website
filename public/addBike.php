<?php
/* addbike.php */
/*
    allows a logged in public user to register a bike
    the bike is linked to the logged in users userId
	the bike details are validated
	an SQL statement is used to save the bike details and the image
*/


include "../includes/auth.php";
requireRole("public"); 
include "../includes/db.php";
include "../includes/header.php";


/* 
	this is used to show feedback to the user 
*/
$message = "";


/* 
	runs when the user submits the bicycle registration form 
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	/* 
		get the userId to record the bike correctly 
	*/
    $userId = $_SESSION["userId"];

	/* 
		remove spaces from start and end 
	*/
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
		variable for the image if the user decides to upload one
	*/
    $imagePath = "";

	
    /* 
		server side validation for type, length and format before saving data
	*/
	if (!isValidText($brand, 2, 20)) {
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
			bicycle image upload (optional for the user) 
		*/
        if (isset($_FILES["bikeImage"]) && $_FILES["bikeImage"]["error"] === 0) {
            $uploadDirectory = "../assets/uploads/";

            $originalFileName = basename($_FILES["bikeImage"]["name"]);
			/* get the file extension for later */
            $fileExtension = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
			/* limit the extenstions for the bike images here */
            $allowedExtensions = ["jpg", "jpeg", "png", "gif"];

            if (in_array($fileExtension, $allowedExtensions)) {
                /* create the unique random filename to prevent overwriting files */
                $newFileName = "bike_" . time() . "_" . rand(1000, 9999) . "." . $fileExtension;
                $targetFile = $uploadDirectory . $newFileName;
				
				/* move the image to the uploads folder */
                if (move_uploaded_file($_FILES["bikeImage"]["tmp_name"], $targetFile)) {
                    $imagePath = "assets/uploads/" . $newFileName;
                } else {
                    $message = "<div class='alert alertError'>Image upload failed.</div>";
                }
            } else {
                $message = "<div class='alert alertError'>Only JPG, JPEG, PNG and GIF files are allowed</div>";
            }
        }

        /* 
			insert the bicycle if no image upload error occurred 
		*/
        if ($message === "") {
            $stmt = $conn->prepare(
                "INSERT INTO bikes
                (userId, mpn, brand, model, bikeType, wheelSize, colour, gears, brakeType, suspension, gender, ageGroup, imagePath, frameNumber)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
			/* connect php to sql placeholders */
            $stmt->bind_param(
				/* user id is an int the rest are strings */
                "isssssssssssss",
                $userId,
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
                $imagePath,
                $frameNumber
            );

            if ($stmt->execute()) {
                $message = "<div class='alert alertSuccess'>Bicycle registered successfully.</div>";
            } else {
                $message = "<div class='alert alertError'>Bicycle registration failed.</div>";
            }

            $stmt->close();
        }
    }
}
?>

<section class="card">
    <h2>Register a Bicycle</h2>

    <p>
        Enter the bicycle details below. Brand, model, colour and frame number
        are required because they help identify the bicycle if it is stolen.
    </p>

    <?php echo $message; ?>
	<!-- 
		multipart/form data is needed due to the form including a file 
	-->
    <form method="POST" action="addBike.php" enctype="multipart/form-data">
        <div class="formGroup">
            <label for="mpn">Manufacturer Part Number</label>
            <input type="text" id="mpn" name="mpn">
        </div>

        <div class="formGroup">
            <label for="brand">Brand *</label>
            <input type="text" id="brand" name="brand" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="model">Model *</label>
            <input type="text" id="model" name="model" minlength="1" maxlength="20" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="bikeType">Type</label>
            <input type="text" id="bikeType" name="bikeType" minlength="2" maxlength="100" pattern="[A-Za-z0-9\s\-']+" placeholder="Mountain Bike, Electric Bike, BMX">
        </div>

        <div class="formGroup">
            <label for="wheelSize">Wheel Size</label>
            <input type="number" step="0.1" min="8" max="36" id="wheelSize" name="wheelSize" placeholder="14, 20, 26, 27.5, 29">
        </div>

        <div class="formGroup">
            <label for="colour">Colour *</label>
            <input type="text" id="colour" name="colour" minlength="3" maxlength="15" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="gears">Number of Gears</label>
            <input type="number" min="1" max="20" id="gears" name="gears" placeholder="6, 7, 8, 14">
        </div>

        <div class="formGroup">
            <label for="brakeType">Brake Type</label>
            <input type="text" id="brakeType" name="brakeType" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" placeholder="V-Brakes, Hydraulic Disc, Rim Brakes">
        </div>

        <div class="formGroup">
            <label for="suspension">Suspension</label>
            <input type="text" id="suspension" name="suspension" minlength="2" maxlength="20" pattern="[A-Za-z0-9\s\-']+" placeholder="Front, Full, None">
        </div>

        <div class="formGroup">
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
                <option value="">Select</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Unisex">Unisex</option>
            </select>
        </div>

        <div class="formGroup">
            <label for="ageGroup">Age Group</label>
            <input type="text" id="ageGroup" name="ageGroup" minlength="1" maxlength="30" pattern="[A-Za-z0-9\s\-']+" placeholder="Adult, Child, 8-10, 10-12">
        </div>

        <div class="formGroup">
            <label for="frameNumber">Frame Number *</label>
            <input type="text" id="frameNumber" name="frameNumber" minlength="5" maxlength="30" pattern="[A-Za-z0-9\- ]+" required>
        </div>

        <div class="formGroup">
            <label for="bikeImage">Bicycle Image</label>
            <input type="file" id="bikeImage" name="bikeImage" accept=".jpg,.jpeg,.png,.gif">
            <p id="selectedFileName"></p>
        </div>

        <input type="submit" value="Register Bicycle">
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>