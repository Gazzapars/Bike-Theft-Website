<?php
/* index.php */

/*
    this is the public homepage for the bicycle theft website
    it introduces the purpose of the system
    it gives visitors links to register log in or use the police login
*/

include "includes/header.php";
?>

<section class="card">
    <h2>Welcome</h2>

    <p>
        This website works with Gloucestershire Constabulary to reduce bicycle theft.
        Members of the public can register their bicycles, report stolen bicycles
        and view the progress of an investigation.
    </p>

    <p>
        Police officers can view reports and update investigation
        statuses through the secure police dashboard.
    </p>

    <!-- these buttons take users to the main entry points of the website -->
    <a class="btn" href="public/register.php">Register as Public User</a>
    <a class="btn" href="public/login.php">Public Login</a>
    <a class="btn" href="police/login.php">Police Login</a>
</section>

<!-- this section summarises the main functions available in the system -->
<section class="gridThree">
    <div class="featureCard">
        <h3>Register Bicycles</h3>
        <p>
            Store bicycle details such as frame number, brand, model, colour,
            wheel size, gears, brake type and image.
        </p>
    </div>

    <div class="featureCard">
        <h3>Report Theft</h3>
        <p>
            Public users can report a registered bicycle as stolen
            and provide location, date, time and description details.
        </p>
    </div>

    <div class="featureCard">
        <h3>Police Investigation</h3>
        <p>
            Police users can filter through reports and update the
            investigation status.
        </p>
    </div>
</section>

<?php
include "includes/footer.php";
?>