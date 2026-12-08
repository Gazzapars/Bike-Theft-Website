<?php
/* myBikes.php */

/*
    this page shows all bicycles registered by the logged in public user
    it uses the userId stored in the session
    selects only bikes owned by that user
    displays the results in a table
    gives the user an option to report a bike as stolen
*/


/*
    auth php starts the session and checks access control
    only public users should be able to view their registered bikes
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
    the logged in users id is taken from the session
    this is used in the sql query so users can only see their own bikes
*/
$userId = $_SESSION["userId"];


/*
    this statement selects bicycles that belong to the logged in user
    the userId condition is important because it prevents a public user from viewing bikes registered by another public user
*/
$stmt = $conn->prepare(
    "SELECT bikeId, mpn, brand, model, bikeType, wheelSize, colour, gears,
            brakeType, suspension, gender, ageGroup, imagePath, frameNumber,
            registrationDate
     FROM bikes
     WHERE userId = ?
     ORDER BY registrationDate DESC"
);

/*
    bind param attaches the logged in users id to the sql placeholder
    "i" means the value is an integer
*/
$stmt->bind_param("i", $userId);

/*
    execute runs the select query
*/
$stmt->execute();

/*
    get result stores the selected bike records so they can be displayed
*/
$result = $stmt->get_result();
?>

<section class="card">
    <h2>My Registered Bicycles</h2>

    <p>
        This page lists all bicycles registered to your account. A registered
        bicycle can be reported stolen if required.
    </p>

    <a class="btn" href="addBike.php">Register Another Bicycle</a>
    <a class="btn" href="dashboard.php">Back to Dashboard</a>
</section>

<?php if ($result->num_rows > 0): ?>
    <!--
        the table is only displayed if the user has at least one registered bike
    -->
    <table>
        <tr>
            <th>Image</th>
            <th>Brand</th>
            <th>Model</th>
            <th>Colour</th>
            <th>Frame Number</th>
            <th>Registered</th>
            <th>Action</th>
        </tr>

        <?php while ($bike = $result->fetch_assoc()): ?>
            <!--
                each loop displays one bike record from the database
            -->
            <tr>
                <td>
                    <?php if (!empty($bike["imagePath"])): ?>
                        <!--
                            the image path is escaped before being displayed
                            this reduces the risk of unsafe output
                        -->
                        <img class="bikeImage"
                             src="../<?php echo escapeOutput($bike["imagePath"]); ?>"
                             alt="Registered bicycle image">
                    <?php else: ?>
                        No image
                    <?php endif; ?>
                </td>

                <!--
                    escape output is used when displaying database values
                    this helps reduce cross site scripting risk
                -->
                <td><?php echo escapeOutput($bike["brand"]); ?></td>
                <td><?php echo escapeOutput($bike["model"]); ?></td>
                <td><?php echo escapeOutput($bike["colour"]); ?></td>
                <td><?php echo escapeOutput($bike["frameNumber"]); ?></td>
                <td><?php echo escapeOutput($bike["registrationDate"]); ?></td>

                <td>
					<a class="btn" href="editBike.php?bikeId=<?php echo $bike["bikeId"]; ?>">
						Edit
					</a>
					
                    <!--
                        the bike id is passed in the url so the report stolen page
                        knows which registered bicycle is being reported
                    -->
                    <a class="btn" href="reportStolen.php?bikeId=<?php echo $bike["bikeId"]; ?>">
                        Report Stolen
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php else: ?>
    <!--
        this message is shown if the user has not registered any bikes yet
    -->
    <section class="card">
        <p>You have not registered any bicycles yet.</p>
    </section>
<?php endif; ?>

<?php
/*
    closing the statement
*/
$stmt->close();

include "../includes/footer.php";
?>