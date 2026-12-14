<?php

$CT_MAIL_HEADER = '<html><head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';

define("CT_MAIL_HEADER" , $CT_MAIL_HEADER);

function ctbusBookingCreatedToEmployee($booking_details, $oes, $oe_name,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">'.$oe_name.'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received your booking request.The booking is sent to your approving authority for approval.<br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the bus based on availability.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at:</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
							
						</table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctbusBookingCreatedToSPOC($booking_details, $oes,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">'.$booking_details['user_name'].'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received your bus booking request. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '
						
						
						
						<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the bus based on availability.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" > All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctbusBookingCreatedToApprover($booking_details,$approver, $oes,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Need Approval</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($approver === 'Approver 1')
								    $mail_body .= $booking_details['approver1_name'];
								else
								    $mail_body .= $booking_details['approver2_name'];
								$mail_body .= '
								</span></td>
							</tr>
							
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received a booking from your team. <br/>Kindly review the details below and decide whether to approve or reject the request.<br/><a style="text-decoration: none;" href="'.$email_content_details['site_login_link'].'">Please approve the booking from the portal.</a></span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the bus based on availability.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}


// Mail to employee and SPOC after approval
function ctbusBookingApproved($booking_details,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Approved</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
								$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your bus booking request has been approved by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Approved By:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$approved_by.'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking bus availability for you. We will send the bus details once your booking is confirmed.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at:</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctbusBookingApprovedSpoc($booking_details,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Approved</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
								$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the bus booking request from your team has been approved by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Approved By:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$approved_by.'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						    
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking bus availability for you. We will send the bus details once your booking is confirmed.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctbusBookingApprovedTrail($booking_details,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
    $mail_body .= '<html><head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600"><table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr><td>&nbsp;</td></tr>
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width=12%;height: auto;" width="12%" src="https://corporate.taxivaxi.com/image/bus_banner_icon.svg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Approved</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
								$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the bus booking request from your team has been approved by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Approved By:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$approved_by.'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						    
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking bus availability for you. We will send the bus details once your booking is confirmed.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%" bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr><td>&nbsp;</td></tr>
			<tr>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td>
			</tr>
			<tr>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" >
					<a href="'.$email_content_details['site_link'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" >
						<img src="'.$email_content_details['icon'].'" width="150px">';
						 if($email_content_details['admin_id'] === '76' || $email_content_details['admin_id'] === '0')
    							$mail_body .= '<br><span>Corporate Travel Simplified</span>';
                        $mail_body .= '
    				</a>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" >
				<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>
				The App
				</td>
				<td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" >
					<a href="'.$email_content_details['app_link'].'" target="blank" >
						<img src="https://corporate.taxivaxi.com/image/google-play-store.png">
					</a>
				</td>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td>
				<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" >
					<a href="'.$email_content_details['apple_app_link'].'" target="blank" >
					<img src="https://corporate.taxivaxi.com/image/apple-app-store.png">
					</a>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%"bgcolor="'.$email_content_details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="235">&nbsp;</td>
				

                <td style="padding:0 6px;">
                    <a href="'.$email_content_details['facebook_link'].'" target="_blank"
                       style="color:#6C4DFF;text-decoration:none;font-size:24px;">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                </td>
                
                <td style="padding-left:6px;">
    				<a href="' . $email_content_details['instagram_link'] . '" target="_blank" style="text-decoration:none;bgcolor=#000;color:#000;">
    				<img src="https://corporate.taxivaxi.com/image/Social_Media-01.svg" width="28" height="28" style="display:block;border:0;width:28px;height:28px;">
    				</a>
    			</td>
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['facebook_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/Social_Media-03.svg" width="28" height="28" style="display:block;border:0;width:28px;height:28px;">
    				</a>
    			</td>
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['twitter_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/Social_Media-02.svg" width="28" height="28" style="display:block;border:0;width:28px;height:28px;">
    				</a>
    			</td>
    			
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['instagram_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/Social_Media-05.svg" width="28" height="28" style="display:block;border:0;width:28px;height:28px;">
    				</a>
    			</td>

				<td width="235" ></td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="5%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;font-size:12px;" >
					<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Customer Care: </span>
					'.$email_content_details['support_contact_no'].'
				</td>
				<td width="2%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:12px;" valign="top" >
					<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Email: </span>
					<a href="mailto:'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;color:#000;" >'.$email_content_details['support_email'].'</a>
				</td>
			</tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;line-height:26px;" >
				<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">';
				if($email_content_details['admin_id'] === '76' || $email_content_details['admin_id'] === '0')
    							$mail_body .= 'Our Offices: </span>Delhi | Gurugram | Pune';
                        $mail_body .= '</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		</td>
		<td></td>
		</tr>
		</table>
		</body>
		</html>';
	return $mail_body;
}

function ctbusBookingAssigned_NewSpoc($booking_details, $user_details, $oes, $to,$oe_name ='',$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Confirmation</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
							$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								
								if($to == 'spoc')
									$mail_body .= 'This is to inform you that your bus booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that your bus booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';
									
								$mail_body .= '</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>									<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['boarding_point'])
								    $mail_body .= $booking_details['boarding_point'];
								else 
								    $mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Bus Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime_taxivaxi'])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point_taxivaxi'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_allocated'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Ticket Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ticket_number'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">PNR Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pnr_number'].'</td>
							</tr>
						</table>
						
						
						';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['seat_no'].'</td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td>
							</tr>
						</table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="10%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	
	return $mail_body;
}

function ctbusBookingAssigned_NewEmployee($booking_details, $user_details, $oes, $to,$oe_name ='',$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Confirmation</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
							$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								
								if($to == 'spoc')
									$mail_body .= 'This is to inform you that your bus booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that your bus booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';
									
								$mail_body .= '</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>									<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['boarding_point'])
								    $mail_body .= $booking_details['boarding_point'];
								else 
								    $mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Bus Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime_taxivaxi'])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point_taxivaxi'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_allocated'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Ticket Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ticket_number'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">PNR Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pnr_number'].'</td>
							</tr>
						</table>
						
						
						';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['seat_no'].'</td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td>
							</tr>
						</table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="10%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	
	return $mail_body;
}

function ctbusBookingRejected($booking_details, $oes,$people_name,$rejected_by,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Rejected</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">'.$people_name.'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the bus booking request has been rejected by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'spoc')
    									$mail_body .= 'Cancelled By:';
    								else
    								    $mail_body .= 'Rejected By:';
    							    $mail_body .= '</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'spoc')
    									$mail_body .= 'SPOC';
    								else
    								    $mail_body .= $rejected_by;
    							    $mail_body .= '
								</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason of Rejection:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'Vendor')
    									$mail_body .= $booking_details['taxivaxi_comment'];
    								else if($rejected_by === 'spoc')
    									$mail_body .= $booking_details['spoc_cancel_reason'];
    								else
    								    $mail_body .= $booking_details['auth_reject_reason'];
    							    $mail_body .= '
    							</td>
							</tr>
						</table>
						
						';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .='

    						<table border="0" cellspacing="0" width="100%"	 >
    							<tr>
    								<td>&nbsp;</td>
    							</tr>
    						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at:</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctbusBookingRejectedSpoc($booking_details, $oes,$people_name,$rejected_by,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['bus_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Booking Rejected</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">'.$people_name.'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the bus booking request from your team has been rejected by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'spoc')
    									$mail_body .= 'Cancelled By:';
    								else
    								    $mail_body .= 'Rejected By:';
    							    $mail_body .= '</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'spoc')
    									$mail_body .= 'SPOC';
    								else
    								    $mail_body .= $rejected_by;
    							    $mail_body .= '
								</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason of Rejection:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'Vendor')
    									$mail_body .= $booking_details['taxivaxi_comment'];
    								else if($rejected_by === 'spoc')
    									$mail_body .= $booking_details['spoc_cancel_reason'];
    								else
    								    $mail_body .= $booking_details['auth_reject_reason'];
    							    $mail_body .= '
    							 </td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .='<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function footer($details){
	$footer_data = '<table border="0" cellspacing="0" width="100%" bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr><td>&nbsp;</td></tr>
			<tr>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td>
			</tr>
			<tr>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" >
					<a href="'.$details['site_link'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" >
						<img src="'.$details['icon'].'" width="150px">';
						 if($details['admin_id'] === '76' || $details['admin_id'] === '0')
    							$footer_data .= '<br><span>Corporate Travel Simplified</span>';
                        $footer_data .= '
    				</a>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" >
				<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>
				The App
				</td>
				<td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" >
					<a href="'.$details['app_link'].'" target="blank" >
						<img src="https://corporate.taxivaxi.com/image/google-play-store.png">
					</a>
				</td>
				<td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td>
				<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" >
					<a href="'.$details['apple_app_link'].'" target="blank" >
					<img src="https://corporate.taxivaxi.com/image/apple-app-store.png">
					</a>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%"bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="235">&nbsp;</td>
				<td>
					<a href="'.$details['facebook_link'].'" target="_blank">
						<img src="'.$details['facebook_icon'].'">
					</a>
				</td>
				<td>
					<a href="'.$details['twitter_link'].'" target="_blank">
						<img src="'.$details['twitter_icon'].'">
					</a>
				</td>
				<td>
					<a href="'.$details['instagram_link'].'" target="_blank">
						<img src="'.$details['instagram_icon'].'">
					</a>
				</td>


				<td>
					<a href="'.$details['pinterest_link'].'" target="_blank">
						<img src="'.$details['pinterest_icon'].'">
					</a>
				</td>


				<td>
					<a href="mailto:'.$details['support_email'].'" target="_blank">
						<img src="'.$details['mail_icon'].'">
					</a>
				</td>
				<td>
					<a href="'.$details['youtube_link'].'" target="_blank">
						<img src="'.$details['youtube_icon'].'">
					</a>
				</td>

				<td width="235" ></td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="5%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;font-size:12px;" >
					<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Customer Care: </span>
					'.$details['support_contact_no'].'
				</td>
				<td width="2%" >&nbsp;</td><td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:12px;" valign="top" >
					<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Email: </span>
					<a href="mailto:'.$details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;color:#000;" >'.$details['support_email'].'</a>
				</td>
			</tr>
		</table>
		<table border="0" cellspacing="0" width="100%" bgcolor="'.$details['footer_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
			<tr>
				<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;line-height:26px;" >
				<span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">';
				if($details['admin_id'] === '76' || $details['admin_id'] === '0')
    							$footer_data .= 'Our Offices: </span>Delhi | Gurugram | Pune';
                        $footer_data .= '</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
		</table>
		</td>
		<td></td>
		</tr>
		</table>
		</body>
		</html>';
	return $footer_data;
	
// 	        <tr>
// 				<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;;line-height:30px;color:#a9a9a9;" >
// 					<a href="'.$details['privacy_policy'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Privacy Policy</a> | <a href="'.$details['about_us'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >About Us</a> | <a href="'.$details['press'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Press</a> | <a href="'.$details['contact_us'].'" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Contact Us</a>
// 				</td>
// 			</tr>
}

/** Image-free footer used only by Bus Booking Approved emails. */
function ctBusApprovedDocumentHeader()
{
	return '<!doctype html><html><head><meta charset="UTF-8"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light"><style>:root{color-scheme:light only;}html,body{margin:0!important;padding:0!important;background:#ffffff!important;}body,table,td{font-family:Trebuchet MS,Helvetica,sans-serif;} .ct-light{background:#ffffff!important;color:#222222!important;}</style></head><body bgcolor="#ffffff" style="margin:0;padding:0;background-color:#ffffff;color:#222222;"><table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="#ffffff" style="width:100%;background-color:#ffffff;"><tr><td align="center" bgcolor="#ffffff"><table role="presentation" border="0" cellpadding="0" cellspacing="0" width="600" bgcolor="#ffffff" class="ct-light" style="width:600px;max-width:100%;background-color:#ffffff;color:#222222;"><tr><td bgcolor="#ffffff" class="ct-light" style="background-color:#ffffff;color:#222222;">';
}

function ctBusApprovedHeader($booking_id, $email_content_details)
{
	$color = isset($email_content_details['header_color_code'])
		? trim($email_content_details['header_color_code'])
		: '';
	if (preg_match('/^[0-9a-fA-F]{6}$/', $color)) {
		$color = '#' . $color;
	}
	if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
		$color = '#6C4DFF';
	}
	$bus_icon = 'https://corporate.taxivaxi.com/api/bus/approvedMailAsset?v=18'
		. '&amp;mode=busicon'
		. '&amp;format=png'
		. '&amp;color=' . rawurlencode(ltrim($color, '#'));
	$image_html = '<img src="'.$bus_icon.'" width="100" height="100" alt="Bus" style="display:block;width:100px;height:100px;margin:0 auto;border:0;outline:none;text-decoration:none;">';

	return '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="'.$color.'" style="width:100%;background-color:'.$color.';font-family:Trebuchet MS,Helvetica,sans-serif;">
		<tr><td align="center" bgcolor="'.$color.'" style="padding:22px 0 10px;">'.$image_html.'</td></tr>
		<tr><td align="center" bgcolor="'.$color.'" style="padding:4px 12px 0;color:#ffffff;font-size:25px;line-height:32px;font-weight:bold;">Bus Booking Approved</td></tr>
		<tr><td align="center" bgcolor="'.$color.'" style="padding:16px 12px 50px;color:#ffffff;font-size:14px;line-height:20px;font-weight:bold;">Booking ID: '.htmlspecialchars((string) $booking_id, ENT_QUOTES, 'UTF-8').'</td></tr>
	</table>';
}

function ctBusApprovedFooter($details)
{
	$color = isset($details['header_color_code']) ? trim($details['header_color_code']) : '';
	if (preg_match('/^[0-9a-fA-F]{6}$/', $color)) {
		$color = '#' . $color;
	}
	if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
		$color = '#6C4DFF';
	}
	$footer_color = isset($details['footer_color_code']) ? trim($details['footer_color_code']) : '';
	if (preg_match('/^[0-9a-fA-F]{6}$/', $footer_color)) {
		$footer_color = '#' . $footer_color;
	}
	if (!preg_match('/^#[0-9a-fA-F]{6}$/', $footer_color)) {
		$footer_color = '#ffffff';
	}
	$company = !empty($details['company_name']) ? htmlspecialchars($details['company_name'], ENT_QUOTES, 'UTF-8') : 'CoTrav';
	$site = !empty($details['site_link']) ? htmlspecialchars($details['site_link'], ENT_QUOTES, 'UTF-8') : '#';
	$support_email = !empty($details['support_email']) ? htmlspecialchars($details['support_email'], ENT_QUOTES, 'UTF-8') : '';
	$support_phone = !empty($details['support_contact_no']) ? htmlspecialchars($details['support_contact_no'], ENT_QUOTES, 'UTF-8') : '';
	$logo = !empty($details['icon']) ? htmlspecialchars($details['icon'], ENT_QUOTES, 'UTF-8') : '';
	$app_link = !empty($details['app_link']) ? htmlspecialchars($details['app_link'], ENT_QUOTES, 'UTF-8') : '#';
	$apple_app_link = !empty($details['apple_app_link']) ? htmlspecialchars($details['apple_app_link'], ENT_QUOTES, 'UTF-8') : '#';
	$links = array(
		array('key' => 'facebook_link', 'label' => 'FACEBOOK', 'title' => 'Facebook'),
		array('key' => 'twitter_link', 'label' => 'TWITTER', 'title' => 'Twitter'),
		array('key' => 'instagram_link', 'label' => 'INSTAGRAM', 'title' => 'Instagram'),
		array('key' => 'pinterest_link', 'label' => 'PINTEREST', 'title' => 'Pinterest')
	);
	$social = '';
	foreach ($links as $item) {
		if (empty($details[$item['key']])) continue;
		$url = htmlspecialchars($details[$item['key']], ENT_QUOTES, 'UTF-8');
		$iconBase = 'https://corporate.taxivaxi.com/api/bus/approvedMailAsset?v=13&amp;mode=social&amp;color=' . rawurlencode(ltrim($color, '#')) . '&amp;label=' . rawurlencode($item['label']);
		$iconPng = $iconBase . '&amp;format=png';
		$social .= '<td width="34" align="center" style="padding:0 1px;"><a href="'.$url.'" title="'.$item['title'].'" target="_blank" style="text-decoration:none;"><img src="'.$iconPng.'" width="30" height="30" alt="'.$item['title'].'" style="display:block;width:30px;height:30px;border:0;"></a></td>';
	}
	if ($support_email !== '') {
		$iconBase = 'https://corporate.taxivaxi.com/api/bus/approvedMailAsset?v=13&amp;mode=social&amp;color=' . rawurlencode(ltrim($color, '#')) . '&amp;label=MAIL';
		$iconPng = $iconBase . '&amp;format=png';
		$social .= '<td width="34" align="center" style="padding:0 1px;"><a href="mailto:'.$support_email.'" title="Email" style="text-decoration:none;"><img src="'.$iconPng.'" width="30" height="30" alt="Email" style="display:block;width:30px;height:30px;border:0;"></a></td>';
	}
	if (!empty($details['youtube_link'])) {
		$youtube_url = htmlspecialchars($details['youtube_link'], ENT_QUOTES, 'UTF-8');
		$youtube_base = 'https://corporate.taxivaxi.com/api/bus/approvedMailAsset?v=13&amp;mode=social&amp;color=' . rawurlencode(ltrim($color, '#')) . '&amp;label=YOUTUBE';
		$social .= '<td width="34" align="center" style="padding:0 1px;"><a href="'.$youtube_url.'" title="YouTube" target="_blank" style="text-decoration:none;"><img src="'.$youtube_base.'&amp;format=png" width="30" height="30" alt="YouTube" style="display:block;width:30px;height:30px;border:0;"></a></td>';
	}
	$logo_html = $logo !== ''
		? '<img src="'.$logo.'" width="150" alt="'.$company.'" style="display:block;width:150px;max-width:100%;height:auto;border:0;">'
		: '<span style="color:'.$color.';font-size:24px;font-weight:bold;">'.$company.'</span>';
	$tagline = (isset($details['admin_id']) && ($details['admin_id'] === '76' || $details['admin_id'] === '0'))
		? '<tr><td align="center" style="padding-top:5px;font-size:12px;color:#111111;">Corporate Travel Simplified</td></tr>' : '';
	$offices = (isset($details['admin_id']) && ($details['admin_id'] === '76' || $details['admin_id'] === '0'))
		? '<tr><td align="center" style="padding:10px 10px 22px;font-size:12px;color:#111111;"><strong>Our Offices:</strong> Delhi&nbsp; | &nbsp;Gurugram&nbsp; | &nbsp;Pune</td></tr>' : '';

	return '<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="'.$footer_color.'" style="width:100%;background-color:'.$footer_color.';font-family:Trebuchet MS,Helvetica,sans-serif;color:#111111;">
		<tr><td height="24">&nbsp;</td></tr>
		<tr><td align="center" style="font-size:13px;color:#111111;">Best Regards,</td></tr>
		<tr><td align="center" style="padding:7px 10px 0;"><a href="'.$site.'" target="_blank" style="text-decoration:none;">'.$logo_html.'</a></td></tr>
		'.$tagline.'
		<tr><td align="center" style="padding:18px 10px 14px;"><table role="presentation" border="0" cellpadding="0" cellspacing="0"><tr><td align="right" style="padding-right:8px;font-size:15px;line-height:16px;font-weight:bold;text-transform:uppercase;">Download<br>The App</td><td style="padding-right:8px;"><a href="'.$app_link.'" target="_blank"><img src="https://corporate.taxivaxi.com/image/google-play-store.png" alt="Google Play" style="display:block;border:0;"></a></td><td width="2" bgcolor="#111111" style="width:2px;background:#111111;font-size:1px;">&nbsp;</td><td style="padding-left:8px;"><a href="'.$apple_app_link.'" target="_blank"><img src="https://corporate.taxivaxi.com/image/apple-app-store.png" alt="App Store" style="display:block;border:0;"></a></td></tr></table></td></tr>
		<tr><td align="center" style="padding:8px 10px 14px;"><table role="presentation" border="0" cellpadding="0" cellspacing="0"><tr>'.$social.'</tr></table></td></tr>
		<tr><td align="center" style="padding:4px 10px;font-size:12px;color:#111111;"><strong>Customer Care:</strong> '.$support_phone.'&nbsp;&nbsp;&nbsp;&nbsp;<strong>Email:</strong> <a href="mailto:'.$support_email.'" style="color:#111111;text-decoration:none;">'.$support_email.'</a></td></tr>
		'.$offices.'
	</table></td></tr></table></td></tr></table></body></html>';
}

// Mail to employee and SPOC after approval
function ctbusBookingApprovedtwo($booking_details,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
	$footer = ctBusApprovedFooter($email_content_details);
	$mail_body = ctBusApprovedDocumentHeader();
	$mail_body .= ctBusApprovedHeader($booking_details['booking_id'], $email_content_details).'
						<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="#ffffff" style="width:100%;background-color:#ffffff;color:#222222;font-family:Trebuchet MS,Helvetica,sans-serif;">
							<tr>
								<td bgcolor="#ffffff" style="background-color:#ffffff;color:#222222;">
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $oe_name;
								$mail_body .= '</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your bus booking request has been approved by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Approved By:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$approved_by.'</td>
							</tr>
						</table>';
						
						if($booking_details['assessment_code'] != '' || $booking_details['assessment_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assessment_code'].'</td>
    							</tr>
    						</table>';
						
						}
						
						$mail_body .= '
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['billing_entity'])
									$mail_body .= $booking_details['billing_entity'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Remarks:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($booking_details['reason_of_booking'])
									$mail_body .= $booking_details['reason_of_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';
						}
						
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						
						
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
									<td width="35%"><hr></td>
								</tr>
							</table>';
						
						foreach($oes as $oe)
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
						$mail_body.= '
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking bus availability for you. We will send the bus details once your booking is confirmed.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at:</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['bus_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['bus_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['bus_support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >All buses are operated by third-party providers, and Vendor is not responsible for any baggage left behind in the vehicle.</li></ul></td>
							</tr>
						
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= '</td></tr></table>';
	$mail_body .= $footer;
	return $mail_body;
}

function busCancellationRequestToBusTeam($booking_details, $people, $requester, $reason, $request_id, $email_content_details = array())
{
    $footer = footer($email_content_details);
    $header_color = isset($email_content_details['header_color_code']) && $email_content_details['header_color_code'] != '' ? $email_content_details['header_color_code'] : '#7657f4';
    $bus_icon = isset($email_content_details['bus_icon']) ? $email_content_details['bus_icon'] : '';
    $request_time = !empty($booking_details['cancel_request_time']) ? date('d M Y | H:i', strtotime($booking_details['cancel_request_time'])) : date('d M Y | H:i');
    $journey_time = !empty($booking_details['pickup_datetime_taxivaxi']) ? date('d M Y | H:i', strtotime($booking_details['pickup_datetime_taxivaxi'])) : (!empty($booking_details['date_of_journey']) ? date('d M Y | H:i', strtotime($booking_details['date_of_journey'])) : 'NA');
    $passenger_name = isset($people['people_name']) && $people['people_name'] != '' ? $people['people_name'] : 'NA';
    $requester_name = isset($requester['name']) && $requester['name'] != '' ? $requester['name'] : 'Team';
    $reason = $reason != '' ? $reason : 'NA';

    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$header_color.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
                        <tr>
                            <td width="auto" align="center" >
                                '.($bus_icon != '' ? '<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$bus_icon.'" />' : '').'
                            </td>
                        </tr>
                        <tr>
                            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Bus Cancellation Request</td>
                        </tr>
                        <tr>
                            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
                        </tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                        <tr><td>&nbsp;</td></tr>
                        <tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$header_color.';font-weight:bold;">Team</span></td></tr>
                        <tr><td>&nbsp;</td></tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                        <tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that a bus cancellation request has been raised.</td></tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                        <tr>
                            <td width="35%"><hr></td>
                            <td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$header_color.';font-weight:bold;font-size:16px;text-transform:uppercase;">Request Details</td>
                            <td width="35%"><hr></td>
                        </tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">
                        <tr><td width="10%">&nbsp;</td><td width="34%" valign="top"><strong>Requested By:</strong></td><td width="10%">&nbsp;</td><td>'.$requester_name.'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Request Time:</strong></td><td>&nbsp;</td><td>'.$request_time.'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Reason:</strong></td><td>&nbsp;</td><td>'.$reason.'</td></tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                        <tr>
                            <td width="35%"><hr></td>
                            <td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$header_color.';font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
                            <td width="35%"><hr></td>
                        </tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">
                        <tr><td width="10%">&nbsp;</td><td width="34%" valign="top"><strong>Booking ID:</strong></td><td width="10%">&nbsp;</td><td>'.$booking_details['reference_no'].'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Company Name:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['corporate_name']) ? $booking_details['corporate_name'] : 'NA').'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Passenger:</strong></td><td>&nbsp;</td><td>'.$passenger_name.'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>From:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['pickup_city']) ? $booking_details['pickup_city'] : 'NA').'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>To:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['drop_city']) ? $booking_details['drop_city'] : 'NA').'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Journey:</strong></td><td>&nbsp;</td><td>'.$journey_time.'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Bus:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['preferred_bus']) && $booking_details['preferred_bus'] != '' ? $booking_details['preferred_bus'] : 'NA').'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>Bus Type:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['bus_type_allocated']) && $booking_details['bus_type_allocated'] != '' ? $booking_details['bus_type_allocated'] : (isset($booking_details['bus_type_priority_1']) ? $booking_details['bus_type_priority_1'] : 'NA')).'</td></tr>
                        <tr><td>&nbsp;</td><td valign="top"><strong>No. Of Seats:</strong></td><td>&nbsp;</td><td>'.(isset($booking_details['no_of_seats']) ? $booking_details['no_of_seats'] : 'NA').'</td></tr>
                    </table>
                    <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>
                    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
                        <tr><td align="center">Please process this request as per cancellation policy.</td></tr>
                    </table>';
    $mail_body .= $footer;
    return $mail_body;
}

function busReassignRequestToApprover($booking_details, $requester, $reason, $request_id, $email_content_details = array())
{
    $escape = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    };
    $value = function ($array, $key, $default = 'NA') use ($escape) {
        return isset($array[$key]) && trim((string)$array[$key]) !== '' ? $escape($array[$key]) : $default;
    };
    $formatDate = function ($value) use ($escape) {
        if (empty($value) || strtotime($value) === false) {
            return 'NA';
        }
        return $escape(date('d M Y | H:i', strtotime($value)));
    };

    if (!is_array($email_content_details)) {
        $email_content_details = array();
    }
    $email_content_details = array_merge(array(
        'header_color_code' => '#2f94c9',
        'footer_color_code' => '#f5f5f5',
        'support_contact_no' => '',
        'support_email' => 'bus-train@cotrav.co',
        'admin_id' => '0',
    ), $email_content_details);

    $row = function ($label, $value) {
        return '<tr>
            <td width="10%">&nbsp;</td>
            <td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;line-height:24px;">'.$label.':</td>
            <td width="46%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;line-height:24px;">'.$value.'</td>
            <td width="10%">&nbsp;</td>
        </tr>';
    };
    $section = function ($title) use ($email_content_details) {
        return '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
            <tr>
                <td width="32%"><hr></td>
                <td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">'.$title.'</td>
                <td width="32%"><hr></td>
            </tr>
        </table>
        <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    };

    $requester_name = isset($requester['name']) && trim($requester['name']) !== '' ? $escape($requester['name']) : 'Team';
    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;padding-top:35px;">Bus Reassign Approval Request</td>
        </tr>
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:35px;">Booking ID: '.$value($booking_details, 'reference_no').'</td>
        </tr>
    </table>
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr><td>&nbsp;</td></tr>
        <tr>
            <td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">Pramod Sir</span></td>
        </tr>
        <tr><td>&nbsp;</td></tr>
    </table>
    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr>
            <td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">A bus booking reassign approval request has been raised. Please approve or reject it from the bus reassign request page.</td>
        </tr>
    </table>
    <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';

    $mail_body .= $section('Request Details');
    $mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">';
 
    $mail_body .= $row('Requested By', $requester_name);
    $mail_body .= $row('Request Time', date('d M Y | H:i'));
    $mail_body .= $row('Reason', $reason !== '' ? nl2br($escape($reason)) : 'NA');
    $supporting_document = isset($booking_details['reassign_supporting_document']) ? trim((string)$booking_details['reassign_supporting_document']) : '';
    $mail_body .= $row('Supporting Document', $supporting_document !== '' ? '<a href="'.$escape($supporting_document).'" target="_blank">Click to Open</a>' : 'NA');
    $mail_body .= $row('Fields to Update', $value($booking_details, 'reassign_update_fields_label'));
    $mail_body .= '</table><table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';

    $mail_body .= $section('Booking Details');
    $mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">';
    $mail_body .= $row('Booking ID', $value($booking_details, 'reference_no'));
    $mail_body .= $row('Company Name', $value($booking_details, 'corporate_name'));
    $mail_body .= $row('Passenger Details', isset($booking_details['passenger_details']) && trim((string)$booking_details['passenger_details']) !== '' ? $booking_details['passenger_details'] : 'NA');
    $mail_body .= $row('From City', $value($booking_details, 'pickup_city'));
    $mail_body .= $row('To City', $value($booking_details, 'drop_city'));
    $mail_body .= $row('Journey Date', $formatDate(isset($booking_details['date_of_journey']) ? $booking_details['date_of_journey'] : ''));
    $mail_body .= $row('Boarding Point', isset($booking_details['boarding_point_taxivaxi']) && trim((string)$booking_details['boarding_point_taxivaxi']) !== '' ? $value($booking_details, 'boarding_point_taxivaxi') : $value($booking_details, 'boarding_point'));
    $mail_body .= $row('Operator', $value($booking_details, 'operator_name'));
    $mail_body .= $row('Bus Type', isset($booking_details['bus_type_allocated']) && trim((string)$booking_details['bus_type_allocated']) !== '' ? $value($booking_details, 'bus_type_allocated') : $value($booking_details, 'bus_type_priority_1'));
    $mail_body .= $row('No. Of Seats', $value($booking_details, 'no_of_seats'));
    $mail_body .= '</table>';

    $mail_body .= '<table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    $mail_body .= footer($email_content_details);

    return $mail_body;
}

function busReassignRequestRejected($details, $rejection_reason, $request_id, $email_content_details = array())
{
    $escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
    $value = function ($key, $default = 'NA') use ($details, $escape) {
        return isset($details[$key]) && trim((string)$details[$key]) !== '' ? $escape($details[$key]) : $default;
    };
    $row = function ($label, $value) {
        return '<tr><td width="10%">&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-weight:bold;line-height:24px;">'.$label.':</td><td width="46%" valign="top" style="font-family:Trebuchet MS,Helvetica,sans-serif;line-height:24px;">'.$value.'</td><td width="10%">&nbsp;</td></tr>';
    };
    if (!is_array($email_content_details)) { $email_content_details = array(); }
    $email_content_details = array_merge(array(
        'header_color_code' => '#2f94c9', 'footer_color_code' => '#f5f5f5',
        'support_contact_no' => '', 'support_email' => 'bus-train@cotrav.co', 'admin_id' => '0'
    ), $email_content_details);

    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$escape($email_content_details['header_color_code']).'" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">'
        . '<tr><td align="center" style="color:#fff;font-size:20px;font-weight:bold;padding-top:35px;">Bus Reassign Request Rejected</td></tr>'
        . '<tr><td align="center" style="color:#fff;font-weight:bold;padding-top:10px;padding-bottom:35px;">Booking ID: '.$value('reference_no').'</td></tr></table>'
        . '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">'
        . '<tr><td>&nbsp;</td></tr><tr><td align="center">Dear <strong>'.$value('requested_by_name', 'Team').'</strong>,</td></tr>'
        . '<tr><td>&nbsp;</td></tr><tr><td align="center">Your bus booking reassign request has been rejected.</td></tr><tr><td>&nbsp;</td></tr></table>'
        . '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">';
    $mail_body .= $row('Booking ID', $value('reference_no'));
    $mail_body .= $row('Company Name', $value('corporate_name'));
    $mail_body .= $row('From City', $value('pickup_city'));
    $mail_body .= $row('To City', $value('drop_city'));
    $mail_body .= $row('Operator', $value('operator_name'));
    $mail_body .= $row('Rejected By', $value('rejected_by_name'));
    $mail_body .= $row('Rejection Reason', nl2br($escape($rejection_reason)));
    $mail_body .= '</table><table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    $mail_body .= footer($email_content_details);
    return $mail_body;
}
?>