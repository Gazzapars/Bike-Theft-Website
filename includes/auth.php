<?php
/* auth.php */

/*
    contains reusable authentication, output escaping and validation functions.
	used for pages that:
		start or read the current PHP session
		check whether a user is logged in
		check whether a user has the correct role
		display user/database content
		validate inputs before saving it to MySQL
*/


/*
    start the session only if one has not already been started
    after login, userId and userRole are stored in $_SESSION.
*/
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


/*
    checks whether user is currently logged in
    if userId exists in the session, the website treats the visitor as logged in
*/
function isLoggedIn() {
    return isset($_SESSION['userId']);
}


/*
    checks the logged in users role
*/
function hasRole($role) {
    return isset($_SESSION['userRole']) && $_SESSION['userRole'] === $role;
}


/*
    redirects users to the login page if they are not logged in
*/
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

/*
    restricts a page to users with a specific role
    if the user is not logged in or has the wrong role they are redirected away from the protected page.
*/
function requireRole($role) {
    if (!isLoggedIn() || !hasRole($role)) {
        header("Location: ../index.php");
        exit();
    }
}

/*
    displays user or database text on a web page
    htmlspecialchars() converts special characters into safe HTML entities which helps reduce Cross-Site Scripting risk when displaying content that originally came from users or the database.
*/
function escapeOutput($text) {
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

/*
    checks whether a text field contains only suitable characters (letters, numbers, spaces, hyphens and apostrophes)

    the minimum and maximum lengths are passed into the function so it can be reused for different fields
*/
function isValidText($text, $minLength, $maxLength) {
    $text = trim($text);

    if (strlen($text) < $minLength || strlen($text) > $maxLength) {
        return false;
    }

    return preg_match("/^[a-zA-Z0-9\s\-']+$/", $text);
}

/*
    checks whether a value is a whole number
    empty values return true because some fields are optional
*/
function isValidInteger($value, $min = null, $max = null) {
    if ($value === "") {
        return true;
    }

    if (!ctype_digit($value)) {
        return false;
    }

    $number = intval($value);

    if ($min !== null && $number < $min) {
        return false;
    }

    if ($max !== null && $number > $max) {
        return false;
    }

    return true;
}

/*
    checks whether a value is a decimal number
    optional minimum and maximum values are used to block unrealistic or invalid numbers
*/
function isValidDecimal($value, $min = null, $max = null) {
    if ($value === "") {
        return true;
    }

    if (!is_numeric($value)) {
        return false;
    }

    $number = floatval($value);

    if ($min !== null && $number < $min) {
        return false;
    }

    if ($max !== null && $number > $max) {
        return false;
    }

    return true;
}

/*
    checks whether a date is real and within an allowed range
    checkdate() confirms that the date actually exists
    also checks that the date is not too old and not in the future
*/
function isValidDateRange($date, $minDate, $maxDate) {
    $dateParts = explode("-", $date);

    if (count($dateParts) !== 3) {
        return false;
    }

    if (!checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])) {
        return false;
    }

    return $date >= $minDate && $date <= $maxDate;
}
?>