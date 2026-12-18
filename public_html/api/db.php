<?php

// // const DB_SERVER   = "localhost";
// // const DB_USER     = "root";
// // const DB_PASSWORD = ""; // Leave empty
// // const DB          = "taxivaxi_test_db";

// // function secure($str, $sqlHandle)
// // {
// //     $secured = strip_tags($str);
// //     $secured = htmlspecialchars($secured);
// //     $secured = mysqli_real_escape_string($sqlHandle, $secured);
// //     return $secured;
// // }

//     // Dev
//     const DB_SERVER = "157.119.43.234";
//     const DB_USER = "ctapi_dev_cotrav_user";
//     const DB_PASSWORD = "eWnE;,t=gHidf=;V";
//     const DB = "ctapi_dev_cotrav_db";


//     // const DB_SERVER = "195.250.21.6";
//     // const DB_USER = "taxivaxi_corp";
//     // const DB_PASSWORD = "+cw3^9!dpTzq";
//     // const DB = "taxivaxi_corporat";
    


//     function secure($str,$sqlHandle)
//     {
//         $secured = strip_tags($str);
//         $secured = htmlspecialchars($secured);
//         $secured = mysqli_real_escape_string($sqlHandle,$secured);
//         return $secured;
//     }


    // Dev
    const DB_SERVER = "157.119.43.234";
    const DB_USER = "ctapi_dev_cotrav_user";
    const DB_PASSWORD = "eWnE;,t=gHidf=;V";
    const DB = "ctapi_dev_cotrav_db";


    // const DB_SERVER = "195.250.21.6";
    // const DB_USER = "taxivaxi_corp";
    // const DB_PASSWORD = "+cw3^9!dpTzq";
    // const DB = "taxivaxi_corporat";
    


    function secure($str,$sqlHandle)
    {
        $secured = strip_tags($str);
        $secured = htmlspecialchars($secured);
        $secured = mysqli_real_escape_string($sqlHandle,$secured);
        return $secured;
    }

?>