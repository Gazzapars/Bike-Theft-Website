<?php
/* register.php */

/*
    this page allows a public user to create an account
    it hashes the password before it is stored
    inserts the new user into the users table as a public user
*/

include "../includes/db.php";
include "../includes/header.php";

/*
    this variable stores feedback messages shown to the user
    for example registration success or validation errors
*/
$message = "";

/*
    this block only runs when the registration form is submitted
    it does not run when the page first loads
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /*
        form values are collected from the post request
        trim removes extra spaces to help keep the database values cleaner
    */
    $fullName = trim($_POST["fullName"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);
    $password = $_POST["password"];
    $confirmPassword = $_POST["confirmPassword"];

    /*
        server side validation checks the submitted data before it is saved
    */
    if (empty($fullName) || empty($email) || empty($password) || empty($confirmPassword)) {
        $message = "<div class='alert alertError'>Please complete all required fields.</div>";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        /*
            checks whether the email uses a valid email format
        */
        $message = "<div class='alert alertError'>Please enter a valid email address.</div>";

    } elseif ($password !== $confirmPassword) {
        /*
            the confirmation password must match the original password
        */
        $message = "<div class='alert alertError'>Passwords do not match.</div>";

		/*
			password validation
		*/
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
            password hash converts the plain text password into a secure hash
            password verify is later used during login to check the password
        */
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        /*
            a statement is used to insert the new user
            placeholders are used instead of directly placing form input into sql which helps reduce sql injection risk
        */
        $stmt = $conn->prepare(
            "INSERT INTO users (fullName, email, phone, address, passwordHash, userRole)
             VALUES (?, ?, ?, ?, ?, 'public')"
        );

        /*
            bind param attaches the submitted values to the sql placeholders
            all five values are strings
        */
        $stmt->bind_param("sssss", $fullName, $email, $phone, $address, $passwordHash);

        /*
            execute runs the insert query
            if the insert works the user sees a success message
            if the email already exists the duplicate email error is handled separately
        */
        if ($stmt->execute()) {
            $message = "<div class='alert alertSuccess'>Registration successful.</div>";
        } else {
            /*
                mysql error 1062 means a duplicate value was entered into a unique field
                in this table email is unique so this usually means the email is already registered
            */
            if ($conn->errno === 1062) {
                $message = "<div class='alert alertError'>This email address is already registered.</div>";
            } else {
                $message = "<div class='alert alertError'>Registration failed. Please try again.</div>";
            }
        }

        /*
            closing the statement
        */
        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Public User Registration</h2>

    <p>
        Create an account to register bicycles, report stolen bicycles and check
        investigation progress.
    </p>

    <?php echo $message; ?>

    <!--
        this form sends the public user registration details to this same page
        the post method is used because the form includes sensitive password data
    -->
    <form method="POST" action="register.php">
        <div class="formGroup">
            <label for="fullName">Full Name *</label>
            <input type="text" id="fullName" name="fullName" minlength="2" maxlength="100" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="formGroup">
            <label for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" maxlength="30" pattern="[0-9 +()\-]+">
        </div>

        <div class="formGroup">
            <label for="address">Address</label>
            <textarea id="address" name="address" maxlength="255"></textarea>
        </div>

        <div class="formGroup">
            <label for="password">Password *</label>
            <input type="password" id="password" name="password" minlength="8" maxlength="100" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}" title="Password must contain at least 8 characters, one uppercase letter, one lowercase letter and one number" required>
        </div>

        <div class="formGroup">
            <label for="confirmPassword">Confirm Password *</label>
            <input type="password" id="confirmPassword" name="confirmPassword" minlength="8" maxlength="100" required>
        </div>

        <input type="submit" value="Register">
        <a class="btn" href="login.php">Already have an account?</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>