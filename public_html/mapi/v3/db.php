<?php
// Local (XAMPP)
const DB_SERVER   = "localhost";
const DB_USER     = "root";
const DB_PASSWORD = ""; // Leave empty
const DB          = "taxivaxi_test_db";

function secure($str, $sqlHandle)
{
    $secured = strip_tags($str);
    $secured = htmlspecialchars($secured);
    $secured = mysqli_real_escape_string($sqlHandle, $secured);
    return $secured;
}
?>