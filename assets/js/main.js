/* main.js */

/*
    shared javascript for the website
    jquery is used for small front end interactions
*/

$(document).ready(function () {
    /*
        this confirmation runs before forms with the confirmForm class are submitted
        it is used for actions such as reporting a bike stolen
    */
    $(".confirmForm").on("submit", function () {
        return confirm("Are you sure you want to continue?");
    });

    /*
        this runs when a user selects a file in any file upload input
        it extracts the selected filename and displays it on the page
    */
    $("input[type='file']").on("change", function () {
        let fileName = $(this).val().split("\\").pop();

        if (fileName) {
            $("#selectedFileName").text("Selected file: " + fileName);
        }
    });
});