<?php

define("GOOGLE_API_KEY", "AIzaSyCbRQOb3dL3NgyhEOO5b-iJcCWVjC2_1HQ");
define("OLA_X_APP_TOKEN" , "9a4232d84f4544e0bb5383baa5926198");
//define("OLA_ACCESS_TOKEN" , "Bearer 44c3773f619e41ca8c71cb73b7c9cfc3");
define("OLA_ACCESS_TOKEN" , "Bearer 66247c0c05cc40a492f2399185d9ffc6");

define("TAXIVAXI_NUMBER", "7291995226, 9990045953");
define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");
require_once('phpMailer/PHPMailer.php');
require_once('phpMailer/SMTP.php');
require_once('phpMailer/Exception.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function get_base_url()
{
    $base_url = "http://";
    if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
        $base_url = "https://";
    }

    $base_url .= $_SERVER["SERVER_NAME"];
    return $base_url;
}

function replacePlaceholders($template, $placeholders) {
    foreach ($placeholders as $key => $value) {
        $template = str_replace("{#$key#}", $value, $template);
    }
    return $template;
}
function base64_to_image($base64_string, $output_file) 
{
    $ifp = fopen($output_file, "wb"); 
    //$data = explode(',', $base64_string);

    fwrite($ifp, base64_decode($base64_string)); 
    fclose($ifp); 

    return $output_file; 
}



function getLatLong($address)
{
	$address = str_replace(" ", "+", $address);
	$opts = array(
 					'http'=>array(
  					'header' => 'Connection: close'
 					)
				);
	$context = stream_context_create($opts);
	$json = file_get_contents("http://maps.google.com/maps/api/geocode/json?address=$address&sensor=false",false,$context);
    $json = json_decode($json);

    $lat = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lat'};
    $long = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lng'};
    $latlong = array('lat' => $lat, 'long' => $long);
    return $latlong;
}

function olaRadioEstimates($pickup_lat, $pickup_lng, $drop_lat, $drop_lng)
{
	$opts = array(
 					'http'=>array(
 						'method' => 'GET',
  						'header' => ['X-APP-TOKEN:'.OLA_X_APP_TOKEN,
  									'Authorization:'.OLA_ACCESS_TOKEN]
 					)
				);
	$context = stream_context_create($opts);
	$json = file_get_contents("https://devapi.olacabs.com/v1/products?pickup_lat=28.6136199&pickup_lng=77.2309209&drop_lat=28.6979758&drop_lng=77.1689511",false,$context);
    $json = json_decode($json);	

    return $json;
}

function olaMakeBooking($pickup_lat, $pickup_lng, $pickup_mode, $category)
{
	$opts = array(
 					'http'=>array(
 						'method' => 'GET',
  						'header' => ['X-APP-TOKEN:'.OLA_X_APP_TOKEN,
  									'Authorization:'.OLA_ACCESS_TOKEN]
 					)
				);
	$context = stream_context_create($opts);
	$json = file_get_contents("https://devapi.olacabs.com/v1/bookings/create?pickup_lat=$pickup_lat&pickup_lng=$pickup_lng&pickup_mode=$pickup_mode&category=$category",false,$context);
    $json = json_decode($json);

    //Error
    $status='';
    $message='';

    //Success
    $crn='';
    $driver_name = '';
    $driver_number='';
    $cab_type='';
    $cab_number='';
    $car_model='';
    $eta='';

    //When error occurs
    if($json->{'status'})
    {
    	$status = $json->{'status'};
    	$message = $json->{'message'};
    }
    else
    {
    	$crn 			= $json->{'crn'};
	    $driver_name 	= $json->{'driver_name'};
	    $driver_number 	= $json->{'driver_number'};
	    $cab_type 		= $json->{'cab_type'};
	    $cab_number 	= $json->{'cab_number'};
	    $car_model 		= $json->{'car_model'};
	    $eta 			= $json->{'eta'};
    }
   
   $result = array('status' => $status, 'message' => $message, 
   					'crn' => $crn, 'driver_name' => $driver_name, 'driver_number' => $driver_number,
   					'cab_type' => $cab_type, 'cab_number' => $cab_number, 'car_model' => $car_model,'eta' => $eta);
   return $result;

}

function olaCancelBooking($crn)
{
	$opts = array(
 					'http'=>array(
 						'method' => 'GET',
  						'header' => ['X-APP-TOKEN:'.OLA_X_APP_TOKEN,
  									'Authorization:'.OLA_ACCESS_TOKEN]
 					)
				);
	$context = stream_context_create($opts);
	$json = file_get_contents("https://devapi.olacabs.com/v1/bookings/cancel?crn=$crn",false,$context);
    $json = json_decode($json);

    $status='';
    $message='';

    //For Success
    if($json->{'status'} == 'SUCCESS')
    {
    	$status = '1';
    	$message = $json->{'text'};
    }
    else
    {	$status = '0';
    	if($json->{'status'} == 'FAILURE')
	    {
	    	$message = $json->{'text'};
	    }
	    else
	    {
	    	$message = $json->{'message'}." ".$json->{'code'};	
	    }
    }

	$result = array('status' => $status, 'message' => $message);
	return $result;
}


function distanceL($location1,$location2) 
{
	$opts = array(
 					'http'=>array(
  					'header' => 'Connection: close'
 					)
				);
	$context = stream_context_create($opts);
	$url = "https://maps.googleapis.com/maps/api/distancematrix/json?origins=$location1&destinations=$location2&mode=driving&language=en-EN&key=".GOOGLE_API_KEY;
	$data = @file_get_contents($url,false,$context);
	$result = json_decode($data, true);
	$distance = $result['rows'][0]['elements'][0]['distance']['value'];
	$distance = $distance/1000;
	return $distance;
}


function distance($city1, $city2)
{
	$opts = array(
 					'http'=>array(
  					'header' => 'Connection: close'
 					)
				);
	$context = stream_context_create($opts);
	$url = "http://maps.googleapis.com/maps/api/directions/json?origin=$city1&destination=$city2";
	$data = @file_get_contents($url,false,$context);
	$result = json_decode($data, true);
	//usort($routes,create_function('$a,$b','return intval($a->legs[0]->distance->value) - intval($b->legs[0]->distance->value);'))
	$distance = $result['routes'][0]['legs'][0]['distance']['value'];
	$dist = ceil($distance/1000);
	//$dist = explode(" ",$distance);
	return $dist;
}

function sendESMS($contact_no, $message)
{
    $post_data = array(
        'From' => 'TXIVXI',
        'To'   => $contact_no,
        'Body' => $message,
    );

    $exotel_sid = "novuslogic1";
    $exotel_token = "94bfed570a17cd98d466175e1c893ad3cf5aef03";

    $url = "https://".$exotel_sid.":".$exotel_token."@twilix.exotel.in/v1/Accounts/".$exotel_sid."/Sms/send";

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_VERBOSE, true);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));

    $http_result = curl_exec($ch);

    $error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    return array(
        'response' => $http_result,
        'error' => $error,
        'http_code' => $http_code
    );
}


function sendSMS($contact_no, $message)
{
	$post_data = array(
    // 'From' doesn't matter; For transactional, this will be replaced with your SenderId;
    // For promotional, this will be ignored by the SMS gateway
    'From'   => 'TXIVXI',
    'To'    => $contact_no,
    'Body'  => $message, 
);
 
	$exotel_sid = "novuslogic1"; // Your Exotel SID - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
	$exotel_token = "94bfed570a17cd98d466175e1c893ad3cf5aef03"; // Your exotel token - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
	 
	$url = "https://".$exotel_sid.":".$exotel_token."@twilix.exotel.in/v1/Accounts/".$exotel_sid."/Sms/send";
	 
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_VERBOSE, 1);
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_FAILONERROR, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data, ''));
	
	//Commented By Vinod
	$http_result = curl_exec($ch);
	$error = curl_error($ch);
	$http_code = curl_getinfo($ch ,CURLINFO_HTTP_CODE);
	 
	curl_close($ch);
	return $http_result;
	//print "Response = ".print_r($http_result);
}

function sendCotravSMS($contact_no,$message,$sender_id){
	$post_data = array(
		'From'   => $sender_id,
		'To'    => $contact_no,
		'Body'  => $message, 
	);
	 
		$exotel_sid = "novuslogic1"; // Your Exotel SID - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
		$exotel_token = "94bfed570a17cd98d466175e1c893ad3cf5aef03"; // Your exotel token - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
		 
		$url = "https://".$exotel_sid.":".$exotel_token."@twilix.exotel.in/v1/Accounts/".$exotel_sid."/Sms/send";
		 
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_VERBOSE, 1);
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($ch, CURLOPT_FAILONERROR, 0);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data,''));
		
		//Commented by Vinod	 
		curl_exec($ch);
		/*$http_result = curl_exec($ch);
		$error = curl_error($ch);
		$http_code = curl_getinfo($ch ,CURLINFO_HTTP_CODE);*/
		 
		curl_close($ch);
		//return $http_result;
		//print "Response = ".print_r($http_result);
}

function randomPassword() 
{
    $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
    $pass = array(); //remember to declare $pass as an array
    $alphaLength = strlen($alphabet) - 1; //put the length -1 in cache
    for ($i = 0; $i < 8; $i++) 
    {
        $n = rand(0, $alphaLength);
        $pass[] = $alphabet[$n];
    }
    return implode($pass); //turn the array into a string
}

    function sendEmail($email_id,$subject,$body,$from = "bookings@cotrav.co",$cc=NULL,$bcc=NULL,$file_path=NULL)
    {
        try {
		if(empty($from))
		$from='bookings@cotrav.co';
		$password= getEmailPassword($from);

		$mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $from;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom($from, 'Taxivaxi Corporate');
        $mail->addReplyTo('corporate@taxivaxi.com', 'Taxivaxi Corporate');

        $recipients = explode(',', $email_id);
        $validRecipients = [];
        
        foreach ($recipients as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
                $validRecipients[] = $email;
            }
        }
        
        if (empty($validRecipients)) {
            return;
        }
        
        foreach ($validRecipients as $email) {
            $mail->addAddress($email);
        }

        $cc = $cc ?? [];
		if (!empty($cc)) {
		    
			if (is_string($cc)) {
				$cc = explode(',', $cc);  
				$cc = array_filter($cc);
			}else {
				$cc = $cc;  
			}
		} else {
			$cc = [];
		}

        if (!empty($cc)) {
            foreach ($cc as $c) {
                $mail->addCC($c);
            }
        }

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ]
            ];
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
		$mail->addBCC('vinod@taxivaxi.com');
		$mail->addBCC('sonalimagar0110@gmail.com');
		if(!empty($file_path)){
		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
        if (@file_put_contents($tempPath, file_get_contents($file_path))) {
            $mail->addAttachment($tempPath);
        }
		}
        $mail->send();
        } catch (Exception $e) {
           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }

}



function sendSMS1($contact_no, $message)
{
	$post_data = array(
    // 'From' doesn't matter; For transactional, this will be replaced with your SenderId;
    // For promotional, this will be ignored by the SMS gateway
    'From'   => 'COTRAV',
    'To'    => $contact_no,
    'Body'  => $message, 
);
 
	$exotel_sid = "novuslogic1"; // Your Exotel SID - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
	$exotel_token = "94bfed570a17cd98d466175e1c893ad3cf5aef03"; // Your exotel token - Get it from here: http://my.exotel.in/Exotel/settings/site#api-settings
	 
	$url = "https://".$exotel_sid.":".$exotel_token."@twilix.exotel.in/v1/Accounts/".$exotel_sid."/Sms/send";
	 
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_VERBOSE, 1);
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_FAILONERROR, 0);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data, ''));
	
	//Commented By Vinod
	$http_result = curl_exec($ch);
	$error = curl_error($ch);
	$http_code = curl_getinfo($ch ,CURLINFO_HTTP_CODE);
	 
	curl_close($ch);
	return $http_result;
	//print "Response = ".print_r($http_result);
}

	function sendCotravEmail($email_id,$subject,$body,$from = "bookings@cotrav.co",$cc=NULL,$bcc=NULL,$file_path=NULL)
	{
	    try {
			if(empty($from))
			$from='bookings@cotrav.co';
			
			$recipients = explode(',', $email_id);
            $validRecipients = [];
            
            foreach ($recipients as $email) {
                $email = trim($email);
                if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
                    $validRecipients[] = $email;
                }
            }
            
            if (empty($validRecipients)) {
                return;
            }

            $cc = $cc ?? [];
            if (!empty($cc)) {
			    
				if (is_string($cc)) {
					$cc = explode(',', $cc);
					$cc = array_filter($cc);
				}else {
					$cc = $cc;  
				}
			} else {
				$cc = [];
			}
			
            if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		    $password= getEmailPassword($from);
			$mail = new PHPMailer(true);
			$mail->isSMTP();
			$mail->Host = 'smtp.gmail.com';
			$mail->SMTPAuth = true;
			$mail->Username = $from;
			$mail->Password = $password;
			$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
			$mail->Port = 587;

			$mail->setFrom($from, 'Cotrav');
			$mail->addReplyTo('bookings@cotrav.co', 'Cotrav');
			
            foreach ($validRecipients as $email) {
                $mail->addAddress($email);
            }

			if (!empty($cc)) {
			    foreach ($cc as $c) {
			        $mail->addCC($c);
			    }
			}

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ]
            ];
			$mail->isHTML(true);
			$mail->Subject = $subject;
			$mail->Body = $body;
			$mail->addBCC('vinod@taxivaxi.com');
			$mail->addBCC('sonalimagar0110@gmail.com');
			if(!empty($file_path)){
    		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
            if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                $mail->addAttachment($tempPath);
            }
    		}
			$mail->send();
            }else{
                $mail = new PHPMailer;
            	$mail->From = 'bookings@cotrav.co';
            	$mail->FromName = 'Cotrav';
            	$mail->IsHTML(true);
            	$mail->Subject = $subject;
            	foreach ($validRecipients as $email) {
            		$mail->AddAddress(trim($email), ''); 
            	}
            	$mail->Body = $body;
            	if (!empty($cc)) {
            	    foreach($cc as $x) {
                    $mail->addCC($x);
                }
                }
            	$mail->addBCC('vinod@taxivaxi.com');
            	$mail->addBCC('sonalimagar0110@gmail.com');
            	if(!empty($file_path)){
        		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
                if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                    $mail->addAttachment($tempPath);
                }
        		}
            	$mail->Send();
            }} catch (Exception $e) {
           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }

 
	}

function getCity($lat, $long)
{
	
	$opts = array(
			'http'=>array(
				'header' => 'Connection: close'
			)
			);
	$context = stream_context_create($opts);
	$geocode=file_get_contents('http://maps.googleapis.com/maps/api/geocode/json?latlng='.$lat.','.$long.'&sensor=false',false,$context);

    $output= json_decode($geocode);

    for($j=0;$j<count($output->results[0]->address_components);$j++)
    {
    	if($output->results[0]->address_components[$j]->types[0] == 'locality')
    		return $output->results[0]->address_components[$j]->long_name;
    }
}

function getCityF($pickup_location)  //In case Google API doesn't work
{
	$p = explode(',',$pickup_location);
	$arr_len = count($p);
	if(trim($p[$arr_len-1]) == 'India')
		$city = $p[$arr_len-3];
	else
		$city = $p[$arr_len-2];
	$city = trim($city);
	return $city;
}

function vincentyDistance(
  $latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371000)
{
  // convert from degrees to radians
  $latFrom = deg2rad($latitudeFrom);
  $lonFrom = deg2rad($longitudeFrom);
  $latTo = deg2rad($latitudeTo);
  $lonTo = deg2rad($longitudeTo);

  $lonDelta = $lonTo - $lonFrom;
  $a = pow(cos($latTo) * sin($lonDelta), 2) +
    pow(cos($latFrom) * sin($latTo) - sin($latFrom) * cos($latTo) * cos($lonDelta), 2);
  $b = sin($latFrom) * sin($latTo) + cos($latFrom) * cos($latTo) * cos($lonDelta);

  $angle = atan2(sqrt($a), $b);
  return $angle * $earthRadius;
}

function getHours($date1, $date2)
{
	$t1 = strtotime($date1);
	$t2 = strtotime($date2);
	$diff = $t2-$t1;
	$hours = ceil($diff/3600);
	return $hours;
}

function getWeekDay($date,$modifier)
{
	$timestamp = strtotime($date);
	$day = date($modifier, $timestamp);
	return $day;
}

//Return all the days between two dates
function getWeekDays($date1,$date2)
{
	$start = new DateTime($date1);
	$end = new DateTime($date2);
	$oneday = new DateInterval("P1D");

	$days = array();
	/* Iterate from $start up to $end+1 day, one day in each iteration.
	   We add one day to the $end date, because the DatePeriod only iterates up to,
	   not including, the end date. */
	foreach(new DatePeriod($start, $oneday, $end->add($oneday)) as $day) {
	    $day_num = $day->format("N"); /* 'N' number days 1 (mon) to 7 (sun) */
	    $days[] = getWeekDay($day->format("Y-m-d"),'w');
	}    
	return $days;
}

function getHourinDay($date,$is_left=1)
{
	$ts = strtotime($date);
	$day_hours = date('H', $ts);
	$min = date('i', $ts);
	if($is_left)
		$hours = 24 - $day_hours;
	else
	{
		if($min > 0)
			$hours = $day_hours + 1;
		else
			$hours = $day_hours;
	}
		
	return $hours;
}

function sendMultiplePostURL($templateName, $dynamicData, $headerLink, $to_numbers, $document_name = '')
{
	// Array of URLs to send POST requests to
	$url = 'https://wapi.taxivaxi.com/send-whatsapp-notification';

	// Initialize multi cURL handle
	$multiCurl = curl_multi_init();
	$curlHandles = [];

	// Loop through each URL and set up individual cURL handles
	foreach ($to_numbers as $to_number) {
		// Initialize a single cURL handle
		$ch = curl_init();

		// Data to be sent in POST requests
		$postData = [
			"templateName" => $templateName,
			"dynamicBodyData" => $dynamicData,
			"headerLink" => $headerLink,
			"to" => $to_number,
			"document_name" => $document_name
		];

		// Set cURL options
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData, ''));

		// Add the single cURL handle to the multi cURL handle
		curl_multi_add_handle($multiCurl, $ch);

		// Keep track of the individual handles
		$curlHandles[] = $ch;
	}

	// Execute all requests simultaneously
	$running = null;
	do {
		curl_multi_exec($multiCurl, $running);
		curl_multi_select($multiCurl);
	} while ($running > 0);

	// Retrieve and close individual handles
	foreach ($curlHandles as $ch) {
		$response = curl_multi_getcontent($ch);
		$info = curl_getinfo($ch);

		// Print response or handle it as needed
		//echo "Response from " . $info['url'] . ": " . $response . "\n";

		// Remove handle from multi handle and close it
		curl_multi_remove_handle($multiCurl, $ch);
		curl_close($ch);
	}

	// Close the multi cURL handle
	curl_multi_close($multiCurl);
}

function createWelcomeMailToCompany($company_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" style="clip: rect(0px,930px,30px,0px);"/><br>
				Let\'s Go Somewhere...
			</div>
			<hr>
			Dear '.$company_details['name'].',<br><br>Welcome to TaxiVaxi.<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>At TaxiVaxi, we provide the complete booking solution to your company online. We will change the way corporate book the rides for their employees.<br><br>Your Login Credentials are mentioned below:<br><br><u><b><div style="background-color:#FFD929; height:30px;">Booking Panel Link:</div></b></u><br>http://corporate.taxivaxi.in/login<br><br><u><b>Company Login Details</b></u><br>User Name: '.$company_details['username'].'<br>Password: '.$company_details['password'].'<br>Contact No: '.$company_details['contact_no'].'<br><br>Now you can book radio taxi, tour taxi, self drive cars using TaxiVaxi Panel. At TaxiVaxi Corporate, our dedicated division, we focus on providing technologically efficient solution for bookings backed by really good quality service for all the travel related requirements of the corporate clients in India.<br><br><u><b>Salient Features</u></b><br><ul><li> An internet based dashboard shall be given for the following:<ul><li>Each and every car can be tracked on the dashboard</li><li>The details of every car and every driver will be there</li><li>Every passenger can be assigned a vehicle from the dashboard</li><li>The communication through Email, SMS can be sent for the respective allocation of Vehicles from the Dashboard</li><li>The support for Dashboard, Emails, SMS, Vehicle Tracking shall be given by us.</li></ul></li><li>Well dressed and educated chauffeurs with Cell phone along with the vehicles.</li></ul><br><br>For any query on your bookings or complaints you can reach us at +91 9990045853 or mail on corporate@taxivaxi.com. For emails we shall get back to you within 12 hours.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}


function bookingDetailsToUser($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" /><br>
				<span>Let\'s Go Somewhere...</span>
			</div>
			<hr>
			Dear Employee'.',<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from your spoc for your corporate travel. The details of your booking are mentioned below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';

			$mail_body = $mail_body.'Please note that once your booking request is approved, TaxiVaxi will further accept the booking based on availability of cars.<br><br>Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared with you shortly.<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function bookingDetailsToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" /><br>
				<span>Let\'s Go Somewhere...</span>
			</div>
			<hr>
			Dear '.$company_details['name'].',<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you. The details of your booking are mentioned below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';

			$mail_body = $mail_body.'Please note that once your booking request is approved, TaxiVaxi will further accept the booking based on availability of cars.<br><br>Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared with you shortly.<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function bookingDetailsToAuthone($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['approver_1'].',<br><br>A booking has come from your team. We request you to please check the same and approve.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function busBookingCreated($booking_details, $user_details, $employee_details, $to = 'spoc')
{
	switch($to)
	{
		case 'spoc':
		{
			$start_text = "TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you. The details of your booking are mentioned below:";
			$end_text = 'Please note that once your booking request is approved, TaxiVaxi will further accept the booking based on availability of cars.<br><br>Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared with you shortly.<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate.oe@taxivaxi.com';
			$name = $booking_details['user_name'];
			$approver_text = '<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';
			break;
		}
		case 'approver1':
		{
			$start_text = "A booking has come from your team. We request you to please check the same and approve.";
			$end_text = 'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com';
			$name = $booking_details['approver1_name'];
			$approver_text = '<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			break;
		}
		case 'approver2':
		{
			$start_text = "A booking has come from your team. We request you to please check the same and approve.";
			$end_text = 'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com';
			$name = $booking_details['approver2_name'];
			$approver_text = '<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			break;
		}
	}
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$name.',<br><br>'.$start_text.'<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['booking_id'].'<br>Pickup City          : '.$booking_details['pickup_city'].'<br>Drop City          : '.$booking_details['drop_city'].'<br>Journey Date          : '.$booking_details['date_of_journey'].'<br>Bus Type          : '.$booking_details['bus_type_priority_1'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.$approver_text;
			$mail_body = $mail_body.$end_text.'
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function bookingDetailsToAuthtwo($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['approver_2'].',<br><br>A booking has come from your team. We request you to please check the same and approve.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

/*function bookingDetailsToTaxiVaxiAdmin($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.'TaxiVaxi Team'.',<br><br>A booking has come from TCS. Please assign the driver and car for the same.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['reference_no'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
			$mail_body = $mail_body.'Please allocate the driver and car at the earliest. <br><br>Best Regards,<br>TaxiVaxi Corporate Admin
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}*/

/*function rejectionBySpocToEmployee($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear Employee,<br><br>We regret to inform that your booking request has been rejected by '.$company_details['name'].'(Spoc). Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.$company_details['disapprover_1'].'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason:</b></u>'.$company_details['cancel_reason'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}*/

/*function rejectionBySpocToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['name'].',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.$company_details['disapprover_1'].'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason:</b></u>'.$company_details['cancel_reason'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}*/


/*function rejectionByAuthOneToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['name'].',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.$company_details['disapprover_1'].'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason:</b></u>'.$company_details['cancel_reason'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function rejectionByAuthTwoToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['name'].',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.$company_details['disapprover_2'].'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason:</b></u>'.$company_details['cancel_reason'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function rejectionByTaxivaxiToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['name'].',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.'TaxiVaxi'.'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason of Cancelation:</b></u>'.$company_details['cancel_reason'].'<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function rejectionByTaxivaxiToEmployee($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.'Employee'.',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.'TaxiVaxi'.'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason of Cancelation:</b></u>'.$company_details['cancel_reason'].'<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}


function assignMailToSpoc($company_details, $n, $user_details,$employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" /><br>
				<span>Let\'s Go Somewhere...</span>
			</div>
			<hr>
			Dear '.$company_details['name'].',<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you for your corporate travel. The details of your booking are mentioned below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID: TVTCS'.$company_details['id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br><br>'.
			'<u><b>Driver Details:</b></u><br>Driver Name          : '.$company_details['driver_name'].'<br>Driver Contact          : '.$company_details['driver_contact'].'<br><br>'.
			'<u><b>Journey Type:</b></u><br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br><br>'.
			'<u><b>Taxi Details:</b></u><br>Taxi Model     : '.$company_details['taxi_model_name'].'<br>Taxi Registration No          : '.$company_details['taxi_reg_no'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;

			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function assignMailToEmployee($company_details, $n, $user_details,$employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" /><br>
				<span>Let\'s Go Somewhere...</span>
			</div>
			<hr>
			Dear Employee'.',<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you for your corporate travel. The details of your booking are mentioned below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID: TVTCS'.$company_details['id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br><br>'.
			'<u><b>Driver Details:</b></u><br>Driver Name          : '.$company_details['driver_name'].'<br>Driver Contact          : '.$company_details['driver_contact'].'<br><br>'.
			'<u><b>Journey Type:</b></u><br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br><br>'.
			'<u><b>Taxi Details:</b></u><br>Taxi Model     : '.$company_details['taxi_model_name'].'<br>Taxi Registration No          : '.$company_details['taxi_reg_no'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;

			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}
*/
function sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, 
						$auth_password, $admin_contact, $admin_email)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$auth_name.',<br><br>A new group '.$group_name.' has been successfully created on TCS Booking Portal, and you have been created as Group Authenticator. You will be responsible for approving bookings created by SPOCs.<br><br>
			<u><b>Login Details:</b></u><br>URL:http://business.taxivaxi.in/authtwo/login<br>Email: '.$auth_email.'<br>Password: '.$auth_password.'<br><br>';
			$mail_body = $mail_body.'For any query you can reach TCS Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>TaxiVaxi Corporate Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}


 function sendEmailforaccountdetail($email_id, $subject, $body, $from = "bookings@cotrav.co", $cc = NULL, $bcc = NULL, $file_path = NULL)
{
    try {
        if (empty($from)) {
            $from = 'bookings@cotrav.co';
        }
        $password = getEmailPassword($from);

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $from;
        $mail->Password   = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // TLS
        $mail->Port       = 587;

        $mail->setFrom($from, 'Taxivaxi Corporate');
        $mail->addReplyTo('corporate@taxivaxi.com', 'Taxivaxi Corporate');

        // Handle multiple recipients
        $recipients = explode(',', $email_id);
        $validRecipients = [];
        foreach ($recipients as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
                $validRecipients[] = $email;
            }
        }
        if (empty($validRecipients)) {
            return "No valid recipient emails";
        }
        foreach ($validRecipients as $email) {
            $mail->addAddress($email);
        }

        // Handle CC
        $cc = $cc ?? [];
        if (!empty($cc)) {
            if (is_string($cc)) {
                $cc = explode(',', $cc);
                $cc = array_filter($cc);
            }
        } else {
            $cc = [];
        }
        if (!empty($cc)) {
            foreach ($cc as $c) {
                $mail->addCC($c);
            }
        }

        
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]
        ];

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = strip_tags($body);

        // Default BCCs
        $mail->addBCC('ashok.kadam@taxivaxi.com');
        $mail->addBCC('sonalimagar0110@gmail.com');

       
        if (!empty($file_path)) {
            $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
            if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                $mail->addAttachment($tempPath);
            }
        }

      
        if ($mail->send()) {
            return true;
        } else {
            return "Unknown error while sending mail";
        }

    } catch (Exception $e) {
        $errMsg = "Email failed: sendEmail To=[" . implode(',', $validRecipients ?? []) . "], CC=[" . implode(',', $cc ?? []) . "], Subject=\"$subject\", Error=" . $e->getMessage();
        error_log($errMsg);
        return $errMsg;
    }
}


function bookingAcceptToSpoc($company_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$company_details['name'].',<br><br>The booking with following details as been accepted by Approver1/2.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, $status = 'accepted', $by = 'Approver1/2')
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$booking_details['user_name'].',<br><br>The booking with following details has been '.$status.' by '.$by. '.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['booking_id'].'<br>Pickup City          : '.$booking_details['pickup_city'].'<br>Drop City          : '.$booking_details['drop_city'].'<br>Journey Date          : '.$booking_details['date_of_journey'].'<br>Bus Type          : '.$booking_details['bus_type_priority_1'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function forgotPasswordMail($details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$details['name'].',<br><br>We have reset you password<br><br>Below mentioned is your new password<br><br>We recommend you chaange your password once you login with this password<br><br>'.
			'<u><b>New Password:</b></u><br>';
			$mail_body = $mail_body.$details['password'];
			$mail_body = $mail_body.'<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

/*function bookingDetailsToOperator($booking_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear Sir,<br><br>Please book the vehicles  as per the below schedule-.<br><br>
			<u><b>Trip Details:</b></u><br>Booking ID:'.$booking_details['booking_id'].'<br>City: '.$booking_details['city'].'<br>Pickup Location: '.$booking_details['pickup_location'].'<br>Pickup DateTime: '.$booking_details['pickup_datetime'].'<br>Drop Location: '.$booking_details['drop_location'].'<br><br>
			<u><b>Vehicle Details:</b></u><br>Tour Type: '.$booking_details['tour_type'].'<br>Vehicle Type: '.$booking_details['taxi_type_name'].'<br>Package Name: '.$booking_details['package'].'<br><br>';
			$mail_body = $mail_body.'<u><b>Passenger Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body .= '<div style="background-color: yellow; line-height: 20px"><strong>Special Instruction: </strong>'.$booking_details['instruction_to_operator'].'</div><br><br>';
			$mail_body = $mail_body.'Please confirm the booking and Share the car and the driver details at the earliest.<br><br>
			Very Important Note:<br>Please put the Booking Id as mentioned above in the duty slip<br>Car should be neat and clean and driver should be well uniformed and polite.<br>
			 Please use the duty slip for all our duties<br>Please ask the client to sign every duty slip no matter what.<br>
			 The cars should be commercial licence only and should be the one as mentioned above.<br>Any change in the delivery of the above requirement should not be considered<br>
			 No Payments will be done by customer, we will pay for the same.<br><br>Please call on the following if you have any Issues:<br>Vinod Singh: 9560073077<br>Ankit: 813037487111/9990045953<br><br>Thanks & Regards<br>TaxiVaxi
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}*/

function is_cancellation_allowed($service_date, $status_auth_taxivaxi)
{
	if($status_auth_taxivaxi == '0' && strtotime($service_date) > time())
	{
		return 1;
	}
	else
	{
		return 0;
	}
}

function sendMultipleRequestCurl($nodes) {
    $curl_arr = [];
    $master = curl_multi_init();
    
    // Initialize and set up cURL handles for each node
    foreach ($nodes as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Set a timeout
        curl_multi_add_handle($master, $ch);
        $curl_arr[] = $ch; // Store the handle for later
    }

    // Execute requests
    $running = null;
    do {
        $status = curl_multi_exec($master, $running);
        if ($status > 0) {
            // Log any errors
            error_log("cURL Error: " . curl_multi_strerror($status));
        }
        // Use curl_multi_select() for better performance
        curl_multi_select($master);
    } while ($running > 0);

    // Collect responses
    $responses = [];
    foreach ($curl_arr as $ch) {
        $responses[] = curl_multi_getcontent($ch);
        curl_multi_remove_handle($master, $ch);
        curl_close($ch);  // Close individual handle
    }

    // Close the multi-handle
    curl_multi_close($master);

    return $responses; // Optionally return the responses
}

function newsmstemplatefunction($sms_nodes,$sms_sender_id){
	$endrequest = array();
	
	foreach($sms_nodes as $sms_node){
		$template_name_escaped = $sms_node['template_name'];
		$placeholders = $sms_node['placeholders'];
		$contact_no = $sms_node['contact_no'];
		
		$url = get_base_url() . "/api/utilities/getSMSTemplate";
		$data = [
			'sms_sender_id_escaped' => $sms_sender_id,
			'template_name_escaped' => $template_name_escaped
		];

		$ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); 
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); 

        
        $response = curl_exec($ch);
        
        if ($response === false) {
            error_log("cURL error: " . curl_error($ch));
            return false;
        }

        curl_close($ch);

		$r = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("JSON Decode Error: " . json_last_error_msg());
            return false;
        }

		$sms_content = $r['content'] ?? '';
        $message = replacePlaceholders($sms_content, $placeholders);
        $message = str_replace("\r", "", $message);
		
		$data['contact_no'] = $contact_no;
		// $data['contact_no'] = '9730997356';
		$data['msg'] = $message;
		$data['sms_sender_id'] = $sms_sender_id;
		$endrequest[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data,''));
		
	}
	sendMultipleRequestCurl($endrequest);
}


function sendCheerioWhatsTXIVXIappMessage($contact_no,$name,$Component,$file_path = "https://cdn.britannica.com/17/155017-050-9AC96FC8/Example-QR-code.jpg" ){
    $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';

    $data = [
        "to" => $contact_no,
        "data" => [
            "name" => $name,
            "language" => [
                "code" => "en"
            ],
            "components" => [
                [
                    "type" => 'header',
                    "parameters" => [
                        [
                            "type" => "document",
                            "document" => [
                                "link" => $file_path
                            ]
                        ]
                    ]
                ],
                [
                    "type" => 'body',
                    "parameters" => array_map(function($text) {
                        return [
                            "type" => "text",
                            "text" => $text
                        ];
                    }, $Component)
                ]
            ]
        ]
    ];

    $ch = curl_init($apiUrl);

    $headers = [
        'x-api-key:7fad56c33d829529a7c47b5c0407b948188eef84552c3a68b31773646169f6a4',
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        echo 'Error: ' . curl_error($ch);
    }

    curl_close($ch);

    $responseArray = json_decode($response, true);

    return $responseArray;
}

function sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact_no,$name,$Component){
    $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';

    $data = [
        "to" => $contact_no,
        "data" => [
            "name" => $name,
            "language" => [
                "code" => "en"
            ],
            "components" => [
                [
                    "type" => 'body',
                    "parameters" => array_map(function($text) {
                        return [
                            "type" => "text",
                            "text" => $text
                        ];
                    }, $Component)
                ]
            ]
        ]
    ];

    $ch = curl_init($apiUrl);

    $headers = [
        'x-api-key:7fad56c33d829529a7c47b5c0407b948188eef84552c3a68b31773646169f6a4',
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        echo 'Error: ' . curl_error($ch);
    }

    curl_close($ch);

    $responseArray = json_decode($response, true);

    return $responseArray;
}

function sendCheerioWhatsTXIVXIappMessageWithFooter($contact_no,$name,$Component,$file_path = "https://cdn.britannica.com/17/155017-050-9AC96FC8/Example-QR-code.jpg" ){
    $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';

    $data = [
        "to" => $contact_no,
        "data" => [
            "name" => $name,
            "language" => [
                "code" => "en"
            ],
            "components" => [
                [
                    "type" => 'header',
                    "parameters" => [
                        [
                            "type" => "document",
                            "document" => [
                                "link" => $file_path
                            ]
                        ]
                    ]
                ],
                [
                    "type" => 'body',
                    "parameters" => array_map(function($text) {
                        return [
                            "type" => "text",
                            "text" => $text
                        ];
                    }, $Component)
                ],
                [
                    "type" => 'button',
                    "sub_type" => "url",
					"index"=> 0,
					"parameters"=> [
						[
							"type"=> "text",
							"text"=> "http://cotrav.co"
						]
					]
                ]
            ]
        ]
    ];

    $ch = curl_init($apiUrl);

    $headers = [
        'x-api-key:7fad56c33d829529a7c47b5c0407b948188eef84552c3a68b31773646169f6a4',
        'Content-Type: application/json',
        'Accept: application/json',
    ];

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    
    if (curl_errno($ch)) {
        echo 'Error: ' . curl_error($ch);
    }

    curl_close($ch);

    $responseArray = json_decode($response, true);

    return $responseArray;
}

function sendMultipleWhatsappMessage($templateName, $dynamicData, $headerLink, $to_numbers, $document_name = '')
{
	$msg_nodes = array();
	foreach($to_numbers as $to)
	{
		$data = ['templateName' => $templateName, 'dynamicBodyData' => $dynamicData, 'headerLink' => $headerLink, 'to' => $to, 'document_name' => $document_name];
		$msg_nodes[] = sprintf("%s?%s", 'https://wapi.taxivaxi.com/send-whatsapp-notification', http_build_query($data,''));
	}
	sendMultipleRequestCurl($msg_nodes);
}


	function sendCotravCustomizeEmail($email_id,$subject,$body,$from_name,$from,$cc=NULL,$bcc=NULL,$file_path=NULL)
	{
		if(empty($from))
		$from='bookings@cotrav.co';
		
		$recipients = explode(',', $email_id);
		
        $validRecipients = [];
        
        foreach ($recipients as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
                $validRecipients[] = $email;
            }
        }
        
        if (empty($validRecipients)) {
            return;
        }
        $cc = $cc ?? [];
		if (!empty($cc)) {
			if (is_string($cc)) {
				$cc = explode(',', $cc); 
				 $cc = array_filter($cc);
			}else {
				$cc = $cc;  
			}
		} else {
			$cc = [];
		}	
    try {
		if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
		$password= getEmailPassword($from);

		$mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $from;
        $mail->Password = $password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom($from, $from_name);
        $mail->addReplyTo($from, $from_name);

        foreach ($validRecipients as $email) {
            
            $mail->addAddress($email);
        }
        
        if (!empty($cc)) {
            foreach ($cc as $c) {
                $mail->addCC($c);
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
		$mail->addBCC('vinod@taxivaxi.com');
		$mail->addBCC('sonalimagar0110@gmail.com');
		if(!empty($file_path)){
		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
        if (@file_put_contents($tempPath, file_get_contents($file_path))) {
            $mail->addAttachment($tempPath);
        }
		}
        $mail->send();

    }else{

    	$mail = new PHPMailer;
    	$mail->From = $from;
    	$mail->FromName = $from_name;
    	$mail->IsHTML(true);
    	$mail->Subject = $subject;
    	foreach ($validRecipients as $email) {
    		$mail->AddAddress(trim($email), ''); 
    	}
    	$mail->Body = $body;
    	if (!empty($cc)) {
    	    foreach($cc as $x) {
            $mail->addCC($x);
        }
        }
    	$mail->addBCC('vinod@taxivaxi.com');
    	$mail->addBCC('sonalimagar0110@gmail.com');
    	if(!empty($file_path)){
		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
        if (@file_put_contents($tempPath, file_get_contents($file_path))) {
            $mail->addAttachment($tempPath);
        }
		}
    	$mail->Send();
    }
    } catch (Exception $e) {
           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }
	}

function getEmailPassword($username){

	if($username == 'cab@cotrav.co'){
		$password='qqhk ndqx yjao fmcm';
	}elseif($username == 'bus-train@cotrav.co'){
		$password='viev ydey zivd rdkv';
	}
	elseif($username == 'hotel@cotrav.co'){
		$password='rtag eunr elus posc';
	}
	elseif($username == 'flight@cotrav.co'){
		$password='pdcm mpao lzjf qgcs';
	}
	elseif($username == 'accounts@cotrav.co'){
		$password='epvw hvvw wmfp knnd ';
	}
	else{
	$password='wdqr mqvi vdbr zwlp ';
	}
	return $password;
}
