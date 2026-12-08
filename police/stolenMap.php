<?php
/* stolenMap.php */

/*
    this page shows stolen bicycle reports on a map
    it is available to police officers and admins
    only reports with latitude and longitude can appear on the map
*/

include "../includes/auth.php";

if (!isLoggedIn() || ($_SESSION["userRole"] !== "officer" && $_SESSION["userRole"] !== "admin")) {
    header("Location: ../index.php");
    exit();
}

include "../includes/db.php";
include "../includes/header.php";

/*
    this query gets stolen report locations and bike details for the map markers
*/
$stmt = $conn->prepare(
    "SELECT theftReports.reportId, theftReports.theftDate, theftReports.location,
            theftReports.latitude, theftReports.longitude, theftReports.status,
            bikes.brand, bikes.model, bikes.colour, bikes.frameNumber,
            users.fullName
     FROM theftReports
     INNER JOIN bikes ON theftReports.bikeId = bikes.bikeId
     INNER JOIN users ON theftReports.userId = users.userId
     WHERE theftReports.latitude IS NOT NULL
     AND theftReports.longitude IS NOT NULL
     ORDER BY theftReports.reportedAt DESC"
);

$stmt->execute();
$result = $stmt->get_result();

$mapReports = [];

/*
    each report is added to an array that will be converted into javascript data
*/
while ($report = $result->fetch_assoc()) {
    $mapReports[] = $report;
}

$stmt->close();
?>

<!-- leaflet css is used to style the interactive map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<section class="card">
    <h2>Stolen Bicycle Map</h2>

    <p>
        This map shows the reported bicycles where latitude and longitude have been provided
    </p>

    <a class="btn" href="stolenBikes.php">Back to Stolen Reports</a>
    <a class="btn" href="dashboard.php">Back to Dashboard</a>
</section>

<section class="card">
    <div id="stolenMap"></div>
</section>

<style>
    #stolenMap {
        width: 100%;
        height: 520px;
        border-radius: 10px;
        border: 1px solid #d9e2ec;
    }
</style>

<!-- leaflet javascript provides the map and marker functions -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    /*
        php converts the stolen report array into json
        javascript then uses this data to place markers on the map
    */
    const stolenReports = <?php echo json_encode($mapReports); ?>;

    /*
        the map starts centred around gloucestershire
        users can zoom and move the map normally
    */
    const map = L.map("stolenMap").setView([51.8642, -2.2382], 10);

    /*
        openstreetmap tiles are used as the base map layer
    */
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    /*
        markers are added for each stolen report that has coordinates
    */
    stolenReports.forEach(function (report) {
        const latitude = parseFloat(report.latitude);
        const longitude = parseFloat(report.longitude);

        if (!isNaN(latitude) && !isNaN(longitude)) {
            const popupContent =
                "<strong>" + report.brand + " " + report.model + "</strong><br>" +
                "colour: " + report.colour + "<br>" +
                "frame number: " + report.frameNumber + "<br>" +
                "owner: " + report.fullName + "<br>" +
                "location: " + report.location + "<br>" +
                "date stolen: " + report.theftDate + "<br>" +
                "status: " + report.status + "<br>" +
                "<a href='updateReport.php?reportId=" + report.reportId + "'>update report</a>";

            L.marker([latitude, longitude]).addTo(map).bindPopup(popupContent);
        }
    });

    /*
        if there are no reports with coordinates a popup explains why the map is empty
    */
    if (stolenReports.length === 0) {
        L.popup()
            .setLatLng([51.8642, -2.2382])
            .setContent("no stolen reports with coordinates are available")
            .openOn(map);
    }
</script>

<?php
include "../includes/footer.php";
?>