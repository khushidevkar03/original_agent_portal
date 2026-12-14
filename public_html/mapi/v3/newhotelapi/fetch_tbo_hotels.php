<?php
$tboApiUrl = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/Hoteldetails";
$tboApiResponse = file_get_contents($tboApiUrl);
$tboData = json_decode($tboApiResponse, true);

if ($tboData['Status']['Code'] == 200) {
    $hotel = $tboData['HotelDetails'][0];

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
        'attraction' => strip_tags(implode(', ', $hotel['Attractions'])),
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

   
    $ch = curl_init("https://127.0.0.1/corp.tv/mapi/v3/newhotelapi/newhotelapi.php?request=savehotelmasterdata");


    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local HTTPS
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "cURL Error: " . curl_error($ch);
    }

    curl_close($ch);

    echo "Saved to DB: ";
    print_r($response);
} else {
    echo "Failed to fetch TBO API.";
}
?>
