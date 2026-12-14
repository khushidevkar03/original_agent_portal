<?php
#API access key from Google API's Console
    define( 'API_ACCESS_KEY_APPROVER', 'AAAAxQ8k9iU:APA91bFulEVo1lnfqW1M0lmlA4tMborD7HgCBn1N-LKT1bKb9yDdAUCqb43My3tk_mwLr0DqWvXRViW38e04V_TLpYHRen1SJOJeX8ioSfVbtR6i9kAFHlhWWno8yF1b8g5_aEPpO07G' );
    //define( 'API_ACCESS_KEY_EMPLOYEE', 'AAAAR0hi7B4:APA91bH9TWctGbTTcpnv47zevfbGpSwfyQiFaQOk9AMA1UcZSiDr2JH62iJNGE9YzFkRYOqNYpD0K7c7ZChWPOs5mRoeFhhb7vPqM78zU8kVQ2V-MbGMUIiHVAR095DipAx9XH_buAPc');
    define('API_ACCESS_KEY_EMPLOYEE', 'AAAAxQ8k9iU:APA91bFulEVo1lnfqW1M0lmlA4tMborD7HgCBn1N-LKT1bKb9yDdAUCqb43My3tk_mwLr0DqWvXRViW38e04V_TLpYHRen1SJOJeX8ioSfVbtR6i9kAFHlhWWno8yF1b8g5_aEPpO07G');
    //define( 'API_ACCESS_KEY_SPOC', 'AAAAN8Re4x0:APA91bGyTenAGBeh_UGHT2P-GQCi0dMqhexlRf_aztvLYe52wCPrxjRaFhpy2ZFTSYKpbE94VCksYXuItgIVLddOHLZCNHa1UHV4gKRGR7sTShEIVNx0wWJI9eiZOftLw9cfgprccdx6');
    define('API_ACCESS_KEY_SPOC','AAAAxQ8k9iU:APA91bFulEVo1lnfqW1M0lmlA4tMborD7HgCBn1N-LKT1bKb9yDdAUCqb43My3tk_mwLr0DqWvXRViW38e04V_TLpYHRen1SJOJeX8ioSfVbtR6i9kAFHlhWWno8yF1b8g5_aEPpO07G');
    define( 'API_ACCESS_KEY_DRIVER', 'AAAAxQ8k9iU:APA91bFulEVo1lnfqW1M0lmlA4tMborD7HgCBn1N-LKT1bKb9yDdAUCqb43My3tk_mwLr0DqWvXRViW38e04V_TLpYHRen1SJOJeX8ioSfVbtR6i9kAFHlhWWno8yF1b8g5_aEPpO07G');
    
class FCM
{
	//constructor
	function __construct()
	{
		
	}
	
	public function send_notification($fcm_regid, $data, $to = 'approver')
	{
		$api_access_key = '';
		switch($to)
		{
			case 'approver':
			{
				$api_access_key = API_ACCESS_KEY_APPROVER;
				break;
			}
			case 'employee':
			{
				$api_access_key = API_ACCESS_KEY_EMPLOYEE;
				break;
			}
			case 'spoc':
			{
				$api_access_key = API_ACCESS_KEY_SPOC;
				break;
			}
		}
		$headers = array
		(
			'Authorization: key=' . $api_access_key,
			'Content-Type: application/json'
		);
		
		//Array for notification message, data will be array
		$fields = array
			(
				'to'		=> $fcm_regid,
				"data" => $data,
				"priority" => "high"
			);
			
		$ch = curl_init();
		curl_setopt( $ch,CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send' );
		curl_setopt( $ch,CURLOPT_POST, true );
		curl_setopt( $ch,CURLOPT_HTTPHEADER, $headers );
		curl_setopt( $ch,CURLOPT_RETURNTRANSFER, true );
		curl_setopt( $ch,CURLOPT_SSL_VERIFYPEER, false );
		curl_setopt( $ch,CURLOPT_POSTFIELDS, json_encode( $fields ) );
		$result = curl_exec($ch );
		curl_close( $ch );
		return $result;
	}
}
    //$registrationIds = $_GET['id'];
#prep the bundle
     /*$msg = array
          (
			'body' 	=> 'Body  Of Notification',
			'title'	=> 'Title Of Notification',
	     	'icon'	=> 'myicon',
	      	'sound' => 'mySound'
          );
	$fields = array
			(
				'to'		=> 'e8Mh_kqOPuM:APA91bEtU--R5xYZAn8P5120HF_jeV0MrGohRp_6UoeAIIANJRvDmVY1621b_JBO6_iXdZLmGJ5HSzm_BJTVDPia4Zwy1T9Kpd-oKf8px1B0WHMMOO1g8C2Qlcqk_7BxDEveZuCPG3q3',
				"data" => array
				(
					"booking_id" => "1114",
					"spoc_name" => "Vinod Kumar",
					"date_time" => "16th Aug 2017 12:25 PM",
					"from_city" => "New Delhi",
					"to_city" => "agra",
					"type" => "hotel"
				),
				"priority" => "high"
			);*/
	
	//echo json_encode($fields); die;
	
	/*$headers = array
			(
				'Authorization: key=' . API_ACCESS_KEY,
				'Content-Type: application/json'
			);
#Send Reponse To FireBase Server	
		$ch = curl_init();
		curl_setopt( $ch,CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send' );
		curl_setopt( $ch,CURLOPT_POST, true );
		curl_setopt( $ch,CURLOPT_HTTPHEADER, $headers );
		curl_setopt( $ch,CURLOPT_RETURNTRANSFER, true );
		curl_setopt( $ch,CURLOPT_SSL_VERIFYPEER, false );
		curl_setopt( $ch,CURLOPT_POSTFIELDS, json_encode( $fields ) );
		$result = curl_exec($ch );
		curl_close( $ch );
#Echo Result Of FireBase Server
echo $result;*/