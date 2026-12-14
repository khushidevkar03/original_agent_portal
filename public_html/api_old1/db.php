<?php

// Local Database Configuration
const DB_SERVER   = "localhost";
const DB_USER     = "ctapi_dev_cotrav_user";
const DB_PASSWORD = "eWnE;,t=gHidf=;V";
const DB          = "ctapi_dev_cotrav_db";

function secure($str, $sqlHandle)
{
    $secured = strip_tags($str);
    $secured = htmlspecialchars($secured);
    $secured = mysqli_real_escape_string($sqlHandle, $secured);

    return $secured;
}

?>