<?php
/* createOfficer.php */

/*
    this page allows an admin police user to create police officer accounts
    it is only available to users with the admin role
    new officer accounts are stored in the users table with the officer role
*/

include "../includes/auth.php";
requireRole("admin");

include "../includes/db.php";
include "../includes/header.php";

/*
    this variable stores feedback messages shown to the admin
*/
$message = "";

/*
    this block only runs when the create officer form is submitted
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    /*
        form values are collected from the post request
        trim removes accidental spaces from text inputs
    */
    $fullName = trim($_POST["fullName"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirmPassword"];

    /*
        server side validation checks the officer details before saving them
    */
    if (empty($fullName) || empty($email) || empty($password) || empty($confirmPassword)) {
        $message = "<div class='alert alertError'>Please complete all required fields.</div>";
    } elseif (!isValidText($fullName, 2, 100)) {
        $message = "<div class='alert alertError'>Full name must be 2-100 characters and contain only valid characters.</div>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "<div class='alert alertError'>Please enter a valid email address.</div>";
    } elseif ($password !== $confirmPassword) {
        $message = "<div class='alert alertError'>Passwords do not match.</div>";
    } elseif (strlen($password) < 8) {
		$message = "<div class='alert alertError'>Password must be at least 8 characters long.</div>";
	} elseif (!preg_match("/[A-Z]/", $password)) {
		$message = "<div class='alert alertError'>Password must contain at least one uppercase letter.</div>";
	} elseif (!preg_match("/[a-z]/", $password)) {
		$message = "<div class='alert alertError'>Password must contain at least one lowercase letter.</div>";
	} elseif (!preg_match("/[0-9]/", $password)) {
		$message = "<div class='alert alertError'>Password must contain at least one number.</div>";
	} else {
        /*
            the officer password is hashed before it is stored
        */
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        /*
            police officer accounts use the officer role
        */
        $userRole = "officer";
        $address = "Gloucestershire Constabulary";

        /*
            a prepared statement is used to reduce sql injection risk
        */
        $stmt = $conn->prepare(
            "INSERT INTO users (fullName, email, phone, address, passwordHash, userRole)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        /*
            all values are strings
        */
        $stmt->bind_param("ssssss", $fullName, $email, $phone, $address, $passwordHash, $userRole);

        /*
            execute inserts the new officer account
        */
        if ($stmt->execute()) {
            $message = "<div class='alert alertSuccess'>Police officer account created successfully.</div>";
        } else {
            if ($conn->errno === 1062) {
                $message = "<div class='alert alertError'>This email address is already registered.</div>";
            } else {
                $message = "<div class='alert alertError'>Officer account creation failed.</div>";
            }
        }

        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Create Police Officer Account</h2>

    <p>
        admin users can create login details for police officers
    </p>

    <?php echo $message; ?>

    <!-- this form creates a new officer account in the users table -->
    <form method="POST" action="createOfficer.php">
        <div class="formGroup">
            <label for="fullName">Officer Full Name *</label>
            <input type="text" id="fullName" name="fullName" minlength="2" maxlength="100" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="email">Officer Email Address *</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="formGroup">
            <label for="phone">Officer Phone Number</label>
            <input type="text" id="phone" name="phone" maxlength="30" pattern="[0-9 +()\-]+">
        </div>

        <div class="formGroup">
            <label for="password">Temporary Password *</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="100" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}" title="password must contain at least one uppercase letter, one lowercase letter and one number" required>
        </div>

        <div class="formGroup">
            <label for="confirmPassword">Confirm Temporary Password *</label>
            <input type="password" id="confirmPassword" name="confirmPassword" minlength="8" maxlength="100" required>
        </div>

        <input type="submit" value="Create Officer">
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>