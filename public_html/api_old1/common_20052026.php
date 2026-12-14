<?php
  
require_once('swift/lib/swift_required.php');
require_once ("db.php");

define("GOOGLE_API_KEY", "AIzaSyCbRQOb3dL3NgyhEOO5b-iJcCWVjC2_1HQ");
define("OLA_X_APP_TOKEN" , "9a4232d84f4544e0bb5383baa5926198");
//define("OLA_ACCESS_TOKEN" , "Bearer 718b5f41e86544248a10873c8ae652d2");  //Corporate.oe@taxivaxi
//define("OLA_ACCESS_TOKEN" , "Bearer 56d44285271a4653a6f8ea33db535cc3");  //Corporate.oe@taxivaxi
//define("OLA_ACCESS_TOKEN" , "Bearer 6030eac710e9420f997826dbbb074fa0");  //Neeraj
//define("OLA_ACCESS_TOKEN" , "Bearer 1146c331c6a0457194f818e16ec785fb");  //Neeraj@taxivaxi
//define("OLA_ACCESS_TOKEN" , "Bearer ef8f4ae8114b4aaba4f2e1e9d584a3c0");  //Accounts.oe@taxivaxi
//define("OLA_ACCESS_TOKEN" , "Bearer a692de8808944fb28cd8cfc4b3e31640"); //Ankit
define("OLA_ACCESS_TOKEN" , "Bearer d6f51ab3c89d40a9b86c80f1c7034eb5"); //Vinod
//define("OLA_ACCESS_TOKEN" , "Bearer 84f7341ae71440a79a420fc399270bda"); //Vinod Novus
//define("OLA_ACCESS_TOKEN" , "Bearer 2115b336a8eb43a1a640350b44b89e73"); //7291995226 (Neeraj)
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

define("TAXIVAXI_NUMBER", "9990045953");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");

require_once('phpMailer/PHPMailer.php');
require_once('phpMailer/SMTP.php');
require_once('phpMailer/Exception.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


function base64_to_image($base64_string, $output_file) {
    $ifp = fopen($output_file, "wb"); 
    $data = explode(',', $base64_string);

    fwrite($ifp, base64_decode($data[1])); 
    fclose($ifp); 

    return $output_file; 
}

function get_base_url()
{
    $base_url = "http://";
    if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
        $base_url = "https://";
    }

    $base_url .= $_SERVER["SERVER_NAME"];
    return $base_url;
}

function get_image_url()
{
	$base_url = "https://";
	if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
		$http = "https://";
	}

	$base_url .= $_SERVER["SERVER_NAME"] . "/images/";
	return $base_url;
}

function getLatLong($address)
{
	$address = str_replace(" ", "+", $address);
	$header = array(
	            "Connection: close"
        	);
	/*$opts = array(
 					'http'=>array(s
  					'header' => 'Connection: close'
 					)
				);
	$context = stream_context_create($opts);*/
	
	$api_url = "http://maps.google.com/maps/api/geocode/json?address=$address&sensor=false";
	
	$curl = curl_init();
	curl_setopt($curl, CURLOPT_URL, $api_url);
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
	
	$res = curl_exec($curl);
	curl_close($curl);
	
	$json = json_decode($res);
	
    $lat = $json->results[0]->geometry->location->lat;
    $long = $json->results[0]->geometry->location->lng;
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
	$header = array(
	            "X-APP-TOKEN: 9a4232d84f4544e0bb5383baa5926198",
	            "Authorization:Bearer 070bc0757d324e4092eb8dc33cf689a3"
        	);
        	
	$api_url = "https://devapi.olacabs.com/v1/bookings/create?pickup_lat=$pickup_lat&pickup_lng=$pickup_lng&pickup_mode=$pickup_mode&category=$category";

	$curl = curl_init();
	curl_setopt($curl, CURLOPT_URL, $api_url);
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
		
	$res_ola = curl_exec($curl);
	curl_close($curl);
	
	$res = json_decode($res_ola);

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
    if($res->status)
    {
    	$status = $res->status;
    	$message = $res->message;
    }
    else
    {
    	$crn 			= $res->crn;
	    $driver_name 	= $res->driver_name;
	    $driver_number 	= $res->driver_number;
	    $cab_type 		= $res->cab_type;
	    $cab_number 	= $res->cab_number;
	    $car_model 		= $res->car_model;
	    $eta 			= $res->eta;
    }
   
   $result = array('status' => $status, 'message' => $message, 
   					'crn' => $crn, 'driver_name' => $driver_name, 'driver_number' => $driver_number,
   					'cab_type' => $cab_type, 'cab_number' => $cab_number, 'car_model' => $car_model,'eta' => $eta);
   return $result;

}

function olaCancelBooking($crn)
{
	$header = array(
	            "X-APP-TOKEN: 9a4232d84f4544e0bb5383baa5926198",
	            "Authorization:Bearer 070bc0757d324e4092eb8dc33cf689a3"
        	);
        	
	$api_url = "https://devapi.olacabs.com/v1/bookings/cancel?crn=$crn";

	$curl = curl_init();
	curl_setopt($curl, CURLOPT_URL, $api_url);
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
		
	$res_ola = curl_exec($curl);
	curl_close($curl);
	
	$res = json_decode($res_ola);
	
    $status='';
    $message='';

    //For Success
    if($res->status == 'SUCCESS')
    {
    	$status = '1';
    	$message = $res->text;
    }
    else
    {	$status = '0';
    	if($res->status == 'FAILURE')
	    {
	    	$message = $res->text;
	    }
	    else
	    {
	    	$message = $res->message." ".$res->code;	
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
	$dist = $distance/1000;
	//$dist = explode(" ",$distance);
	return $dist;
}

function handleEmptyOrNULL($value, $data_type)
{
	switch($data_type)
	{
		case 'date':
		{
			if($value)
				return $value;
			else
				return '0000-00-00';
			break;
		}
		case 'number':
		{
			if($value)
				return $value;
			else
				return 0;
			break;
		}
		case 'string':
		{
			if($value)
				return $value;
			else
				return '';
			break;
		}
	}
}


function sendESMS($contact_no, $message, $sender_id = 'TXIVXI')
{
	$post_data = array(
    // 'From' doesn't matter; For transactional, this will be replaced with your SenderId;
    // For promotional, this will be ignored by the SMS gateway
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
	/*$http_result = curl_exec($ch);
	$error = curl_error($ch);
	$http_code = curl_getinfo($ch ,CURLINFO_HTTP_CODE);
	 
	curl_close($ch);
	return $http_result;*/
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

function replacePlaceholders($template, $placeholders) {
    foreach ($placeholders as $key => $value) {
        $template = str_replace("{#$key#}", $value, $template);
    }
    return $template;
}

function sendSMS($contact_no, $message,$sender_id="TXIVXI")
{
	$post_data = array(
    // 'From' doesn't matter; For transactional, this will be replaced with your SenderId;
    // For promotional, this will be ignored by the SMS gateway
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

    function sendEmail($email_id,$subject,$body,$from = "bookings@cotrav.co",$cc=NULL,$bcc=NULL,$file_paths=NULL)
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
        $mail->addReplyTo($from, 'Taxivaxi Corporate');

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
                $c = trim($c);
                if (filter_var($c, FILTER_VALIDATE_EMAIL)) {
                    $mail->addCC($c);
                }
            }
        }

        $attachments = [];
       
        if (!empty($file_paths)) {
           
            if (is_string($file_paths)) {
                // allow comma-separated or single file path
                
                $file_paths = explode(',', $file_paths);
            }
            
            foreach ($file_paths as $file_path) {
                $file_path = trim($file_path);
                if (!empty($file_path) ) {
                    $attachments[] = $file_path;
                }
            }
        }
        

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
		$mail->addBCC('rohit.jadhav@taxivaxi.com');

		foreach ($attachments as $file_path) {
                $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
                if (@file_put_contents($tempPath, file_get_contents($file_path))) {
               
                    $mail->addAttachment($tempPath);
                }
                
            }

        $mail->send();
        } catch (Exception $e) {
           error_log( "Email failed: sendEmail " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }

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
			
            if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='billing@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co' || $from=='info@cotrav.co'){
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
			$mail->addReplyTo($from, 'Cotrav');
			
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
// 			$mail->addBCC('vinod@taxivaxi.com');
	        $mail->addBCC('rohit.jadhav@taxivaxi.com');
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
            // 	$mail->addBCC('vinod@taxivaxi.com');
            
            	if(!empty($file_path)){
        		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
                if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                    $mail->addAttachment($tempPath);
                }
        		}
            	$mail->Send();
            }} catch (Exception $e) {
           error_log( "Email failed: sendCotravEmail " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }

 
	}

	function sendAccountEmail($email_id,$subject,$body,$from = "TaxiVaxi Corporate<corporate@taxivaxi.com>",$cc=NULL,$bcc=NULL,$file_path=NULL)
	{
    try {
 		$mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'accounts@cotrav.co';
        $mail->Password = 'epvw hvvw wmfp knnd';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('accounts@cotrav.co', 'TaxiVaxi Corporate');
        $mail->addReplyTo('accounts@cotrav.co', 'TaxiVaxi Corporate');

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
// 		$mail->addBCC('vinod@taxivaxi.com');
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

	function sendAccountCotravEmail($email_id,$subject,$body,$from = "Cotrav<bookings@cotrav.co>",$cc=NULL,$bcc=NULL,$file_path=NULL)
	{
	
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
	if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co'  || $from=='billing@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		  
		$mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'accounts@cotrav.co';
        $mail->Password = 'epvw hvvw wmfp knnd';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('accounts@cotrav.co', 'Cotrav');
        $mail->addReplyTo('accounts@cotrav.co', 'Cotrav');
        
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
// 		$mail->addBCC('vinod@taxivaxi.com');
// 		$mail->addBCC('sonalimagar0110@gmail.com');
		if(!empty($file_path)){
		   $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
        if (@file_put_contents($tempPath, file_get_contents($file_path))) {
            $mail->addAttachment($tempPath);
        }
		}
        $mail->send();
	}else{
	    	$mail = new PHPMailer;
        	$mail->From = 'accounts@cotrav.co';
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
        // 	$mail->addBCC('vinod@taxivaxi.com');
        // 	$mail->addBCC('sonalimagar0110@gmail.com');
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
	
    function sendCotravCustomizeEmail($email_id,$subject,$body,$from_name,$from,$cc=NULL,$bcc=NULL,$file_paths=NULL)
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
	
		$attachments = [];
        if (!empty($file_paths)) {
           
            if (is_string($file_paths)) {
                // allow comma-separated or single file path
                
                $file_paths = explode(',', $file_paths);
            }
            
            foreach ($file_paths as $file_path) {
                $file_path = trim($file_path);
                if (!empty($file_path) ) {
                    $attachments[] = $file_path;
                }
            }
        }
    try {
   
		if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co'  || $from=='billing@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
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
// 		$mail->addBCC('vinod@cotrav.co');

			$mail->addBCC('ronalm0401@gmail.com');
		
			foreach ($attachments as $file_path) {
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
    		$mail->addBCC('pratiksha.choudhary@cotrav.co');
    		$mail->addBCC('rohit.jadhav@taxivaxi.com');
    		foreach ($attachments as $file_path) {
                $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
                if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                    $mail->addAttachment($tempPath);
                }
            }
    
      $mail->send();
    }
    } catch (Exception $e) {
           error_log( "Email failed: sendCotravCustomizeEmail " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }
	}

// 	function sendSwiftMail($email_id,$subject,$body,$cc=NULL,$bcc=NULL,$file_path=NULL,$from='bookings@cotrav.co')
// 	{
// 	    try {
	    
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
// 		$password= getEmailPassword($from);
		
// 		if(!$bcc)
// 		{
// 			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//             // $bcc = 'vinod@taxivaxi.com';
// 		}
				
// 			if (!empty($cc)) {
			  
// 				if (is_string($cc)) {
// 					$cc = explode(',', $cc); 
// 					  $cc = array_filter($cc);
// 				}else {
// 					$cc = $cc;  
// 				}
// 			} else {
// 				$cc = [];
// 			}

// 			$recipients = explode(',', $email_id);
// 			$validRecipients = [];
//             foreach ($recipients as $email) {
//                 $email = trim($email);
//                 if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                     $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                 }
//             }
        
//             if (empty($validRecipients)) {
//                 return false; 
//             }

// 			$ccEmails  = is_array($cc) ? $cc : [$cc];
// 			$bccEmails  = is_array($bcc) ? $bcc : [$bcc];

// 			$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  
// 			->setPassword($password);
// 			// 		$transport = Swift_MailTransport::newInstance();
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 			->setFrom(array($from => 'TaxiVaxi Corporate'))
// 			->setReplyTo(array('corporate@taxivaxi.com' => 'TaxiVaxi Corporate'))
// 			->setTo($validRecipients)
// 			->setCC($ccEmails)
// 			->setBCC($bccEmails)
// 			->setEncoder(Swift_Encoding::get7BitEncoding())
// 			->setSubject($subject)
// 			->setBody($body, 'text/html')
// 			->addPart(strip_tags($body), 'text/plain')
// 			->attach(Swift_Attachment::fromPath($file_path))
// 		;
// 		$mailer->send($message);
// 	} catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

// 	function sendCotravSwiftMail($email_id,$subject,$body,$cc=NULL,$bcc=NULL,$file_path=NULL,$from='bookings@cotrav.co')
// 	{
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
	
// 		if(!$bcc)
// 		{
// 		  //  $bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
// 		   $bcc = 'vinod@taxivaxi.com';
// 		}
		
// 		if (!empty($cc)) {
		    
// 			if (is_string($cc)) {
// 				$cc = explode(',', $cc);  
// 				$cc = array_filter($cc);
// 			}else {
// 				$cc = $cc;  
// 			}
// 		} else {
// 			$cc = [];
// 		}

// 				$recipients = explode(',', $email_id);
// 				$validRecipients = [];
//                 foreach ($recipients as $email) {
//                     $email = trim($email);
//                     if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                         $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                     }
//                 }
            
//                 if (empty($validRecipients)) {
//                     return false; 
//                 }

// 				$toEmails = array_combine($validEmails, $validEmails);
// 				$ccEmails  = is_array($cc) ? $cc : [$cc];
// 				$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
//         try {
//     	if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
//     		$password= getEmailPassword($from);
		
// 			$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  // Set the SMTP username
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => 'Cotrav'))
// 				->setReplyTo(array('bookings@cotrav.co' => 'Cotrav'))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path))
// 			;
// 			$mailer->send($message);
//     	}else{
//     	    $transport = Swift_MailTransport::newInstance();
//         	$mailer = Swift_Mailer::newInstance($transport);
//         	$message = Swift_Message::newInstance()
//         	    ->setFrom(array('bookings@cotrav.co' => 'Cotrav'))
//         	    ->setTo($validRecipients)
//         	    ->setCC($ccEmails)
//         	    ->setBCC($bccEmails)
//         	    ->setEncoder(Swift_Encoding::get7BitEncoding())
//         	    ->setSubject($subject)
//         	    ->setBody($body, 'text/html')
//         	    ->addPart(strip_tags($body), 'text/plain')
//         	    ->attach(Swift_Attachment::fromPath($file_path))
//         	;
//         	$mailer->send($message);
//     	}
//         } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }	
// 	}

// 	function sendAccountCotravSwiftMail($email_id,$subject,$body,$cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
//     try {
// 		if(!$bcc)
// 		{
//             			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//             //  $bcc = 'vinod@taxivaxi.com';
// 		}
		
// 		if (!empty($cc)) {
		    
// 			if (is_string($cc)) {
// 				$cc = explode(',', $cc);  
// 				$cc = array_filter($cc);
// 			}else {
// 				$cc = $cc;  
// 			}
// 		} else {
// 			$cc = [];
// 		}
		
// 			$recipients = explode(',', $email_id);
// 			    $validRecipients = [];
//                 foreach ($recipients as $email) {
//                     $email = trim($email);
//                     if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                         $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                     }
//                 }
            
//                 if (empty($validRecipients)) {
//                     return false; 
//                 }
// 				$ccEmails  = is_array($cc) ? $cc : [$cc];
// 				$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
		
// 				$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 					->setUsername('accounts@cotrav.co')  // Set the SMTP username
// 					->setPassword('epvw hvvw wmfp knnd');

// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 			->setFrom(array('accounts@cotrav.co' => 'Cotrav'))
// 			->setReplyTo(array('accounts@cotrav.co' => 'Cotrav'))
// 			->setTo($validRecipients)
// 			->setCC($ccEmails)
// 			->setBCC($bccEmails)
// 			->setEncoder(Swift_Encoding::get7BitEncoding())
// 			->setSubject($subject)
// 			->setBody($body, 'text/html')
// 			->addPart(strip_tags($body), 'text/plain')
// 			->attach(Swift_Attachment::fromPath($file_path))
// 		;
// 		$mailer->send($message);
//     } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}


// 	function sendAccountSwiftMail($email_id,$subject,$body,$cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
//     try {
// 		if(!$bcc)
// 		{
// 			$bcc = 'vinod@taxivaxi.com';
// 		}
		
// 		if (!empty($cc)) {
		    
// 			if (is_string($cc)) {
// 				$cc = explode(',', $cc); 
// 				$cc = array_filter($cc);
// 			}else {
// 				$cc = $cc;  
// 			}
// 		} else {
// 			$cc = [];
// 		}


// 			$recipients = explode(',', $email_id);
// 								$validRecipients = [];
//                 foreach ($recipients as $email) {
//                     $email = trim($email);
//                     if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                         $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                     }
//                 }
            
//                 if (empty($validRecipients)) {
//                     return false; 
//                 }
// 					$ccEmails  = is_array($cc) ? $cc : [$cc];
// 					$bccEmails  = is_array($bcc) ? $bcc : [$bcc];

// 			$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername('accounts@cotrav.co')  // Set the SMTP username
// 			->setPassword('epvw hvvw wmfp knnd');

// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array('accounts@cotrav.co' => 'TaxiVaxi Corporate'))
// 				->setReplyTo(array('accounts@cotrav.co' => 'TaxiVaxi Corporate'))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path))
// 			;
// 			$mailer->send($message);
//     } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

// 	function sendCustomizeCotravSwiftMail($email_id,$subject,$body,$from_name,$from,$cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
	
// 		if(!$bcc)
// 		{
//             			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//             //   $bcc = 'vinod@taxivaxi.com';
// 		}
		
// 		if (!empty($cc)) {
		    
// 			if (is_string($cc)) {
// 				$cc = explode(',', $cc);  
// 				$cc = array_filter($cc);
// 			}else {
// 				$cc = $cc;  
// 			}
// 		} else {
// 			$cc = [];
// 		}


// 		        $recipients = explode(',', $email_id);
// 				$validRecipients = [];
//                 foreach ($recipients as $email) {
//                     $email = trim($email);
//                     if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                         $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                     }
//                 }
            
//                 if (empty($validRecipients)) {
//                     return false; 
//                 }
// 					$ccEmails  = is_array($cc) ? $cc : [$cc];
// 					$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
// 		try {
// 		if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
// 		    $password= getEmailPassword($from);
// 			$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom([$from => $from_name])
// 				->setReplyTo([$from => $from_name])
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path));
// 			    $mailer->send($message);
// 		}else{
// 		    $transport = Swift_MailTransport::newInstance();
//         	$mailer = Swift_Mailer::newInstance($transport);
//         	$message = Swift_Message::newInstance()
//         	    ->setFrom([$from => $from_name])
//         	    ->setReplyTo([$from => $from_name])
//         	    ->setTo($validRecipients)
//         	    ->setCC($ccEmails)
//         	    ->setBCC($bccEmails)
//         	    ->setEncoder(Swift_Encoding::get7BitEncoding())
//         	    ->setSubject($subject)
//         	    ->setBody($body, 'text/html')
//         	    ->addPart(strip_tags($body), 'text/plain')
//         	    ->attach(Swift_Attachment::fromPath($file_path));
// 	            $mailer->send($message);
// 		}
// 		} catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

	//custom 
// 	function sendSwiftMail_New($email_id,$subject,$body, $from = 'bookings@cotrav.co', $cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
// 	    try {
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
// 		$password= getEmailPassword($from);

// 		if(!$bcc)
// 		{
// 		    $bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
// 		  // $bcc = 'vinod@taxivaxi.com';
// 		}


// 			$recipients = explode(',', $email_id);
// 					$validRecipients = [];
// 					foreach ($recipients as $email) {
// 						$email = trim($email);
// 						if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
// 							$validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
// 						}
// 					}
				
// 					if (empty($validRecipients)) {
// 						return false; 
// 					}
					
// 				if (!empty($cc)) {
				    
//         			if (is_string($cc)) {
//         				$cc = explode(',', $cc);  
//         				$cc = array_filter($cc);
//         			}else {
//         				$cc = $cc;  
//         			}
//         		} else {
//         			$cc = [];
//         		}
		
// 			$ccEmails  = is_array($cc) ? $cc : [$cc];
// 				$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
		

// 			$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  // Set the SMTP username
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => 'TaxiVaxi Corporate'))
// 				->setReplyTo(array($from => 'TaxiVaxi Corporate'))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path))
// 			;
// 			$mailer->send($message);
// 	    } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}


// 	function sendCotravSwiftMail_New($email_id,$subject,$body, $from = 'bookings@cotrav.co', $cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
// 	    try {
// 		if(empty($from))
// 		$from='bookings@cotrav.co';

// 		if(!$bcc)
// 		{
//             // 	$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//             $bcc = 'vinod@taxivaxi.com';
// 		}
		
// 		$recipients = explode(',', $email_id);
// 					$validRecipients = [];
// 					foreach ($recipients as $email) {
// 						$email = trim($email);
// 						if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
// 							$validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
// 						}
// 					}
				
// 					if (empty($validRecipients)) {
// 						return false; 
// 					}
// 				$ccEmails  = is_array($cc) ? $cc : [$cc];
// 				$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
			
//         if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
// 		    $password= getEmailPassword($from);
// 		    $transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from) 
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => 'Cotrav'))
// 				->setReplyTo(array($from => 'Cotrav'))
// 				->setTo($validRecipients)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path));
// 			$mailer->send($message);
//         }else{
//             $transport = Swift_MailTransport::newInstance();
//         	$mailer = Swift_Mailer::newInstance($transport);
//         	$message = Swift_Message::newInstance()
//         	    ->setFrom(array($from => 'Cotrav'))
//         	    ->setReplyTo(array($from => 'Cotrav'))
//         	    ->setTo($validRecipients)
//         	    ->setBCC($bccEmails)
//         	    ->setEncoder(Swift_Encoding::get7BitEncoding())
//         	    ->setSubject($subject)
//         	    ->setBody($body, 'text/html')
//         	    ->addPart(strip_tags($body), 'text/plain')
//         	    ->attach(Swift_Attachment::fromPath($file_path));
// 	            $mailer->send($message);
//         }
// 	    } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

// 	function sendCustomizeCotravSwiftMail_New($email_id,$subject,$body, $from_name,$from, $cc=NULL,$bcc=NULL,$file_path=NULL)
// 	{
	    
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
// 		$password= getEmailPassword($from);

// 		if(!$bcc)
// 		{
//          			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];

//             // $bcc = 'vinod@taxivaxi.com';	
//         }
		
// 		if (!empty($cc)) {
		    
// 			if (is_string($cc)) {
// 				$cc = explode(',', $cc);  
// 				$cc = array_filter($cc);
// 			}else {
// 				$cc = $cc;  
// 			}
// 		} else {
// 			$cc = [];
// 		}
		

// 		$recipients = explode(',', $email_id);
// 			$validRecipients = [];
//             foreach ($recipients as $email) {
//                 $email = trim($email);
//                 if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
//                     $validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
//                 }
//             }
            
//             if (empty($validRecipients)) {
//                 return false; 
//             }
// 			$ccEmails  = is_array($cc) ? $cc : [$cc];
// 			$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
			
// 			try {
//         if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
// 		        $password= getEmailPassword($from);
//     		    $transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
//     			->setUsername($from) 
//     			->setPassword($password);
//     			$mailer = Swift_Mailer::newInstance($transport);
//     			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => $from_name))
// 				->setReplyTo(array($from => $from_name))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path));
// 			    $mailer->send($message);
//         }else{
//           $transport = Swift_MailTransport::newInstance();
//         	$mailer = Swift_Mailer::newInstance($transport);
//         	$message = Swift_Message::newInstance()
//         	    ->setFrom(array($from => $from_name))
//         	    ->setTo($validRecipients)
//         	    ->setCC($ccEmails)
//         	    ->setBCC($bccEmails)
//         	    ->setEncoder(Swift_Encoding::get7BitEncoding())
//         	    ->setSubject($subject)
//         	    ->setBody($body, 'text/html')
//         	    ->addPart(strip_tags($body), 'text/plain')
//         	    ->attach(Swift_Attachment::fromPath($file_path));
//         	$mailer->send($message); 
//         }
// 			} catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

	function sendConceptSwiftMail_New($email_id,$subject,$body, $from = 'bookings@cotrav.co', $cc=NULL,$bcc=NULL,$file_path=NULL)
	{

		if(!$bcc)
		{
		  //  $bcc = ['vinod@taxivaxi.com'];
		  // $bcc = 'vinod@taxivaxi.com';
		}

		$recipients = explode(',', $email_id);
								$validRecipients = [];
					foreach ($recipients as $email) {
						$email = trim($email);
						if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
							$validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
						}
					}
				
					if (empty($validRecipients)) {
						return false; 
					}
						$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
			try {
        if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co'  || $from=='billing@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
		    $password= getEmailPassword($from);
		    $transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
			->setUsername($from) 
			->setPassword($password);
			$mailer = Swift_Mailer::newInstance($transport);
			$message = Swift_Message::newInstance()
				->setFrom([$from => 'Concept'])
				->setReplyTo([$from => 'Concept'])
				->setTo($validRecipients)
				->setBCC($bccEmails)
				->setEncoder(Swift_Encoding::get7BitEncoding())
				->setSubject($subject)
				->setBody($body, 'text/html')
				->addPart(strip_tags($body), 'text/plain')
				->attach(Swift_Attachment::fromPath($file_path));
			$mailer->send($message);
        }else{
          $transport = Swift_MailTransport::newInstance();
        	$mailer = Swift_Mailer::newInstance($transport);
        	$message = Swift_Message::newInstance()
        	    ->setFrom(array($from => 'Concept'))
        	    ->setReplyTo([$from => 'Concept'])
        	    ->setTo($validRecipients)
        	    ->setBCC($bccEmails)
        	    ->setEncoder(Swift_Encoding::get7BitEncoding())
        	    ->setSubject($subject)
        	    ->setBody($body, 'text/html')
        	    ->addPart(strip_tags($body), 'text/plain')
        	    ->attach(Swift_Attachment::fromPath($file_path));
        	$mailer->send($message);  
        }
			} catch (Exception $e) {
           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
        }
	}

// 	function sendSwiftMail2($email_id,$subject,$body,$cc=array(),$bcc=array(),$file_path=NULL)
// 	{
// 	    try {
// 		if(empty($from))
// 		$from='bookings@cotrav.co';
// 		$password= getEmailPassword($from);

// 		if(count($bcc) == 0)
// 		{
// 			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//         //   $bcc = 'vinod@taxivaxi.com';
// 		}


// 		if(count($bcc) == 0)
// 		{
// 			$bcc = array('vinod@taxivaxi.com');
// 		}
		
// 		$recipients = explode(',', $email_id);
// 				$validRecipients = [];
// 					foreach ($recipients as $email) {
// 						$email = trim($email);
// 						if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
// 							$validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
// 						}
// 					}
				
// 					if (empty($validRecipients)) {
// 						return false; 
// 					}
// 						$ccEmails  = is_array($cc) ? $cc : [$cc];
// 						$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
			
// 		$transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => 'TaxiVaxi Corporate'))
// 				->setReplyTo(array('corporate@taxivaxi.com' => 'TaxiVaxi Corporate'))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path))
// 			;
// 			$mailer->send($message);
// 	    } catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

// 	function sendCotravSwiftMail2($email_id,$subject,$body,$cc=array(),$bcc=array(),$file_path=NULL)
// 	{
	    
// 		if(empty($from))
// 		$from='bookings@cotrav.co';

// 		if(count($bcc) == 0)
// 		{
//         			$bcc = ['vinod@taxivaxi.com','sonalimagar0110@gmail.com'];
//          $bcc = 'vinod@taxivaxi.com';
// 		}


// 		$recipients = explode(',', $email_id);
// 								$validRecipients = [];
// 					foreach ($recipients as $email) {
// 						$email = trim($email);
// 						if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
// 							$validRecipients[$email] = $email; // for SwiftMailer ['email' => 'email']
// 						}
// 					}
				
// 					if (empty($validRecipients)) {
// 						return false; 
// 					}
// 						$ccEmails  = is_array($cc) ? $cc : [$cc];
// 						$bccEmails  = is_array($bcc) ? $bcc : [$bcc];
// 			try {
//         if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
// 		    $password= getEmailPassword($from);
// 		    $transport = Swift_SmtpTransport::newInstance('smtp.gmail.com', 587, 'tls')
// 			->setUsername($from)  
// 			->setPassword($password);
// 			$mailer = Swift_Mailer::newInstance($transport);
// 			$message = Swift_Message::newInstance()
// 				->setFrom(array($from => 'Cotrav'))
// 				->setReplyTo(array('bookings@cotrav.co' => 'Cotrav'))
// 				->setTo($validRecipients)
// 				->setCC($ccEmails)
// 				->setBCC($bccEmails)
// 				->setEncoder(Swift_Encoding::get7BitEncoding())
// 				->setSubject($subject)
// 				->setBody($body, 'text/html')
// 				->addPart(strip_tags($body), 'text/plain')
// 				->attach(Swift_Attachment::fromPath($file_path));
// 			$mailer->send($message);
//         }else{
//             $transport = Swift_MailTransport::newInstance();
//         	$mailer = Swift_Mailer::newInstance($transport);
//         	$message = Swift_Message::newInstance()
//         	    ->setFrom(array('bookings@cotrav.co' => 'Cotrav'))
//         	    ->setTo($validRecipients)
//         	    ->setCC($ccEmails)
//         	    ->setBCC($bccEmails)
//         	    ->setEncoder(Swift_Encoding::get7BitEncoding())
//         	    ->setSubject($subject)
//         	    ->setBody($body, 'text/html')
//         	    ->addPart(strip_tags($body), 'text/plain')
//         	    ->attach(Swift_Attachment::fromPath($file_path))
//         	;
//         	$mailer->send($message);
//         }
// 			} catch (Exception $e) {
//           error_log( "Email failed: " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
//         }
// 	}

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

function taxivaxi_date($date_string, $show_time)
{
	if($date_string == '0000-00-00' || $date_string == '0000-00-00 00:00' || $date_string == '0000-00-00 00:00:00' || $date_string == NULL)
		return "NA";
	elseif($show_time)
		return date('d M Y H:i', strtotime($date_string));
	else
		return date('d M Y', strtotime($date_string));
}

function downloadFile($url,$toDir,$withName) 
{
    
    // open file in rb mode
    if ($fp_remote = fopen($url, 'rb')) {
     
        // local filename
        $local_file = $toDir ."/" . $withName;
     
         // read buffer, open in wb mode for writing
        if ($fp_local = fopen($local_file, 'wb')) {
            
            // read the file, buffer size 8k
            while ($buffer = fread($fp_remote, 8192)) {
     
                // write buffer in  local file
                fwrite($fp_local, $buffer);
            }
     
            // close local
            fclose($fp_local);
           
        }
        else
        {
            // could not open the local URL
            fclose($fp_remote);
            return false;    
        }
        
        // close remote
        fclose($fp_remote);
        
        return true;
    }
    else
    {
        // could not open the remote URL
        return false;
    }
    
} // end 

function createWelcomeMailToCompany($company_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" style="clip: rect(0px,930px,30px,0px);"/><br>
				Let\'s Go Somewhere...
			</div>
			<hr>
			Dear '.$company_details['name'].',<br><br>Welcome to TaxiVaxi.<br><br>TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>At TaxiVaxi, we provide the complete booking solution to your company online. We will change the way corporate book the rides for their employees.<br><br>Your Login Credentials are mentioned below:<br><br><u><b><div style="background-color:#FFD929; height:30px;">Booking Panel Link:</div></b></u><br>http://corporate.taxivaxi.com/login<br><br><u><b>Company Login Details</b></u><br>User Name: '.$company_details['username'].'<br>Password: '.$company_details['password'].'<br>Contact No: '.$company_details['contact_no'].'<br><br>Now you can book radio taxi, tour taxi, self drive cars using TaxiVaxi Panel. At TaxiVaxi Corporate, our dedicated division, we focus on providing technologically efficient solution for bookings backed by really good quality service for all the travel related requirements of the corporate clients in India.<br><br><u><b>Salient Features</u></b><br><ul><li> An internet based dashboard shall be given for the following:<ul><li>Each and every car can be tracked on the dashboard</li><li>The details of every car and every driver will be there</li><li>Every passenger can be assigned a vehicle from the dashboard</li><li>The communication through Email, SMS can be sent for the respective allocation of Vehicles from the Dashboard</li><li>The support for Dashboard, Emails, SMS, Vehicle Tracking shall be given by us.</li></ul></li><li>Well dressed and educated chauffeurs with Cell phone along with the vehicles.</li></ul><br><br>For any query on your bookings or complaints you can reach us at +91 9990045853 or mail on corporate@taxivaxi.com. For emails we shall get back to you within 12 hours.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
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
		<div>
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
			$mail_body = $mail_body.$employee_details."<br><br>";
			//$mail_body = $mail_body.'<u><b>Approval Status:</b></u><br><br>';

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
		<div>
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
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.'<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';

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
		<div>
			Dear '.$company_details['approver_1'].',<br><br>A booking has come from your team. We request you to please check the same and approve.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			/*$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';*/
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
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
		<div>
			Dear '.$company_details['approver_2'].',<br><br>A booking has come from your team. We request you to please check the same and approve.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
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
		<div>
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




function sendRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, $auth_password, $admin_contact, $admin_email)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>A new group '.$group_name.' has been successfully created on TaxiVaxi Booking Portal, and you have been created as Group Authenticator. You will be responsible for approving bookings created by SPOCs.<br><br>
			<u><b>Login Details:</b></u><br>URL:http://corporate.taxivaxi.com/login<br>Email: '.$auth_email.'<br>Password: '.$auth_password.'<br>Login Type: Approver 2<br><br>';
			$mail_body = $mail_body.'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>TaxiVaxi Corporate Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function sendCotravRegistrationEmailToAuthenticator2($auth_name, $group_name, $auth_email, $auth_password, $admin_contact, $admin_email)
{

	 $base_url  = rtrim(get_base_url(), '/'); 
    $login_url = $base_url . "/login";
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>A new group '.$group_name.' has been successfully created on Cotrav Booking Portal, and you have been created as Group Authenticator. You will be responsible for approving bookings created by SPOCs.<br><br>
			<u><b>Login Details:</b></u><br>URL: '.$login_url.'<br>Email: '.$auth_email.'<br>Password: '.$auth_password.'<br>Login Type: Approver 2<br><br>';
			$mail_body = $mail_body.'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>Cotrav Team<br>bookings@cotrav.co
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function sendRegistrationEmailToAuthenticator1($auth_name, $group_name, $auth_email, 
						$auth_password, $admin_contact, $admin_email)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>A new sub-group '.$group_name.' has been successfully created on TaxiVaxi Booking Portal, and you have been created as Sub-Group Authenticator. You will be responsible for approving bookings created by SPOCs.<br><br>
			<u><b>Login Details:</b></u><br>URL:http://corporate.taxivaxi.com/login<br>Email: '.$auth_email.'<br>Password: '.$auth_password.'<br>Login Type: Approver 1<br><br>';
			$mail_body = $mail_body.'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>TaxiVaxi Corporate Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function sendCotravRegistrationEmailToAuthenticator1($auth_name, $group_name, $auth_email, 
						$auth_password, $admin_contact, $admin_email)
{
	$base_url  = rtrim(get_base_url(), '/');  
	$login_url = $base_url . "/login";

	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>A new sub-group '.$group_name.' has been successfully created on Cotrav Booking Portal, and you have been created as Sub-Group Authenticator. You will be responsible for approving bookings created by SPOCs.<br><br>
			<u><b>Login Details:</b></u><br>URL: '.$login_url.'<br>Email: '.$auth_email.'<br>Password: '.$auth_password.'<br>Login Type: Approver 1<br><br>';
			
	$mail_body .= 'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>Cotrav Team<br>bookings@cotrav.co
		</div>
	</body>
	</html>';
	
	return $mail_body;
}

function sendRegistrationEmailToAuthenticatorSpoc($auth_name, $auth_email, 
						$auth_password, $admin_contact, $admin_email, $is_frro = '0')
{
	$login_url = "https://corporate.taxivaxi.com/login";
	$app_url = "https://play.google.com/store/apps/details?id=com.taxivaxi.spoc";
	$user_type = "SPOC";
	if($is_frro == '1')
	{
		$login_url = "https://corporate.taxivaxi.com/frro-emp-login";
		$user_type = "User";
	}
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>You have been added as a '.$user_type.' on TaxiVaxi Booking Portal.<br><br>
			<u><b>Login Details:</b></u><br><br>URL: '.$login_url.'<br>Username: '.$auth_email.'<br>Password: '.$auth_password.'<br>App URL: '.$app_url.'<br><br>TaxiVaxi Corporate is the Company for Complete Travel Management for Corporate Clients at one Place.<br><br>The system provides the possibility to manage the complete ground transport within the framework of the travel program/policies of your company.<br><br>
';
			$mail_body = $mail_body.'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>TaxiVaxi Corporate Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function sendCotravRegistrationEmailToAuthenticatorSpoc($auth_name, $auth_email, 
						$auth_password, $admin_contact, $admin_email, $is_frro = '0')
{
	$base_url  = rtrim(get_base_url(), '/');
	$login_url = $base_url . "/login";
	$app_url   = "https://play.google.com/store/apps/details?id=co.cotrav.app.cotrav";
	$user_type = "SPOC";

	if($is_frro == '1')
	{
		$login_url = $base_url . "/login";
		$user_type = "User";
	}
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$auth_name.',<br><br>You have been added as a '.$user_type.' on Cotrav Booking Portal.<br><br>
			<u><b>Login Details:</b></u><br><br>URL: '.$login_url.'<br>Username: '.$auth_email.'<br>Password: '.$auth_password.'<br>App URL: '.$app_url.'<br><br>Cotrav is the Company for Complete Travel Management for Corporate Clients at one Place.<br><br>The system provides the possibility to manage the complete ground transport within the framework of the travel program/policies of your company.<br><br>
';
	$mail_body .= 'For any query you can reach your Administrator at +91 '.$admin_contact.' or mail at '.$admin_email.'<br><br>Best Regards,<br>Cotrav Team<br>bookings@cotrav.co
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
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
		<div>
			Dear '.$company_details['name'].',<br><br>The booking with following details as been accepted by Approver1/2.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$company_details['booking_id'].'<br>Pickup Location          : '.$company_details['pickup_location'].'<br>Pickup DateTime          : '.$company_details['pickup_datetime'].'<br>Trip          : '.$company_details['trip'].'<br>Package          : '.$company_details['package'].'<br>Car Type          : '.$company_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$company_details['approver_1'].'<br>Approver 2: '.$company_details['approver_2'].'<br><br>';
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
		<div>
			Dear '.$details['name'].',<br><br>We have reset your password on your request.<br><br>Below mentioned is your new password.<br><br>We recommend you to change your password once you login with this password.<br><br>'.
			'<b>Login Type: </b>'.$details['login_type'].'<br><b>New Password: </b>'.$details['password'].'<br><b>Login URL: </b>';
			$mail_body = $mail_body.$details['url'];
			$mail_body = $mail_body.'<br><br>For any query you can email us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}







function sendWhatsappMessage($templateName, $dynamicData, $headerLink, $to, $document_name = '')
{
   
 
    $data = ['templateName' => $templateName, 'dynamicBodyData' => $dynamicData, 'headerLink' => $headerLink, 'to' => '8999463315', 'document_name' => $document_name];
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, 'https://wapi.taxivaxi.com/send-whatsapp-notification');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data,''));

    $headers = array();
    $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        echo 'Error:' . curl_error($ch);
    }
    curl_close($ch);
    //  return $result;
}

function sendCheerioWhatsTXIVXIappMessage($contact_no,$name,$Component,$file_path = "https://cdn.britannica.com/17/155017-050-9AC96FC8/Example-QR-code.jpg",$filename){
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
                                "link" => $file_path,
                                "filename" =>$filename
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

/*function sendMultipleRequestCurl($nodes) {
	$curl_arr = array();
	$master = curl_multi_init();
	$node_count = count($nodes);

	for ($i = 0; $i < $node_count; $i++) 
	{
		$url = $nodes[$i];
		$curl_arr[$i] = curl_init($url);
		curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
		// curl_setopt($curl_arr[$i], CURLOPT_POST,1);
		curl_multi_add_handle($master, $curl_arr[$i]);
	}

	do {
		curl_multi_exec($master, $running);
	} while ($running > 0);
}*/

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
		curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData,''));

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
		echo "Response from " . $info['url'] . ": " . $response . "\n";

		// Remove handle from multi handle and close it
		curl_multi_remove_handle($multiCurl, $ch);
		curl_close($ch);
	}

	// Close the multi cURL handle
	curl_multi_close($multiCurl);
}

function getSupportContact($service_type, $service_date)
{
	
}

function generateCSVResponse($user_id,$data,$from_date,$to_date,$booking_type) {
	$filename = "{$booking_type}_booking_report_from_{$from_date}_to_{$to_date}_{$user_id}_";
	$filename .= time().".csv";
	$save_path = $_SERVER['DOCUMENT_ROOT'] . 'images/reports/';

	
	if (!is_dir($save_path)) {
		mkdir($save_path, 0755, true);
	}

	$file_path = $save_path . $filename;
	$out = fopen($file_path, 'w');
	fputcsv($out, array_keys($data[0]), ',', '"');

	foreach ($data as $row) {
		fputcsv($out, $row, ',', '"');
	}

	fclose($out);
	$csv_file = get_image_url() . "reports/" . $filename;
	return $csv_file;
	
}

function generatexlsxResponseForOpCorrection($user_id,$data) {
	
	$filename = "op_invoice_discrepancy_{$user_id}_";
	$filename .= time().".xlsx";
	$save_path = $_SERVER['DOCUMENT_ROOT'] . '/images/op_invoice_discrepancy_doc/';

	
	if (!is_dir($save_path)) {
		mkdir($save_path, 0755, true);
	}

	$file_path = $save_path . $filename;

	$out = fopen($file_path, 'w');

	if (!empty($data)) {
        fputcsv($out, array_keys($data[0]), ',', '"');  // Write the header
    }

    foreach ($data as $row) {
        fputcsv($out, $row, ',', '"');
    }

	fclose($out);
	$csv_file = get_image_url() . "op_invoice_discrepancy_doc/" . $filename;
	return $csv_file;
}

function sendWhatsappMessageCotravShift($templateName, $headerLink, $to)
{
    $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';

    $data = [
        "to" => $to,
        "data" => [
            "name" => $templateName,
            "language" => [
                "code" => "en"
            ],
            "components" => [
                [
                    "type" => 'header',
                    "parameters" => [
                        [
                            "type" => "image",
                            "image" => [
                                "link" => $headerLink,
                            ]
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


function sendWhatsappMessageTaxivaxi($templateName, $Component, $to)
{
    $apiUrl = 'https://graph.facebook.com/v21.0/102151306063237/messages';

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $to,
        "type" => "template",
        "template" => [
            "name" => $templateName,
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
    
    // return $data;
    
    $ch = curl_init($apiUrl);

    $headers = [
        'Authorization:Bearer EAAXEZA3c9ZBHEBO2iCOFWFwlPZBjI8EnxtGwPNse7Jw82A444qZABjXRFcfJi30z2f1VBd0HZCKwGFf68zsTskNaF4bZBJiVQsg8qYvbDf7DJrSeU84QZBCWgekUxzi1JPFDq8cgQUboUTkZBMEHjZAdxgxBGVwc6vAVQJuaK7e4JKM6BJwpM8Iijg44OcCFyBtAClQZDZD',
        'Content-Type: application/json',
        'Accept: application/json'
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
    if (isset($responseArray['messages']) && count($responseArray['messages']) > 0) {
        return true;
    } else {
        // Error
        return false;
    }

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
        
        $message = utf8_encode($message);
		
		$data['contact_no'] = $contact_no;
		// $data['contact_no'] = '9730997356';
		$data['msg'] = $message;
		$data['sms_sender_id'] = $sms_sender_id;
		$endrequest[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data,''));
			
	}
    	
	sendMultipleRequestCurl($endrequest);
}

function handleCurlRequestFunction($xml_request, $headers, $soapUrl,$soapUser,$soapPassword)
{
        // return $soapPassword;
    
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_URL, $soapUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, $soapUser . ":" . $soapPassword); 
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml_request); 
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_VERBOSE, 1);

        $response = curl_exec($ch);

        $encodedResponse = htmlspecialchars($response, ENT_QUOTES, 'UTF-8');

        // Perform other replacements
        $decodedResponse = str_replace(['&lt;', '&gt;', '&amp;', "\n", '&quot;', '\/\/', '\/'], ['<', '>', '&', '', '"', '', ''], $encodedResponse);

        $decodedResponse = stripslashes($decodedResponse);

        $resp = preg_replace("/(<\/?)(\w+)([^>]*>)/", "$1$2$3", $decodedResponse);
        $decodedXML = str_replace('\"', '"', $decodedResponse);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($httpCode != 200) {
            throw new Exception('Request failed: HTTP status code: ' . $httpCode);
        }

        if ($response === false) {
            throw new Exception(curl_error($ch));
        }

        curl_close($ch);

        $res = preg_replace("/(<\/?)(\w+):([^>]*>)/", "$1$2$3", $response);
        $xml = simplexml_load_string($res);

        // Convert SimpleXMLElement to an associative array with attributes
         $array = xmlToArray($xml);

        // Encode the array as JSON
        $json = json_encode($array);
        $data = json_decode($json, true);
         
        return [
        'xml' => $response,  // Raw XML Response
        'json' => $data   // JSON Representation
    ];
    }


function xmlToArray($xmlObject) {
    $out = array();
  
    foreach ($xmlObject as $index => $node) {
        $nodeName = $node->getName();
        if (!array_key_exists($nodeName, $out)) {
            $out[$nodeName] = array();
        }
        $data = array();

        foreach ($node->attributes() as $attrName => $attrValue) {
            $data['@attributes'][$attrName] = (string) $attrValue;
        }

        if (count($node->children()) === 0) {
            $data['text'] = (string) $node;
        } else {
            $data = array_merge($data, xmlToArray($node));
        }

        $out[$nodeName][] = $data;
    }

    return $out;
}

function sendWhatsappMessageTaxivaxiWithHeader($templateName, $Component,$headerLink, $to,$document_name='')
{
    $apiUrl = 'https://graph.facebook.com/v21.0/102151306063237/messages';

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $to,
        "type" => "template",
        "template" => [
            "name" => $templateName,
            "language" => [
                "code" => "en"
            ],
            "components" => [
                [
                    "type" => "header",
                    "parameters" => [
                        [
                            "type" => "document",
                            "document" => [
                                "link" => $headerLink,             
                                "filename" => $document_name      
                            ]
                        ]
                    ]
                ],[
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
    
    return $data;
    
    $ch = curl_init($apiUrl);

    $headers = [
        'Authorization:Bearer EAAXEZA3c9ZBHEBPyh9SDfwb3RrlGncF6CftFjZByHyzAQ4CoBdcYHFhPyZAsP9ogEX8NXdz4FIzSpFGa751mBBz1oQVOUvd5r7ZA536PquN6ZCNVlaJwsdoZAt3uMxB3W4iX1WrIyBZCVsthAYggQ9eFkDFZCSTQo1oHwU4mLS83undRfE0QPrcFjh09tCprZBMD3Tmx9BmDgrzMYka3ZCeNwa2ZBPX5pv65e0bhDomoZAaytVIE7UZBVR6C9vsjoXJeXmwhPknDII15B5j1Wxf4N5GqvttFho',
        'Content-Type: application/json',
        'Accept: application/json'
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
    if (isset($responseArray['messages']) && count($responseArray['messages']) > 0) {
        return true;
    } else {
        // Error
        return false;
    }

}

function getEmailPassword($username){

	if($username == 'cab@cotrav.co'){
		$password='qqhk ndqx yjao fmcm';
	}elseif($username == 'bus-train@cotrav.co'){
		$password='dnfj palt cvxa dolj';
	}
	elseif($username == 'hotel@cotrav.co'){
		$password='odqx twxd ksir mypx';
	}
	elseif($username == 'flight@cotrav.co'){
		$password='kyci txak vcna lego';
	}
	elseif($username == 'accounts@cotrav.co'){
		$password='epvw hvvw wmfp knnd';
	}elseif($username == 'billing@cotrav.co'){
		$password='xnjl rxkp wdoi vphe';
	}elseif($username == 'info@cotrav.co'){
		$password='oexr aamm kcru ywql';
	}
	else{
	$password='xhou zsxe tsxp suhe';
	}
	return $password;
}

function sendInteractiveButtons($to, $bodyText,$booking_id) {
        
        $buttons=[
            ["id" => "a_".$booking_id, "title" => "Accept"],
            ["id" => "r_".$booking_id, "title" => "Reject"]
        ];
    // Format buttons for WhatsApp API
    $formattedButtons = array_map(function ($btn) {
        return [
            "type" => "reply",
            "reply" => [
                "id" => $btn["id"],
                "title" => $btn["title"],
            ],
        ];
    }, $buttons);

    $payload = [
        "messaging_product" => "whatsapp",
        "to" => $to,
        "type" => "interactive",
        "interactive" => [
            "type" => "button",
            "body" => [
                "text" => $bodyText,
            ],
            "action" => [
                "buttons" => $formattedButtons,
            ],
        ],
    ];

    // WhatsApp API URL
    $url = "https://graph.facebook.com/v19.0/102151306063237/messages";

    // Initialize cURL
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer EAAXEZA3c9ZBHEBPfZBuu4whq1ZCYFcZCzXfVVd12iYqDimaRfTZBstTz9HdVWBIvTW2FZCwpb6QnN0vhrgtpcAgaiYcDe66eSfhuEz87GoCZB0GUzx8tjKnZAJFzy8ZCvVTwOVS7b9L2VNgzlfaes2qX13LeP3xb9SYXhJs4JSygJHSwpqVLkP7Tz8IJZAiFQDSHQZDZD",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);


    curl_close($ch);
    $decodedResponse = json_decode($response, true);
    return $response;
  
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
        // $mail->addBCC('vinod@taxivaxi.com');
        // $mail->addBCC('sonalimagar0110@gmail.com');

        // Handle file attachment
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

function sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($contact_no,$templateName,$Component,$service_refno){
    $apiUrl = "https://graph.facebook.com/v19.0/102151306063237/messages";

    $data = [
        "messaging_product" => "whatsapp",
        "to" => $contact_no,
        "type" => "template",
        "template" => [
            "name" => $templateName,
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
                ],
                 [
                    "type" => "button",
                    "sub_type" => "quick_reply",
                    "index" => "0",
                    "parameters" => [
                        [
                            "type" => "payload",
                            "payload" => "APPROVE_$service_refno"
                        ]
                    ]
                ],
                [
                    "type" => "button",
                    "sub_type" => "quick_reply",
                    "index" => "1",
                    "parameters" => [
                        [
                            "type" => "payload",
                            "payload" => "REJECT_$service_refno"
                        ]
                    ]
                ]
            ],
           
        ]
    ];
    
    
// return $data;
    $ch = curl_init($apiUrl);

    $headers = [
        "Authorization: Bearer EAAXEZA3c9ZBHEBPfZBuu4whq1ZCYFcZCzXfVVd12iYqDimaRfTZBstTz9HdVWBIvTW2FZCwpb6QnN0vhrgtpcAgaiYcDe66eSfhuEz87GoCZB0GUzx8tjKnZAJFzy8ZCvVTwOVS7b9L2VNgzlfaes2qX13LeP3xb9SYXhJs4JSygJHSwpqVLkP7Tz8IJZAiFQDSHQZDZD",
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

function sendCotravCustomizeEmailOption($email_id,$subject,$body,$from_name,$from,$cc=NULL,$bcc=NULL,$file_paths=NULL)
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
	
		$attachments = [];
        if (!empty($file_paths)) {
           
            if (is_string($file_paths)) {
                // allow comma-separated or single file path
                
                $file_paths = explode(',', $file_paths);
            }
            
            foreach ($file_paths as $file_path) {
                $file_path = trim($file_path);
                if (!empty($file_path) ) {
                    $attachments[] = $file_path;
                }
            }
        }
    try {
      $from='bus-train@cotrav.co';
		if($from=='bookings@cotrav.co' || $from=='cab@cotrav.co'  || $from=='billing@cotrav.co' || $from=='bus-train@cotrav.co' || $from=='hotel@cotrav.co' || $from=='flight@cotrav.co' || $from=='accounts@cotrav.co'){
		   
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



        $mail->Body = $body;
// 		$mail->addBCC('vinod@taxivaxi.com');

			$mail->addBCC('ronalm0401@gmail.com');
		
			foreach ($attachments as $file_path) {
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
    // 	$mail->addBCC('vinod@taxivaxi.com');
    		$mail->addBCC('rohit.jadhav@taxivaxi.com');
    		foreach ($attachments as $file_path) {
                $tempPath = sys_get_temp_dir() . '/' . basename($file_path);
                if (@file_put_contents($tempPath, file_get_contents($file_path))) {
                    $mail->addAttachment($tempPath);
                }
            }
    
      $mail->send();
    }
    } catch (Exception $e) {
           error_log( "Email failed: sendCotravCustomizeEmail " . "To=[" . implode(',', $validRecipients) . "], " .  "CC=[" . implode(',', $cc ?? []) . "], " ."Subject=\"$subject\", " . "Error=" . $e->getMessage());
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

function sendCheerioWhatsTXIVXIappMessageWithFooterwihtoutHeader($contact_no,$name,$Component,$file_path = "https://cdn.britannica.com/17/155017-050-9AC96FC8/Example-QR-code.jpg",$code = "en" ){
    $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';

    $data = [
        "to" => $contact_no,
        "data" => [
            "name" => $name,
            "language" => [
                "code" => $code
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
                ],
                [
                    "type" => 'button',
                    "sub_type" => "url",
					"index"=> 0,
					"parameters"=> [
						[
							"type"=> "text",
							"text"=> $file_path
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