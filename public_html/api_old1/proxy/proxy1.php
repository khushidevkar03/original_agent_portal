<?php

ini_set('memory_limit', '-1');

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS"); 
header("Access-Control-Allow-Headers: Content-Type, Authorization"); 
header("Access-Control-Max-Age: 86400"); 

error_reporting(E_ERROR | E_PARSE);


class proxy extends REST {

    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); 
    }

    public function makeAirportRequest() {
        $airportRequest = file_get_contents("php://input");

        $username = 'Universal API/uAPI6514598558-21259b0c';
        $password = 'tN=54gT+%Y';
        $authHeader = base64_encode($username . ":" . $password);

        $url = 'https://apac.universal-api.travelport.com/B2BGateway/connect/uAPI/UtilService';

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Basic $authHeader",
            "Content-Type: text/xml"
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $airportRequest);

        $response = curl_exec($ch);

        if ($response === false) {
            echo json_encode(['error' => curl_error($ch)]);
        } else {
            echo $response; // Return the API response
        }

        curl_close($ch);
    }
}

// Initiate Library
$api = new proxy;
$api->processApi();

?>
