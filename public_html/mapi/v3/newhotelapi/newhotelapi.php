<?php
error_reporting(E_ERROR | E_PARSE);

require_once('../../../api/tcpdf/tcpdf.php');
include "../common.php";
include "../Googl.php";
include "../FCM.php";
require_once("db.php");
require_once("../Rest.inc.php");
require_once('../phpMailer/class.phpmailer.php');
require_once('../email_address_validator.php');
include "updated_ct_mail_templates.php";

define('BASE_IMG_PATH', "/home3/taxivaxi/public_html/corporate/public_html/images/");
define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");

class API extends REST
{
    public $data = "";
    private $db = NULL;

    public function __construct()
    {
        parent::__construct();
        $this->dbConnect();
    }

    public function __destruct()
    {
        $this->dbClose();
    }

    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }

    private function dbClose()
    {
        mysqli_close($this->db);
    }

    public function processApi()
    {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int)method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404);
    }

   
    public function calltbohotelapi()
{
    $hotelCode= $this->_request['Hotelcodes'];

    $tboApiUrl = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/Hoteldetails";

    $requestBody = json_encode([
        "Hotelcodes" => $hotelCode,
        "Language" => "EN"
    ]);

    $ch = curl_init($tboApiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_USERPWD, "TBOStaticAPITest:Tbo@11530818");

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "cURL Error: " . curl_error($ch);
        curl_close($ch);
        return;
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        echo "TBO API HTTP Error: $httpCode";
        return;
    }

    $tboData = json_decode($response, true);

    if (!isset($tboData['Status']['Code']) || $tboData['Status']['Code'] != 200) {
        echo "Failed to fetch TBO API: " . ($tboData['Status']['Message'] ?? 'Unknown error');
        return;
    }

    $hotel = $tboData['HotelDetails'][0] ?? null;
    if (!$hotel) {
        echo "Hotel details missing in response.";
        return;
    }

    $latlong = explode('|', $hotel['Map']);
    $latitude = $latlong[0] ?? '';
    $longitude = $latlong[1] ?? '';

    $postData = [
        'HotelCode' => $hotel['HotelCode'],
        'name' => $hotel['HotelName'],
        'address' => $hotel['Address'],
        'city' => $hotel['CityName'],
        'state' => 'Maharashtra',
        'pin_code' => $hotel['PinCode'],
        'google_location_link' => '',
        'presentation_link' => '',
        'video_link' => '',
        'highlights' => implode(', ', $hotel['HotelFacilities']),
        'description' => strip_tags($hotel['Description']),
        'attraction' => strip_tags(implode(', ', $hotel['Attractions'] ?? [])),
        'star_category' => $hotel['HotelRating'],
        'google_rating' => '',
        'trip_advisor_rating' => '',
        'distance_airport_km' => '',
        'distance_railway_km' => '',
        'distance_city_km' => '',
        'total_room_count' => '',
        'latitude' => $latitude,
        'longitude' => $longitude,
        'check_in_time' => $hotel['CheckInTime'],
        'check_out_time' => $hotel['CheckOutTime']
    ];

    
    $this->savehotelmasterdata($postData);
}


public function tbohotelsave()
{
    $rawJson = file_get_contents('php://input');
    file_put_contents('log_input.json', $rawJson); 

    $tboData = json_decode($rawJson, true);

    if ($tboData === null) {
        echo json_encode(['success' => "0", 'error' => "JSON Decode Error: " . json_last_error_msg()]);
        return;
    }

    if (!isset($tboData['HotelDetails']) || !is_array($tboData['HotelDetails'])) {
        echo json_encode(['success' => "0", 'error' => "HotelDetails missing or invalid format."]);
        return;
    }

    $results = [];

    foreach ($tboData['HotelDetails'] as $hotel) {
        $latlong = explode('|', $hotel['Map']);
        $latitude = $latlong[0] ?? '';
        $longitude = $latlong[1] ?? '';

        $postData = [
            'HotelCode' => $hotel['HotelCode'] ?? '',
            'name' => $hotel['HotelName'] ?? '',
            'address' => $hotel['Address'] ?? '',
            'city' => $hotel['CityName'] ?? '',
            'state' => 'Maharashtra',
            'pin_code' => $hotel['PinCode'] ?? '',
            'google_location_link' => '',
            'presentation_link' => '',
            'video_link' => '',
            'highlights' => $hotel['Highlights'] ?? '', 
            'description' => strip_tags($hotel['Description'] ?? ''),
            'attraction' => strip_tags(implode(', ', $hotel['Attractions'] ?? [])),
            'star_category' => $hotel['HotelRating'] ?? '',
            'google_rating' => '',
            'trip_advisor_rating' => '',
            'distance_airport_km' => '',
            'distance_railway_km' => '',
            'distance_city_km' => '',
            'total_room_count' => '',
            'latitude' => $latitude,
            'longitude' => $longitude,
            'check_in_time' => $hotel['CheckInTime'] ?? '',
            'check_out_time' => $hotel['CheckOutTime'] ?? '',
            'amenities' => $hotel['HotelFacilities'] ?? [] ,
            'images' => $hotel['Images'] ?? []
        ];

        $results[] = $this->savehotelmasterdata($postData);
    }

    echo json_encode([
        'success' => "1",
        'message' => count($results) . " Hotel(s) Saved Successfully",
        'details' => $results
    ]);
}

private function savehotelmasterdata($postData)
{
    $escape = function($key) use ($postData) {
        return mysqli_real_escape_string($this->db, $postData[$key] ?? '');
    };

    $HotelCode = $escape('HotelCode');
    $name = $escape('name');
    $address = $escape('address');
    $city = $escape('city');
    $state = $escape('state');
    $pin_code = $escape('pin_code');
    $google_location_link = $escape('google_location_link');
    $presentation_link = $escape('presentation_link');
    $video_link = $escape('video_link');
    $highlights = $escape('highlights');
    $description = $escape('description');
    $attraction = $escape('attraction');
    $star_category = $escape('star_category');
    $google_rating = $escape('google_rating');
    $trip_advisor_rating = $escape('trip_advisor_rating');
    $distance_airport_km = $escape('distance_airport_km');
    $distance_railway_km = $escape('distance_railway_km');
    $distance_city_km = $escape('distance_city_km');
    $total_room_count = $escape('total_room_count');
    $latitude = $escape('latitude');
    $longitude = $escape('longitude');
    $check_in_time = $escape('check_in_time');
    $check_out_time = $escape('check_out_time');

    try {
        
        $checkQuery = "SELECT id FROM hotels WHERE tbo_hotel_code = '$HotelCode' LIMIT 1";
        $checkResult = mysqli_query($this->db, $checkQuery);

        if (mysqli_num_rows($checkResult) > 0) {
            return [
                'success' => "0",
                'error' => "Hotel with code $HotelCode already exists",
                'hotel_code' => $HotelCode,
                'message' => "Skipped"
            ];
        }

      
        $query = "INSERT INTO hotels (
            tbo_hotel_code, name, address, city, state, pin_code,
            google_location_link, presentation_link, video_link, highlights,
            description, attraction, star_category, google_rating,
            trip_advisor_rating, distance_airport_km, distance_railway_km,
            distance_city_km, total_room_count, latitude, longitude,
            check_in_time, check_out_time, created_at
        ) VALUES (
            '$HotelCode', '$name', '$address', '$city', '$state', '$pin_code',
            '$google_location_link', '$presentation_link', '$video_link', '$highlights',
            '$description', '$attraction', '$star_category', '$google_rating',
            '$trip_advisor_rating', '$distance_airport_km', '$distance_railway_km',
            '$distance_city_km', '$total_room_count', '$latitude', '$longitude',
            '$check_in_time', '$check_out_time', NOW()
        )";

        mysqli_query($this->db, $query);

        if (mysqli_error($this->db)) {
            return ['success' => "0", 'error' => mysqli_error($this->db), 'hotel_code' => $HotelCode];
        }

        $hotel_id = mysqli_insert_id($this->db);

      
        if (!empty($postData['amenities']) && is_array($postData['amenities'])) {
            foreach ($postData['amenities'] as $amenity) {
                $name = mysqli_real_escape_string($this->db, $amenity);
                $paid_or_free = '0'; 
                $price = 0;
                $icon = ''; 

                $amenityQuery = "INSERT INTO hotel_amenities (hotel_id, name, paid_or_free, price, icon)
                                 VALUES ('$hotel_id', '$name', '$paid_or_free', '$price', '$icon')";

                mysqli_query($this->db, $amenityQuery);
            }
        }

        if (!empty($postData['images']) && is_array($postData['images'])) {
    $imageIndex = 0;
    foreach ($postData['images'] as $imageUrl) {
        $imageUrl = mysqli_real_escape_string($this->db, $imageUrl);
        $is_primary = ($imageIndex === 0) ? 1 : 0;
        $caption = '';
        $imgQuery = "INSERT INTO hotel_images (hotel_id, image_url, caption, is_primary)
                     VALUES ('$hotel_id', '$imageUrl', '$caption', '$is_primary')";
        mysqli_query($this->db, $imgQuery);
        $imageIndex++;
      }
    }

        return ['success' => "1", 'error' => "", 'hotel_code' => $HotelCode, 'message' => "Saved"];
    } catch (Exception $e) {
        return ['success' => "0", 'error' => $e->getMessage()];
    }
}




}

// Start API
$api = new API;
$api->processApi();
?>
