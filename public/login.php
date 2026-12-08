<?php
/* login.php */

/*
    this page allows a public user to log in
    it finds the matching public user in the users table and then verifies the password against the stored password hash
    stores the user details in the session if login is successful
*/

include "../includes/db.php";
include "../includes/header.php";

/*
    this variable stores feedback messages shown to the user like incorrect login details or missing fields
*/
$message = "";


/*
    this only runs when the login form is submitted
    it does not run when the page first loads
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /*
        the email is trimmed to remove accidental spaces
        the password is not trimmed because spaces may be part of a valid password
    */
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    /*
        checks that both required login fields have been completed
    */
    if (empty($email) || empty($password)) {
        $message = "<div class='alert alertError'>Please enter your email and password.</div>";
    } else {

        /*
            this statement searches for a public user with the submitted email
            the user role condition prevents police or admin accounts from logging in through the public login page
        */
        $stmt = $conn->prepare(
            "SELECT userId, fullName, email, passwordHash, userRole
             FROM users
             WHERE email = ? AND userRole = 'public'"
        );

        /*
            bind param attaches the submitted email to the sql placeholder
            the s means the value is a string
        */
        $stmt->bind_param("s", $email);

        /*
            execute runs the select query
        */
        $stmt->execute();

        /*
            get result stores the database result so it can be checked
        */
        $result = $stmt->get_result();

        /*
            there should only be one user because email is unique in the database
        */
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            /*
                password verify checks the plain text password entered by the user against the hashed password stored in the database
                therefore means the website never needs to store plain text passwords
            */
            if (password_verify($password, $user["passwordHash"])) {

                /*
                    session variables are created after a successful login

                    these values are used by other pages to identify the user
                    and check what role they have
                */
                $_SESSION["userId"] = $user["userId"];
                $_SESSION["fullName"] = $user["fullName"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["userRole"] = $user["userRole"];

                /*
                    after successful login the user is sent to the public dashboard
                */
                header("Location: dashboard.php");
                exit();
            } else {

                /*
                    the same error message is used for wrong passwords
                    this avoids revealing whether the email address exists (which could allow for a bruteforce attack)
                */
                $message = "<div class='alert alertError'>Incorrect email or password.</div>";
            }
        } else {

            /*
                the same generic error message is used when no account is found
                this gives less information to attackers
            */
            $message = "<div class='alert alertError'>Incorrect email or password.</div>";
        }

        /*
            closing the statement
        */
        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Public Login</h2>

    <p>
        Log in to manage your registered bicycles and stolen bicycle reports
    </p>

    <?php echo $message; ?>

    <!--
        this form sends the login details to this same page
        the post method is used because the form contains password data
    -->
    <form method="POST" action="login.php">
        <div class="formGroup">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="formGroup">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <input type="submit" value="Log In">
        <a class="btn" href="register.php">Create Account</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>