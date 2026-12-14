<?php
error_reporting( E_ALL );
ini_set('display_errors', '1');

include('../sxlsx/common.php');
include('../sxlsx/db.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

	$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);

	if (date('H:i') == '00:00') {
        mysqli_query($db, "UPDATE flight_bookings SET fare_checked = 0 WHERE departure_datetime_taxivaxi > NOW()");
    }
		$query = "SELECT b.id, b.from_city, b.to_city, b.seat_type, b.departure_date,b.no_of_seats,b.return_date
                  FROM flight_bookings b
                  INNER JOIN flight_invoice fi ON b.id = fi.booking_id
                  WHERE b.departure_datetime_taxivaxi > NOW()
                  AND b.status_spoc = 1 AND b.status_employee = 1 AND b.status_approver = 1 
                  AND b.status_auth_taxivaxi = 3 AND b.is_cancelled = 0 AND b.fare_checked = 0 
                  ORDER BY b.departure_datetime_taxivaxi DESC LIMIT 5";
					
			 $sql = mysqli_query($db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $multiCurl = [];
            $curlMap = []; 
            $apiUrl = 'http://68.183.85.86/api/flights/externalSearchCall';

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $booking_id = $rlt['id'];
                $no_of_seats = $rlt['no_of_seats'];
                
                $flights = [];
                $sql3 = mysqli_query($db, "SELECT flight_no AS flight_number, departure_datetime FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return='0'");
                while ($rlt2 = mysqli_fetch_array($sql3)) {
                    $flights[] = $rlt2;
                }

                $return_flights = [];
                $sql4 = mysqli_query($db, "SELECT flight_no AS flight_number, departure_datetime FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return='1'");
                while ($rlt4 = mysqli_fetch_array($sql4)) {
                    $return_flights[] = $rlt4;
                }

                preg_match("/\((.*?)\)/", $rlt['from_city'], $matches);
                $origin = $matches[1] ?? '';
                preg_match("/\((.*?)\)/", $rlt['to_city'], $matches);
                $destination = $matches[1] ?? '';

                $cabinClass = $rlt['seat_type'];
                if ($cabinClass == 'First Class') $cabinClass = 'First';
                if ($cabinClass == 'Corporate Economy') $cabinClass = 'Economy';
                if ($cabinClass == 'Premium Economy') $cabinClass = 'Premium Economy';

                $flightNumbers = [];
                foreach ($flights as $flight) {
                    $cleanFlightNumber = preg_replace('/[^0-9]/', '', $flight['flight_number']);
                    $flightNumbers[] = [
                        "FlightNumber" => $cleanFlightNumber,
                        "DepTime" => $flight['departure_datetime']
                    ];
                }

                $returnFlightNumbers = [];
                if(!empty($return_flights)){
                    foreach ($return_flights as $flight) {
                    $cleanFlightNumber = preg_replace('/[^0-9]/', '', $flight['flight_number']);
                    $returnFlightNumbers[] = [
                        "FlightNumber" => $cleanFlightNumber,
                        "DepTime" => $flight['departure_datetime']
                    ];
                }
                }

                // Prepare request payload
                $requestData = [
                    "origin" => $origin,
                    "destination" => $destination,
                    "departureDate" => $rlt['departure_date'],
                    "cabinClass" => $cabinClass,
                    "flighNumbers" => $flightNumbers
                ];

                $returnRequestData = [
                    "origin" => $destination,
                    "destination" => $origin,
                    "departureDate" => $rlt['return_date'],
                    "cabinClass" => $cabinClass,
                    "flighNumbers" => $returnFlightNumbers
                ];

                $totalFare = 0;
                $onwardFareSuccess = false;
                $returnFareSuccess = empty($returnFlightNumbers);
echo json_encode($requestData, JSON_PRETTY_PRINT);
                // Onward Fare
                $ch = curl_init($apiUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestData));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 120);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                $response = curl_exec($ch);
                $decoded = json_decode($response, true);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($httpCode == 200 && isset($decoded['Status']) && $decoded['Status'] && isset($decoded['BestFare']['TotalPrice'])) {
                    $totalFare += $decoded['BestFare']['TotalPrice'];
                    $onwardFareSuccess=true;
                } elseif (!empty($decoded['message'])) {
                    $reason = mysqli_real_escape_string($db, $decoded['message']);
                    mysqli_query($db, "UPDATE flight_bookings SET fare_not_update_reason = '$reason',fare_checked = 1,fare_update_datetime=NOW() WHERE id = '$booking_id'");
                    echo "Reason updated for booking $booking_id<br>";
                }

                // Return Fare (if exists)
                if (!empty($returnFlightNumbers)) {
                    $ch = curl_init($apiUrl);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($returnRequestData));
                    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
                    $returnResponse = curl_exec($ch);
                    $returnDecoded = json_decode($returnResponse, true);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($httpCode == 200 && isset($returnDecoded['Status']) && $returnDecoded['Status'] && isset($returnDecoded['BestFare']['TotalPrice'])) {
                        $totalFare += $returnDecoded['BestFare']['TotalPrice'];
                        $returnFareSuccess=true;
                    } elseif (!empty($returnDecoded['message'])) {
                        $reason = mysqli_real_escape_string($db, $returnDecoded['message']);
                        mysqli_query($db, "UPDATE flight_bookings SET fare_not_update_reason = '$reason',fare_checked = 1,fare_update_datetime=NOW() WHERE id = '$booking_id'");
                        echo "Return reason updated for booking $booking_id<br>";
                    }
                }

                if ($onwardFareSuccess && $returnFareSuccess) {
                    $finalFare = mysqli_real_escape_string($db, $totalFare * $no_of_seats);
                    mysqli_query($db, "UPDATE flight_bookings SET updated_fare = '$finalFare', fare_checked = 1,fare_update_datetime=NOW() WHERE id = '$booking_id'");
                    echo "Updated fare for booking $booking_id<br>";
                }
                }

            } else {
            echo "error";
            }



?>