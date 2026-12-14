<?php
#API access key from Google API's Console
    define( 'CHAT_API_URL', 'https://eu5.chat-api.com/instance3256/' );
    define( 'CHAT_API_TOKEN', 'muk3y2r0cs6uvifu');
    
    define( 'WHA_API_KEY', '6JTVFQJVFM31FV1XDYBG');
    
class CHAT
{
	//constructor
	function __construct()
	{
		
	}
	
	public function send_msg($body, $phone_nos)
	{
		$data = [
				    'phone' => $phone_nos, // Receivers phone
				    'body' => $body, // Message
				];
				
		$json = json_encode($data); // Encode data to JSON
		
		//Array for notification message, data will be array
		$options = stream_context_create(['http' => [
												        'method'  => 'POST',
												        'header'  => 'Content-type: application/json',
												        'content' => $json
												    ]
												]);
												
		$url = CHAT_API_URL.'message?token='.CHAT_API_TOKEN;
		// Send a request
		$result = file_get_contents($url, false, $options);
		return $result;
	}

	public function send_wha_msg($text, $phone_no)
	{
		$opts = array(
 					'http'=>array(
  					'header' => 'Connection: close'
 					)
				);
		$api_key = WHA_API_KEY;
		$context = stream_context_create($opts);
		$text = urlencode($text);
		$url = "http://panel.apiwha.com/send_message.php?apikey=$api_key&number=$phone_no&text=$text";
		$data = @file_get_contents($url,false,$context);
		$result = json_decode($data, true);
		return $result;
	}
	
	public function send_wm_msg($text, $phone_no)
	{
		  $INSTANCE_ID = '12';  // TODO: Replace it with your gateway instance ID here
		  $CLIENT_ID = "vinod@taxivaxi.com";  // TODO: Replace it with your Premium client ID here
		  $CLIENT_SECRET = "ea4a7d792dbe458baceea8d71b2024ec";   // TODO: Replace it with your Premium client secret here

		  $postData = array(
		    'number' => $phone_no,  // TODO: Specify the recipient's number (NOT the gateway number) here.
		    'document' => $base64Doc,
		    'filename' => $fn
		  );

		  $headers = array(
		    'Content-Type: application/json',
		    'X-WM-CLIENT-ID: '.$CLIENT_ID,
		    'X-WM-CLIENT-SECRET: '.$CLIENT_SECRET
		  );

		  $url = 'https://api.whatsmate.net/v3/whatsapp/single/document/message/' . $INSTANCE_ID;
		  $ch = curl_init($url);
		  curl_setopt($ch, CURLOPT_POST, 1);
		  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
		  $response = curl_exec($ch);
		  echo "Response: ".$response;
		  curl_close($ch);
	}
	
	public function send_wm_file($filepath, $phone_no)
	{
		  $INSTANCE_ID = '12';  // TODO: Replace it with your gateway instance ID here
		  $CLIENT_ID = "vinod@taxivaxi.com";  // TODO: Replace it with your Premium client ID here
		  $CLIENT_SECRET = "ea4a7d792dbe458baceea8d71b2024ec";   // TODO: Replace it with your Premium client secret here

		  $pathToDocument = "https://taxivaxi.in/business/images/flight_tickets/TVFLY0542-Pranjal_Kalita.pdf";    // TODO: Replace it with the path to your document
		  $docData = file_get_contents($pathToDocument);
		  $base64Doc = base64_encode($docData);
		  $fn = "Pranjal.pdf";                      // TODO: Replace it with a name you like

		  $postData = array(
		    'number' => $phone_no,  // TODO: Specify the recipient's number (NOT the gateway number) here.
		    'document' => $base64Doc,
		    'filename' => $fn
		  );

		  $headers = array(
		    'Content-Type: application/json',
		    'X-WM-CLIENT-ID: '.$CLIENT_ID,
		    'X-WM-CLIENT-SECRET: '.$CLIENT_SECRET
		  );

		  $url = 'https://api.whatsmate.net/v3/whatsapp/single/document/message/' . $INSTANCE_ID;
		  $ch = curl_init($url);
		  curl_setopt($ch, CURLOPT_POST, 1);
		  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		  curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
		  $response = curl_exec($ch);
		  echo "Response: ".$response;
		  curl_close($ch);
	}
}
 