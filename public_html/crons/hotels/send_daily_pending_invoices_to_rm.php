
<?php
require_once('phpMailer/PHPMailer.php');
require_once('phpMailer/SMTP.php');
require_once('phpMailer/Exception.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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

    function sendEmail($email_id,$subject,$body,$from = "hotel@cotrav.co",$cc=NULL,$bcc=NULL,$file_path=NULL)
    {
        try {
		if(empty($from))
		$from='hotel@cotrav.co';
		$password= 'rtag eunr elus posc';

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

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
		$mail->addBCC('sonalimagar0110@gmail.com');
		if(!empty($file_path)){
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

function generatexlsxResponseForOpCorrection($user_name, $data) {
    $filename = "pending_invoices_{$user_name}_" . time() . ".csv";
    $save_path = '/home/taxivaxi/public_html/corporate/public_html/images/pending_invoices_doc/'.date(Y)."/".date(M)."/";

    if (!is_dir($save_path)) {
        mkdir($save_path, 0755, true);
    }

    $file_path = $save_path . $filename;

    $out = fopen($file_path, 'w');
    if (!$out) {
        error_log("Failed to open file for writing: $file_path");
        return false;
    }

    if (!empty($data)) {
        fputcsv($out, array_keys($data[0]), ',', '"');
    }

    foreach ($data as $row) {
        fputcsv($out, $row, ',', '"');
    }

    fclose($out);

    return $file_path; 
}


    function pendingInvoicesDetailsEmailBody($rm_name)
    {
            $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
                      
                      <tr>
                                <td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:14px;">
                              Dear '.$rm_name.'
                
                </td>
                </tr>
                        <tr><td>&nbsp;</td></tr>
                        <tr>
                                <td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:14px;">
                                Please find attached the updated Excel report containing all pending bill voucher.
                
                </td>
                </tr>
                        <tr><td>&nbsp;</td></tr>
                </table>

         <table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
                        <tr>
                                <td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:14px;">
                               Kindly review the report and take necessary follow-ups to clear the pending invoices at the earliest.
                </td>
                        </tr>
                      
                </table>
                <table border="0" cellspacing="0" width="100%">
                        <tr>
                                <td>&nbsp;</td>
                        </tr>
                </table>';
        
        	return $mail_body;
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
    
    function formatDateForCsv($datetime) {
        return date('d-m-Y h:i A', strtotime(str_replace('/', '-', $datetime)));
    }



    $sql_main = mysqli_query($db, "SELECT hb.id,hb.reference_no,hb.booking_date,hb.from_city,hb.city,hb.dep_datetime,hb.arrival_datetime,hb.portal_used,hi.is_vendor_gst_applicable,a.corporate_name `client_name`,u.user_name `spoc_name`,h.hotel_name,u.user_contact `spoc_contact`,ta.email `rm_email`,ta.username `rm_name`,hb.is_prepaid_booking,hi.paid_by_taxivaxi,h.hotel_contact,h.hotel_email,IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_done
            FROM hotel_bookings `hb`
            INNER JOIN admins `a` on hb.admin_id=a.id
            INNER JOIN users `u` ON hb.user_id=u.id
            INNER JOIN hotel_invoice `hi` ON hb.id = hi.booking_id
            INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids)
            INNER JOIN hotels `h` ON hb.hotel_id = h.id 
            LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id WHERE (hi.vendor_gst_bill_voucher IS NULL OR hi.vendor_gst_bill_voucher='') AND hi.paid_by_taxivaxi > 0 AND hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >='2025-04-01' AND hb.dep_datetime < NOW() AND hb.admin_id != 76 GROUP BY hi.id") ;
 
             $rm_wise_bookings = [];
                while($rlt_main = mysqli_fetch_array($sql_main, MYSQLI_ASSOC))
                {  
                    if($rlt_main['is_vendor_gst_applicable']=='1')
                    $is_vendor_gst_applicable='Yes';
                    else
                    $is_vendor_gst_applicable='No';
                    
                    if($rlt_main['is_prepaid_booking']=='1')
                    $is_prepaid_booking='Yes';
                    else
                    $is_prepaid_booking='No';
                    
                        $rm_email=$rlt_main['rm_email'];
                            $rm_wise_bookings[$rm_email]['rm_name'] = $rlt_main['rm_name'];
                            $rm_wise_bookings[$rm_email]['bookings'][] = [
                                    'Booking Id' => $rlt_main['reference_no'],
                                    'Company Name' => $rlt_main['client_name'],
                                    'Booking Date' => formatDateForCsv($rlt_main['booking_date']),
                                    'City' => $rlt_main['city'],
                                    'Hotel Name' => $rlt_main['hotel_name'],
                                    'Hotel Contact' => $rlt_main['hotel_contact'],
                                    'Hotel Email' => $rlt_main['hotel_email'],
                                    'Check In Date Time' =>formatDateForCsv($rlt_main['arrival_datetime']),
                                    'Check Out Date'    => formatDateForCsv($rlt_main['dep_datetime']),
                                    'SPOC Name' => $rlt_main['spoc_name'],
                                    'SPOC Contact' => $rlt_main['spoc_contact'] ,
                                    'Portal Used' => $rlt_main['portal_used'],
                                    'Vendor Gst Applicable' => $is_vendor_gst_applicable,
                                    'Is Prepaid Booking' => $is_prepaid_booking,
                                    'Total Payable Amount' => $rlt_main['paid_by_taxivaxi'],
                                    'Total Paid Amount' => $rlt_main['total_payment_done']
                                ];
                   
                        }
          
          foreach ($rm_wise_bookings as $rm_email => $data) {
           
            $rm_name = $data['rm_name'];
            $bookings = $data['bookings'];
        
            $file_path = generatexlsxResponseForOpCorrection($rm_name, $bookings);
       echo $file_path;
            $mail_body = pendingInvoicesDetailsEmailBody($rm_name); 

            sendEmail(
                 $rm_email,
                "Daily Report: Pending Hotel Bill Voucher Summary - " . date('d M Y'),
                $mail_body,
                $from = "hotel@cotrav.co",
                $cc = null,
                $bcc = null,
                $file_path
            );
            echo $rm_email;
        }

?>
