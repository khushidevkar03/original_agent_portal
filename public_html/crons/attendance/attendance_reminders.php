#!/usr/bin/php
<?php

$mail_header = '<html><head><style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';
$mail_footer = '<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td>&nbsp;</td></tr><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td></tr><!--<tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-weight:bold;font-size:17px;line-height:26px;">TaxiVaxi Team</td></tr>--><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" ><a href="http://taxivaxi.com/" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" ><img src="http://taxivaxi.com/image/TaxiVaxi_logo.png"><br/><span>Lets go somewhere</span></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>The App</td><td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" ><a href="https://play.google.com/store/apps/details?id=com.taxivaxi.app&hl=en" target="blank" ><img src="http://taxivaxi.com/image/google-play-store.png"></a></td><td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" ><a href="https://itunes.apple.com/al/app/taxivaxi/id1059328652?mt=8" target="blank" ><img src="http://taxivaxi.com/image/apple-app-store.png"></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%"bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="235" >&nbsp;</td><td width="5%" ><a href="https://www.facebook.com/taxivaxi/" target="blank" ><img src="http://taxivaxi.com/image/facebook_circle.png"></a></td><td width="5%" ><a href="https://twitter.com/taxivaxi_india" target="blank" ><img src="http://taxivaxi.com/image/twitter_circle.png"></a></td><td width="5%" ><a href="https://www.instagram.com/taxivaxi/" target="blank" ><img src="http://taxivaxi.com/image/instagram_circle.png"></a></td><td width="5%" ><a href="https://www.pinterest.com/taxivaxi/" target="blank" ><img src="http://taxivaxi.com/image/pinterest_circle.png"></a></td><td width="5%" ><a href="mailto:info@taxivaxi.com" target="blank" ><img src="http://taxivaxi.com/image/webmail_circle.png"></a></td><td width="5%" ><a href="https://www.youtube.com/channel/UCJ0-W32JUlnyMJycidCG9qg" target="blank" ><img src="http://taxivaxi.com/image/youtube_circle.png"></a></td><td width="235" ></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%"bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="5%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;font-size:14px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Customer Care: </span>011 39595267<br/>022 33836163</td><td width="2%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:14px;" valign="top" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Email: </span><a href="mailto:info@taxivaxi.com" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >info@taxivaxi.com</a></td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;line-height:26px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Address: </span>6/813 Main Market, Mehrauli, New Delhi 110030</td></tr><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;;line-height:30px;color:#a9a9a9;" ><a href="http://taxivaxi.com/privacy.html" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Privacy Policy</a> | <a href="http://taxivaxi.com/aboutus" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >About Us</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Press</a> | <a href="http://corporate.taxivaxi.com/contactus" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Contact Us</a></td></tr><tr><td>&nbsp;</td></tr></table></td><td></td></tr></table></body></html>';

define("MAIL_HEADER" , $mail_header);
define("MAIL_FOOTER" , $mail_footer);

include '../simplexlsx.class.php';
include('../common.php');
include('db.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

function dbConnect()
{
	$this->db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	if($this->db)
		mysqli_select_db($this->db,DB);
}

function dbClose()
{
	mysqli_close($this->db);
}

function sendEmail($email_id,$subject,$body,$cc=NULL)
{

	$to      = $email_id;
	$subject = $subject;
	$message = $body;
	$headers  = 'MIME-Version: 1.0' . "\r\n";
	$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
	// $headers .= 'BCC: vinod@novuslogic.co.in' . "\r\n";
	foreach($cc as $x) {
        $headers .= 'CC: '.$x . "\r\n";
    }
	$headers .= 'From: corporate@taxivaxi.com' . "\r\n" .
    'Reply-To: corporate@taxivaxi.com' . "\r\n" .
    'X-Mailer: PHP/' . phpversion();

	mail($to, $subject, $message, $headers,'-freturn@taxivaxi.com');
}

function attendanceMailBody()
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table>';
	$mail_body .= '<tr><td>Please mark your attendance for '.date("d M Y").'</td></tr>';
	$mail_body .= '<tr><td><a href="http://taxivaxi.com/attendance/">Link</a></td></tr>';
	$mail_body .= '</table>';
	return $mail_body;
}

$now = date('Y-m-d');
$day = date('w');

echo "\n";
if($day != '0') {
    echo date("Y-m-d H:i:s");
    
    $sql_main = mysqli_query($db, "SELECT * FROM employee_logins WHERE send_reminder='1' and id NOT IN (SELECT employee_id FROM attendance WHERE created_date='".$now."')");
    while($rlt_main = mysqli_fetch_array($sql_main, MYSQLI_ASSOC))
    {
        $username = $rlt_main['username'];
        echo $username;
        $mail_body = attendanceMailBody();
        sendEmail($username,"Attendance Reminder $now", $mail_body);
    }
}
echo "\n";


?>
