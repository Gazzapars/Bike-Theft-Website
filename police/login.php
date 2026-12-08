<?php
/* login.php */

/*
    this page allows police officers and police admins to log in
    it checks the email and password against the users table
    only users with officer or admin role can log in here
*/

include "../includes/db.php";
include "../includes/header.php";

/*
    this variable stores feedback messages for the user
*/
$message = "";

/*
    this block only runs when the login form is submitted
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    /*
        the email is trimmed to remove accidental spaces
        the password is not trimmed because spaces could be part of the password
    */
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    /*
        both fields are required for login
    */
    if (empty($email) || empty($password)) {
        $message = "<div class='alert alertError'>Please enter your email and password.</div>";
    } else {
        /*
            this prepared statement searches for a police account
            it allows officer and admin roles only
        */
        $stmt = $conn->prepare(
            "SELECT userId, fullName, email, passwordHash, userRole
             FROM users
             WHERE email = ? AND userRole IN ('officer', 'admin')"
        );

        /*
            bind param attaches the submitted email to the placeholder
        */
        $stmt->bind_param("s", $email);

        /*
            execute runs the select query
        */
        $stmt->execute();

        /*
            get result stores the matching user record if one exists
        */
        $result = $stmt->get_result();

        /*
            email is unique so only one matching account should be found
        */
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            /*
                password verify checks the typed password against the stored hash
            */
            if (password_verify($password, $user["passwordHash"])) {
                /*
                    session values identify the logged in police user across pages
                */
                $_SESSION["userId"] = $user["userId"];
                $_SESSION["fullName"] = $user["fullName"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["userRole"] = $user["userRole"];

                /*
                    successful police users are sent to the police dashboard
                */
                header("Location: dashboard.php");
                exit();
            } else {
                /*
                    generic error message avoids revealing which part was wrong
                */
                $message = "<div class='alert alertError'>Incorrect email or password.</div>";
            }
        } else {
            /*
                generic error message avoids revealing whether the email exists
            */
            $message = "<div class='alert alertError'>Incorrect email or password.</div>";
        }

        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Police Login</h2>

    <p>
        Police officers and admins can log in here to manage stolen bicycle reports
    </p>

    <?php echo $message; ?>

    <!-- this form sends police login details to this same page using post -->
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
        <a class="btn" href="../index.php">Back to Home</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>