<?php


const DB_SERVER = "localhost";
const DB_USER = "taxivaxi_test_hotel_user";
const DB_PASSWORD = "DGY1CLLeXB,ih[H#"; 
const DB = "taxivaxi_test_hotel_db";



function secure($str, $sqlHandle) {
    $secured = strip_tags($str);
    $secured = htmlspecialchars($secured);
    $secured = mysqli_real_escape_string($sqlHandle, $secured);
    return $secured;
}


$conn = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD, DB);


if (!$conn) {
   // echo " Database connection failed: " . mysqli_connect_error();
} else {
   // echo " Database connection successful.";
}

?>
