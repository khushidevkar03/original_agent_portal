<?php

include('common.php');
include('db_corepay.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

function dbConnect()
{
	$this->db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
	if($this->db)
		mysqli_select_db($this->db,DB);
}
		
function dbClose()
{
	mysqli_close($this->db);
}


function sendEmail($email_id,$subject,$body,$from = "CRD 6 Support<support@corepay.in>")
{
	$to      = $email_id;
	$subject = $subject;
	$message = $body;
	$headers  = 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
	$headers .= 'BCC: vinod@taxivaxi.com' . "\r\n";
    
	$headers .= 'From: '.$from . "\r\n" .
    'Reply-To: support@corepay.in' . "\r\n" .
    'X-Mailer: PHP/' . phpversion();

	mail($to, $subject, $message, $headers,'-freturn@corepay.in');
}


function sendSMS($contact_no, $message, $sender_id = 'CORPAY')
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
	curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
	
	//Commented by Vinod	 
	$http_result = curl_exec($ch);
	$error = curl_error($ch);
	$http_code = curl_getinfo($ch ,CURLINFO_HTTP_CODE);
	 
	curl_close($ch);
	return $http_result;
	//print "Response = ".print_r($http_result);
}


$sql1 = mysqli_query($db,"SELECT u.id, role_id, u.user_name, u.dealer_name, u.dealer_code, u.email, u.phone, w.balance from users `u` inner join wallets `w` ON u.id = w.holder_id where w.balance > 359 and u.id > 14");
while($rlt1 = mysqli_fetch_array($sql1, MYSQL_ASSOC))
{
	$user_id = $rlt1['id'];
	$user_email = $rlt1['email'];
	$user_name = $rlt1['user_name'];
	$user_contact = $rlt1['phone'];
	
	$subject = "CRD6 | Redeem Your Points!";
	
	$body = "Dear $user_name,<br><br>This is to inform you that you have points in your wallet.<br>We request you to redeem your points before the scheme ends.<br><br>The credentials of the <a href='https://crd6.corepay.in' target='_blank'>redemption portal</a> have been already shared with you.<br><br>Please ignore this email if you have already redeemed your points.<br><br>For any queries please reach out to us at:<br>Email: support@corepay.in<br>Customer Support Number: 011-408-46400<br><br>We Work from Monday to Friday from 10:00 AM to 5:00 PM<br><br>Thanks and Regards<br>Continental Rewards Scheme<br>Powered by <a href='https://corepay.in' target='_blank'>CorePay</a>";
	sendEmail($user_email, $subject, $body);
	
	$sms_body = "Dear $user_name,\n\nYou have points in your Wallet.\nPlease redeem it before the scheme ends.\n\nCredentials to access redemption portal has been already shared on your email, i.e. $user_email.\n\nPlease go to https://crd6.corepay.in to redeem your points.\n\nIn case of any query, please call us at 011-408-46400.\n\nRegards,\nContinental Rewards\n[Powered By CorePay]";
	sendSMS($user_contact, $sms_body);
}




?>