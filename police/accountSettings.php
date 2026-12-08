<?php
/* accountSettings.php */

/*
    this page lets police officers and admins update their own account details
    officers can change the temporary password created by the admin
    admins can also update their own account details if needed
*/

include "../includes/auth.php";

if (!isLoggedIn() || ($_SESSION["userRole"] !== "officer" && $_SESSION["userRole"] !== "admin")) {
    header("Location: ../index.php");
    exit();
}

include "../includes/db.php";
include "../includes/header.php";

$message = "";
$userId = $_SESSION["userId"];

/*
    this query loads the current police user details
*/
$stmt = $conn->prepare(
    "SELECT fullName, email, phone, passwordHash
     FROM users
     WHERE userId = ? AND userRole IN ('officer', 'admin')"
);

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo "<section class='card'><h2>Error</h2><p>Account not found.</p></section>";
    include "../includes/footer.php";
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

/*
    this block runs when the settings form is submitted
*/
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullName = trim($_POST["fullName"]);
    $phone = trim($_POST["phone"]);
    $currentPassword = $_POST["currentPassword"];
    $newPassword = $_POST["newPassword"];
    $confirmPassword = $_POST["confirmPassword"];

    /*
        name is required because it is displayed on police pages
    */
    if (empty($fullName)) {
        $message = "<div class='alert alertError'>Full name is required.</div>";
    } elseif (!isValidText($fullName, 2, 100)) {
        $message = "<div class='alert alertError'>Full name must be 2-100 characters and contain only valid characters.</div>";
    } elseif ($phone !== "" && !preg_match("/^[0-9 +()-]{7,30}$/", $phone)) {
        $message = "<div class='alert alertError'>Phone number can only contain numbers spaces plus signs brackets and hyphens.</div>";
    } else {
        /*
            this updates the basic account details first
        */
        $updateStmt = $conn->prepare(
            "UPDATE users
             SET fullName = ?, phone = ?
             WHERE userId = ?"
        );

        $updateStmt->bind_param("ssi", $fullName, $phone, $userId);

        if ($updateStmt->execute()) {
            $_SESSION["fullName"] = $fullName;
            $message = "<div class='alert alertSuccess'>Account details updated successfully.</div>";
        } else {
            $message = "<div class='alert alertError'>Account update failed.</div>";
        }

        $updateStmt->close();

        /*
            password is only changed if the user enters password fields
        */
        if ($currentPassword !== "" || $newPassword !== "" || $confirmPassword !== "") {
            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $message = "<div class='alert alertError'>To change password complete all password fields.</div>";
            } elseif (!password_verify($currentPassword, $user["passwordHash"])) {
                $message = "<div class='alert alertError'>Current password is incorrect.</div>";
            } elseif ($newPassword !== $confirmPassword) {
                $message = "<div class='alert alertError'>New passwords do not match.</div>";
            } elseif (strlen($newPassword) < 8) {
				$message = "<div class='alert alertError'>New password must be at least 8 characters long.</div>";
			} elseif (!preg_match("/[A-Z]/", $newPassword)) {
				$message = "<div class='alert alertError'>New password must contain at least one uppercase letter.</div>";
			} elseif (!preg_match("/[a-z]/", $newPassword)) {
				$message = "<div class='alert alertError'>New password must contain at least one lowercase letter.</div>";
			} elseif (!preg_match("/[0-9]/", $newPassword)) {
				$message = "<div class='alert alertError'>New password must contain at least one number.</div>";
			} else {
                /*
                    the new password is hashed before being saved
                */
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

                $passwordStmt = $conn->prepare(
                    "UPDATE users
                     SET passwordHash = ?
                     WHERE userId = ?"
                );

                $passwordStmt->bind_param("si", $newPasswordHash, $userId);

                if ($passwordStmt->execute()) {
                    $message = "<div class='alert alertSuccess'>Account details and password updated successfully.</div>";
                } else {
                    $message = "<div class='alert alertError'>Password update failed.</div>";
                }

                $passwordStmt->close();
            }
        }

        /*
            reloads the user data so the form shows the updated values
        */
        $stmt = $conn->prepare(
            "SELECT fullName, email, phone, passwordHash
             FROM users
             WHERE userId = ? AND userRole IN ('officer', 'admin')"
        );

        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
    }
}
?>

<section class="card">
    <h2>Police Account Settings</h2>

    <p>
        update your police account details or change your password
    </p>

    <?php echo $message; ?>

    <!-- this form updates the logged in police users own account only -->
    <form method="POST" action="accountSettings.php">
        <div class="formGroup">
            <label for="fullName">Full Name *</label>
            <input type="text" id="fullName" name="fullName" value="<?php echo escapeOutput($user["fullName"]); ?>" minlength="2" maxlength="100" pattern="[A-Za-z0-9\s\-']+" required>
        </div>

        <div class="formGroup">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo escapeOutput($user["email"]); ?>" readonly>
        </div>

        <div class="formGroup">
            <label for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" value="<?php echo escapeOutput($user["phone"]); ?>" maxlength="30" pattern="[0-9 +()\-]+">
        </div>

        <h3>Change Password</h3>

        <p>
            leave the password fields blank if you only want to update your name or phone number
        </p>

        <div class="formGroup">
            <label for="currentPassword">Current Password</label>
            <input type="password" id="currentPassword" name="currentPassword" maxlength="100">
        </div>

        <div class="formGroup">
            <label for="newPassword">New Password</label>
            <input type="password" id="newPassword" name="newPassword" minlength="8" maxlength="100">
        </div>

        <div class="formGroup">
            <label for="confirmPassword">Confirm New Password</label>
            <input type="password" id="confirmPassword" name="confirmPassword" minlength="8" maxlength="100">
        </div>

        <input type="submit" value="Update Account">
        <a class="btn" href="dashboard.php">Back to Dashboard</a>
    </form>
</section>

<?php
include "../includes/footer.php";
?>