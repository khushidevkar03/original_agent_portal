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
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">Sir/Ma\'am</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received a booking from your team. <br/>Kindly review the details below and decide whether to approve or reject the request.<br/><a style="text-decoration: none;" href="'.$email_content_details['site_login_link'].'" >Please approve the booking from the portal.</a></span></td>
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


?>