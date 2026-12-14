<?php

$CT_MAIL_HEADER = '<html><head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';

define("CT_MAIL_HEADER" , $CT_MAIL_HEADER);

function cthotelBookingCreatedToEmployee($booking_details, $oes, $oe_name,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received your booking request.<br/> The details of your booking are mentioned below:</span></td>
							</tr>

						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
							<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_text_1'].'</span></td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>

						';	
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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


						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the hotel based on availability. </td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['hotel_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received your hotel booking request. <br/> The details of your booking are mentioned below:</span></td>
							</tr>

						</table>

						<table border="0" cellspacing="0" width="100%">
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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
						</table>';
						
                    }

    					$mail_body .= '	<table border="0" cellspacing="0" width="100%" >
    							<tr>
    								<td>&nbsp;</td>
    							</tr>
    						</table>';
    
    					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the hotel based on availability. </td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['hotel_support_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function cthotelBookingCreatedToApprover($booking_details,$approver, $oes,$email_content_details, $is_after_auth1_approval = false)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
    $approval_heading = $is_after_auth1_approval ? 'Hotel Booking Need Approval' : 'Hotel Booking Need Approval';
    $approval_message = $is_after_auth1_approval
        ? 'This is to inform you that approver 1 has approved a hotel booking request from your team, and it is now in your approval bucket.  <br/>Kindly review the details below and decide whether to give final approval or reject the request.<br/><a style="text-decoration: none;" href="'.$email_content_details['site_login_link'].'" >Please approve the booking from the portal.</a></span>'
        : 'This is to inform you that we have received a hotel booking request from your team.  <br/>Kindly review the details below and decide whether to approve or reject the request.<br/><a style="text-decoration: none;" href="'.$email_content_details['site_login_link'].'" >Please approve the booking from the portal.</a></span>';
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">'.$approval_heading.'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$approval_message.'</td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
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
						</table>';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note, once the request is approved, the Vendor will proceed with booking the hotel based on availability.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function cthotelBookingApproved($booking_details, $approved_by,$oes, $to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Approved</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your hotel booking request has been approved by your approving authority.  <br/>The details of your booking are mentioned below:</span></td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>';
						
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact:</td>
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
						';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking hotel availability for you. We will send the hotel details once your booking is confirmed.</td>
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

						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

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

function cthotelBookingApprovedSpoc($booking_details,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Approved</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the hotel booking request from your team has been approved by the approving authority.<br/>The details of your booking are mentioned below:</span></td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>';

						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact:</td>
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
						</table>';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The Vendor is checking hotel availability for you. We will send the hotel details once your booking is confirmed.</td>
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

						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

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

function cthotelBookingRejected($booking_details, $oes, $rejected_by,$to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Rejected By '.$rejected_by.'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your hotel booking request has been rejected by';
								if($rejected_by === 'Vendor')
									$mail_body .= " Vendor";
								else
									$mail_body .= ' your approving authority';
								
								$mail_body .= '<br/>The details of your booking are mentioned below:</span></td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason for Rejection:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'Vendor')
    									$mail_body .= $booking_details['taxivaxi_reject_reason'];
    								else if($rejected_by === 'spoc')
    									$mail_body .= $booking_details['spoc_cancel_reason'];
    								else
    								    $mail_body .= $booking_details['auth_reject_reason'];
    								$mail_body .= '
    							</td>
							</tr>
						</table>';
						
						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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
						</table>';
    						
                        }

    					$mail_body .= '

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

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

function cthotelBookingRejectedSpoc($booking_details, $oes, $rejected_by,$to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Rejected By '.$rejected_by.'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the hotel booking request from your team has been rejected by';
								
								if($rejected_by === 'Vendor')
									$mail_body .= " Vendor . ";
								else
									$mail_body .= ' your approving authority. ';
								
								$mail_body .= '<br/>The details of your booking are mentioned below:</span></td>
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
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason for Rejection:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								    if($rejected_by === 'Vendor')
    									$mail_body .= $booking_details['taxivaxi_reject_reason'];
    								else if($rejected_by === 'spoc')
    									$mail_body .= $booking_details['spoc_cancel_reason'];
    								else
    								    $mail_body .= $booking_details['auth_reject_reason'];
    								$mail_body .= '
    							</td>
							</tr>
						</table>';

						if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){
						
						$mail_body .= '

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
						</table>';
    						
                        }

    					$mail_body .= '

						<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note: This email is not monitored, and replies will not be received. For any queries, feel free to contact us at:</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td></tr></table>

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

function cthotelBookingAssignedSpoc($booking_details, $oes, $to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Confirmation</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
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
									$mail_body .= 'This is to inform you that your hotel booking request has been confirmed by Vendor.<br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that your hotel booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';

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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
							</tr>
						</table>';
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Hotel Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Address:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel_address'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Contact: </td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['hotel_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_room_type'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Is AC Room:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['is_ac_room'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Voucher Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['voucher_number'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['user_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['user_email'].'</a></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%">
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td>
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
						</table>';
	$mail_body .= $footer;

	return $mail_body;
}

function cthotelBookingAssignedEmployee($booking_details, $oes, $to, $oe_name = '',$email_content_details)
{
    $phone_number = !empty(trim($booking_details['taxivaxi_rm_numbers']))
    ? $booking_details['taxivaxi_rm_numbers']
    : $email_content_details['hotel_support_number'];
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Confirmation</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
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
									$mail_body .= 'This is to inform you that your hotel booking request has been confirmed by Vendor.<br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that your hotel booking request has been confirmed by Vendor. <br/>The details of your booking are mentioned below:';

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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
							</tr>
						</table>';
						
						if($booking_details['ass_code'] != '' || $booking_details['ass_code'] != null){
    						
    						$mail_body .= '
    						
    						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
    							<tr>
    								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Project Code:</td>
    								<td width="10%">&nbsp;</td>
    								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ass_code'].'</td>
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
								if($booking_details['reason_booking'])
									$mail_body .= $booking_details['reason_booking'];
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_occupancy'].'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Hotel Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Address:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel_address'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Contact: </td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['hotel_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_room_type'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Is AC Room:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['is_ac_room'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Voucher Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['voucher_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						';

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%">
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$phone_number.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td>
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
						</table>';
	$mail_body .= $footer;

	return $mail_body;
}

function ctpaymentRequest($booking_details, $payment_records, $current_payment_record,$email_content_details)
{
	$seller_voucher = $booking_details['seller_voucher'];
	$hotel_voucher = $booking_details['hotel_voucher'];
	if($seller_voucher == '')
		$seller_voucher = "<strong style='color: red'>Not Uploaded</strong>";
	else
		$seller_voucher = "<a href='$seller_voucher' target='_blank'>Click To Open</a>";
	if($hotel_voucher == '')
		$hotel_voucher = "<strong style='color: red'>Not Uploaded</strong>";
	else
		$hotel_voucher = "<a href='$hotel_voucher' target='_blank'>Click To Open</a>";
	
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table>';
	$mail_body .= '<tr><td>Booking Id </td><td>'.$booking_details['reference_no'].'</td></tr>';
	$mail_body .= '<tr><td>City </td><td>'.$booking_details['city'].'</td></tr>';
	$mail_body .= '<tr><td>Portal Used </td><td>'.$booking_details['portal_used'].'</td></tr>';
	$mail_body .= '<tr><td>Hotel </td><td>'.$booking_details['assigned_hotel'].'</td></tr>';
	$mail_body .= '<tr><td>Room Nights </td><td>'.$booking_details['days'].'</td></tr>';
	$mail_body .= '<tr><td>Check-In DT </td><td>'.date('d M Y H:i', strtotime($booking_details['arrival_datetime'])).'</td></tr>';
	$mail_body .= '<tr><td>Check-Out DT </td><td>'.date('d M Y H:i', strtotime($booking_details['dep_datetime'])).'</td></tr>';
	$mail_body .= '<tr><td>Bucket | Price </td><td>'.$booking_details['assigned_room_type'].' | Rs.'.$booking_details['price_1'].'</td></tr>';
	$mail_body .= '<tr><td>Client Amount </td><td>Rs.'.$booking_details['client_total'].'</td></tr>';
	$mail_body .= '<tr><td>Vendor Taxable Amount </td><td>'.$booking_details['vendor_taxable_amount'].'</td></tr>';
	$mail_body .= '<tr><td>Vendor GST </td><td>'.$booking_details['vendor_tax_amount'].'</td></tr>';
	$mail_body .= '<tr><td>Total Cost </td><td>Rs.'.$booking_details['paid_by_taxivaxi'].'</td></tr>';
	$mail_body .= '<tr><td>Vendor GST ID</td><td>'.$booking_details['vendor_gst_id'].'</td></tr>';
	$mail_body .= '<tr><td>Vendor Amount Paid To</td><td>'.$booking_details['vendor_amount_paid_to'].'</td></tr>';
	$mail_body .= '<tr><td>Vendor Tax Paid To </td><td>'.$booking_details['vendor_tax_paid_to'].'</td></tr>';
	$mail_body .= '<tr><td>OTA Voucher </td><td>'.$seller_voucher.'</td></tr>';
	$mail_body .= '<tr><td>Hotel Voucher </td><td>'.$hotel_voucher.'</td></tr>';
	$mail_body .= '<tr><td>Previous Payments </td><td></td></tr>';
	$amount_paid = floatval(0);
	for($i=0; $i<count($payment_records); $i++) {
	    $amount_paid = $amount_paid + floatval($payment_records[$i]['amount_paid']);
	    $mail_body .= '<tr><td></td><td>Rs.'.$payment_records[$i]['amount_paid'].' | '.date('d M Y', strtotime($payment_records[$i]['payment_date'])).'</td></tr>';
	}
	$mail_body .= '<tr><td>Payment Pending </td><td>Rs.'.strval(floatval($booking_details['paid_by_taxivaxi'])-floatval($amount_paid)).'</td></tr>';
	$mail_body .= '<hr>';
	$mail_body .= '<tr><td>Payment to Make</td><td>Rs.'.$current_payment_record['requested_amount'].'</td></tr>';
	$mail_body .= '<tr><td>Due Date</td><td>'.date('d M Y', strtotime($current_payment_record['requested_date_of_payment'])).'</td></tr>';
	$mail_body .= '<tr><td>Account Details</td><td>'.$current_payment_record['requested_account_no'].'</td></tr>';
	$mail_body .= '<tr><td>Comments</td><td>'.$current_payment_record['request_comment'].'</td></tr>';
	$mail_body .= '<tr><td>Requested By</td><td>'.$current_payment_record['username'].'</td></tr>';
	$mail_body .= '</table>';
	return $mail_body;
}


function cthotelCheckoutMail($booking_details,$email_content_details)
{
	$footer = footer($email_content_details);
	$people = $booking_details['People'][0];
	$mail_body = '<!doctype html>
	<html>
	<head>
		<meta name="viewport" content="width=device-width" />
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>Simple Transactional Email</title>
		<style>
		/* -------------------------------------
			GLOBAL RESETS
		------------------------------------- */
		img {
			border: none;
			-ms-interpolation-mode: bicubic;
			max-width: 100%; }
		body {
			background-color: #ffffff;
			font-family: arial;
			-webkit-font-smoothing: antialiased;
			font-size: 10px;
			line-height: 1.4;
			margin: 0;
			padding: 0;
			-ms-text-size-adjust: 100%;
			-webkit-text-size-adjust: 100%; }
		table {
			border-collapse: separate;
			mso-table-lspace: 0pt;
			mso-table-rspace: 0pt;
			width: 100%; }
			table td {
			font-family: arial;
			font-size: 10px;
			vertical-align: top; }
			
		.innerTable
		{
			border: solid 1px #000;
		}   
		.innerTable td, table th 
		{
			font-family: arial;
			font-size: 10px;
			vertical-align: top;
			border: solid 1px #000;
			text-align: left;
		}
		/* -------------------------------------
			BODY & CONTAINER
		------------------------------------- */
		.body {
			background-color: #ffffff;
			width: 100%; }
		/* Set a max-width, and make it display as block so it will automatically stretch to that width, but will also shrink down on a phone or something */
		.container {
			display: block;
			Margin: 0 auto !important;
			/* makes it centered */
			max-width: 100%;
			padding: 10px;
			width: 100%; }
		/* This should also be a block element, so that it will fill 100% of the .container */
		.content {
			box-sizing: border-box;
			display: block;
			Margin: 0 auto;
			max-width: 100%;
			padding: 10px; }
		/* -------------------------------------
			HEADER, FOOTER, MAIN
		------------------------------------- */
		.main {
			background: #ffffff;
			border-radius: 3px;
			width: 100%; }
		.wrapper {
			box-sizing: border-box;
			padding: 20px; }
		.content-block {
			padding-bottom: 10px;
			padding-top: 10px;
		}
		.footer {
			clear: both;
			Margin-top: 10px;
			text-align: center;
			width: 100%; }
			.footer td,
			.footer p,
			.footer span,
			.footer a {
			color: #999999;
			font-size: 12px;
			text-align: center; }
		/* -------------------------------------
			TYPOGRAPHY
		------------------------------------- */
		h1,
		h2,
		h3,
		h4 {
			color: #000000;
			font-family: Arial;
			font-weight: 400;
			line-height: 1.4;
			margin: 0;
			Margin-bottom: 30px; }
		h1 {
			font-size: 35px;
			font-weight: 300;
			text-align: center;
			text-transform: capitalize; }
		p,
		ul,
		ol {
			font-family: Arial;
			font-size: 10px;
			font-weight: normal;
			margin: 0;
			Margin-bottom: 15px; }
			p li,
			ul li,
			ol li {
			list-style-position: inside;
			margin-left: 5px; }
		a {
			color: #3498db;
			text-decoration: underline; }
		/* -------------------------------------
			BUTTONS
		------------------------------------- */
		.btn {
			box-sizing: border-box;
			width: 100%; }
			.btn > tbody > tr > td {
			padding-bottom: 15px; }
			.btn table {
			width: auto; }
			.btn table td {
			background-color: #ffffff;
			border-radius: 5px;
			text-align: center; }
			.btn a {
			background-color: #ffffff;
			border: solid 1px #3498db;
			border-radius: 5px;
			box-sizing: border-box;
			color: #3498db;
			cursor: pointer;
			display: inline-block;
			font-size: 14px;
			font-weight: bold;
			margin: 0;
			padding: 12px 25px;
			text-decoration: none;
			text-transform: capitalize; }
		.btn-primary table td {
			background-color: #3498db; }
		.btn-primary a {
			background-color: #3498db;
			border-color: #3498db;
			color: #ffffff; }
		/* -------------------------------------
			OTHER STYLES THAT MIGHT BE USEFUL
		------------------------------------- */
		.last {
			margin-bottom: 0; }
		.first {
			margin-top: 0; }
		.align-center {
			text-align: center; }
		.align-right {
			text-align: right; }
		.align-left {
			text-align: left; }
		.clear {
			clear: both; }
		.mt0 {
			margin-top: 0; }
		.mb0 {
			margin-bottom: 0; }
		.preheader {
			color: transparent;
			display: none;
			height: 0;
			max-height: 0;
			max-width: 0;
			opacity: 0;
			overflow: hidden;
			mso-hide: all;
			visibility: hidden;
			width: 0; }
		.powered-by a {
			text-decoration: none; }
		hr {
			border: 0;
			border-bottom: 1px solid #f6f6f6;
			Margin: 20px 0; }
		/* -------------------------------------
			RESPONSIVE AND MOBILE FRIENDLY STYLES
		------------------------------------- */
		@media only screen and (max-width: 620px) {
			table[class=body] h1 {
			font-size: 28px !important;
			margin-bottom: 10px !important; }
			table[class=body] p,
			table[class=body] ul,
			table[class=body] ol,
			table[class=body] td,
			table[class=body] span,
			table[class=body] a {
			font-size: 16px !important; }
			table[class=body] .wrapper,
			table[class=body] .article {
			padding: 10px !important; }
			table[class=body] .content {
			padding: 0 !important; }
			table[class=body] .container {
			padding: 0 !important;
			width: 100% !important; }
			table[class=body] .main {
			border-left-width: 0 !important;
			border-radius: 0 !important;
			border-right-width: 0 !important; }
			table[class=body] .btn table {
			width: 100% !important; }
			table[class=body] .btn a {
			width: 100% !important; }
			table[class=body] .img-responsive {
			height: auto !important;
			max-width: 100% !important;
			width: auto !important; }}
		/* -------------------------------------
			PRESERVE THESE STYLES IN THE HEAD
		------------------------------------- */
		@media all {
			.ExternalClass {
			width: 100%; }
			.ExternalClass,
			.ExternalClass p,
			.ExternalClass span,
			.ExternalClass font,
			.ExternalClass td,
			.ExternalClass div {
			line-height: 100%; }
			.apple-link a {
			color: inherit !important;
			font-family: inherit !important;
			font-size: inherit !important;
			font-weight: inherit !important;
			line-height: inherit !important;
			text-decoration: none !important; }
			.btn-primary table td:hover {
			background-color: #34495e !important; }
			.btn-primary a:hover {
			background-color: #34495e !important;
			border-color: #34495e !important; } }
		</style>
	</head>
	<body class="">
		<p>Dear Sir,</p>
		<p>This is with reference to your stay in the hotel in  reference to '.$booking_details['tr_no'].'. Please fill your check-in and check-out details for your booking(s) given below:</p>
		<table border="0" cellpadding="0" cellspacing="0" class="body">
		<tr>
			<td>&nbsp;</td>
			<td class="container">
			<div class="content">

				<!-- START CENTERED WHITE CONTAINER -->
				<!--<span class="preheader">This is preheader text. Some clients will show this text as a preview.</span>-->
				<table style="width: 30%">

				<!-- START MAIN CONTENT AREA -->
				<tr>
					<td class="wrapper">
					<table border="0" cellpadding="0" cellspacing="0">
						<tr>
						<td>
							<table class="innerTable" cellpadding="5" cellspacing="0">
							<tbody>
								<tr>
								<th nowrap>Name</th>
								<td>'.$people['people_name'].'</td>
								</tr>
								<tr>
								<th nowrap>Huawei ID</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Hotel Location</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Hotel Name</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Check-In Date</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Check-In Time</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Check-Out Date</th>
								<td>&nbsp;</td>
								</tr>
								<tr>
								<th nowrap>Check-Out Time</th>
								<td>&nbsp;</td>
								</tr>
							</tbody>
							</table>
						</td>
						</tr>
					</table>
					</td>
				</tr>

				<!-- END MAIN CONTENT AREA -->
				</table>
				<table class="main">

				<!-- START MAIN CONTENT AREA -->
				<tr>
					<td class="wrapper">
					<table border="0" cellpadding="0" cellspacing="0">
						<tr>
						<td>
							<table class="innerTable" cellpadding="5" cellspacing="0">
							<tbody>
								<tr>
								<th nowrap>Booking ID</th>
								<th nowrap>BTA Number</th>
								<th nowrap>Project Code</th>
								<th nowrap>User Name (ID)</th>
								<th nowrap>City</th>
								<th nowrap>Hotel Name</th>
								<th nowrap>Check-IN Date</th>
								<th nowrap>Check-OUT Date</th>
								<th nowrap>Room Nights</th>
								</tr>
								<tr>
								<td>'.$booking_details['reference_no'].'</td>
								<td>'.$booking_details['tr_no'].'</td>
								<td>'.$booking_details['ass_code'].'</td>
								<td>'.$people['people_name'].' ('.$people['people_cid'].')</td>
								<td>'.$booking_details['city'].'</td>
								<td>'.$booking_details['assigned_hotel'].'</td>
								<td>'.date('d M Y | H:i',strtotime($booking_details['arrival_datetime'])).'</td>
								<td>'.date('d M Y | H:i',strtotime($booking_details['dep_datetime'])).'</td>
								<td>'.$booking_details['days'].'</td>
								</tr>
							</tbody>
							</table>
						</td>
						</tr>
					</table>
					</td>
				</tr>

				<!-- END MAIN CONTENT AREA -->
				</table>
				<div>
					<p>Note</p>
					<ul>
						<li>Every Confirmation is taken based on the booking request received.</li>
						<li>In case there is any extension to the above the same shall be shared separately.</li>
						<li>In case of any further update, please let us know in the mail.</li>
					</ul>
				</div>
				<div>
					<p>For any queries on the same, please send us an email or call us at:</p>
					<ul>
					<li> Siddharth (8800471679)</li>
					<li> Anjasha (8826241886)</li>
					</ul>
				</div>
				<!-- START FOOTER -->
				<div class="footer">
				<table border="0" cellpadding="0" cellspacing="0">
					<tr>
					<td class="content-block">
						<span class="apple-link">Regards,</span>
						<br> '.$email_content_details['short_name'].'
					</td>
					</tr>
				</table>
				</div>
				<!-- END FOOTER -->

			<!-- END CENTERED WHITE CONTAINER -->
			</div>
			</td>
			<td>&nbsp;</td>
		</tr>
		</table>
	</body>
	</html>';
	
	return $mail_body;
}


function ctbookingDetailsToOperator($booking_details, $employee_details,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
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
			 No Payments will be done by customer, we will pay for the same.<br><br>Please call on the following if you have any Issues:<br>Vinod Singh: 9560073077<br>Ankit: 813037487111/9990045953<br><br>Thanks & Regards<br>Cotrav
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function cassignHotelMailToHotel($booking_details,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Confirmation from Cotrav</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
						</tr>
					</table>

						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">
								    This is to inform you that your hotel booking request has been confirmed by the CoTrav Team. <br/>The details of the booking are mentioned below:
								</span></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['checkin_date'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['checkout_date'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">No. of Nights:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['no_of_nights'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Payment Mode:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['payment_mode'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Comment:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['comment'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';;font-weight:bold;font-size:20px;text-transform:uppercase;">Hotel Payment Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Beneficiary Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['beneficiary_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Account Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['beneficiary_account_no'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bank Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bank_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">IFSC Code:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ifsc_code'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">UPI Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['upi_id'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This email is not monitored, so replies won’t be received. For any questions, feel free to contact us directly.</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['hotel_support_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td>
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
						</table>';
		$mail_body .= $footer;
	return $mail_body;
}

function cbookingAssignedToHotel($booking_details, $oes,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['hotel_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Booking Confirmation from Cotrav</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
									$mail_body .= 'This is to inform you that your hotel booking request has been confirmed by the CoTrav Team.<br/>The details of the booking are mentioned below:';

								$mail_body .= '</span></td>
							</tr>

						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['arrival_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking_details['dep_datetime'])).'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">No. of Nights:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['days'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Costing (Including GST):</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['costing_including_gst'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Payment Mode:</td>
								<td width="10%">&nbsp;</td>';
								if(empty($booking_details['payment_mode']))
								$mail_body .= '<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">NA</td>';
								else
								$mail_body .= '<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['payment_mode'].'</td>';
								$mail_body .= '</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Comment:</td>
								<td width="10%">&nbsp;</td>';
								if(empty($booking_details['hotel_comment']))
								$mail_body .= '<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">NA</td>';
								else
								$mail_body .= '<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['hotel_comment'].'</td>';
							$mail_body .= '</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';;font-weight:bold;font-size:20px;text-transform:uppercase;">Payment Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['beneficiary_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Account Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['beneficiary_account_no'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bank Name: </td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bank_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">IFSC Code:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ifsc_code'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">UPI Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['upi_id'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
			
					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}

						$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This email is not monitored, so replies won’t be received. For any questions, feel free to contact us directly.</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['hotel_support_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['hotel_support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['hotel_support_email'].'</td>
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
						</table>';
	$mail_body .= $footer;

	return $mail_body;
}

function cotravHotelOptionEmailBody($options,$booking_details,$booking_id,$checkin_date,$checkout_date,$city,$no_of_seats,$no_of_nights,$email_content_details,$remark)
{
    $footer = footer($email_content_details);
	$mail_body = '<!DOCTYPE html>
	<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
	<head>
	<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<!--[if gte mso 9]><xml><o:OfficeDocumentSettings><o:AllowPNG/><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml><![endif]-->
	<title>Flight Quotation &ndash; CoTrav</title>
	<!--[if !mso]><!-->
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
	<!--<![endif]-->
	<style type="text/css">
	#outlook a{padding:0;}
	.ReadMsgBody{width:100%;} .ExternalClass{width:100%;}
	.ExternalClass,.ExternalClass p,.ExternalClass span,.ExternalClass font,.ExternalClass td,.ExternalClass div{line-height:100%;}
	body,table,td,th,p,div,span,a{-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;}
	table,td{mso-table-lspace:0pt;mso-table-rspace:0pt;border-collapse:collapse;}
	img{-ms-interpolation-mode:bicubic;border:0;outline:none;text-decoration:none;}
	body{margin:0;padding:0;background-color:#ffffff;font-family:Poppins,Arial,Helvetica,sans-serif;}
	</style>

	</head>
	<body style="margin:0;padding:0;background-color:#ffffff;font-family:Poppins,Arial,Helvetica,sans-serif;">
	    <table border="0" cellspacing="0" cellpadding="0" width="100%" bgcolor="#ffffff" style="background-color:#ffffff;">
        	<tr><td align="center" style="padding:20px 10px;">
        	<!--[if mso]><table border="0" cellspacing="0" cellpadding="0" width="680" align="center"><tr><td><![endif]-->
        	<table border="0" cellspacing="0" cellpadding="0" width="680" bgcolor="#ffffff" style="background-color:#ffffff;width:680px;max-width:680px;">
        
        	<tr>
        	<td bgcolor="#785EFF" style="background-color:#785EFF;padding:32px 25px 28px 25px;">
        		<table border="0" cellspacing="0" cellpadding="0" width="100%"><tr>
        		<td align="center">
        			<img src="https://corporate.taxivaxi.com/image/cotrav_logo_white.png" alt="CoTrav" height="50" style="height:50px;display:block;border:0;" />
        			<p style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:9px;color:#ffffff;letter-spacing:3px;margin:7px 0 0 0;text-align:center;">CORPORATE TRAVEL SIMPLIFIED</p>
        			<p style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:24px;font-weight:bold;color:#ffffff;letter-spacing:8px;margin:18px 0 0 0;text-align:center;">HOTEL OPTIONS</p>
        		</td>
        		</tr></table>
        	</td>
        	</tr>
	
        	<tr>
        	<td style="padding:22px 25px 0 25px;">
        		<p style="margin:0;font-family:Poppins,Arial,Helvetica,sans-serif;font-size:13px;color:#444444;line-height:1.7;">Dear Sir/Mam,</p>
        		<p style="margin:0 0 8px 0;font-family:Poppins,Arial,Helvetica,sans-serif;font-size:13px;color:#444444;line-height:1.7;">
        		Please find attached the hotel options as per the requirement.
        		</p>
        		<p style="margin:0;font-family:Poppins,Arial,Helvetica,sans-serif;font-size:13px;color:#444444;line-height:1.7;">
        		Please let us know the preferred option that needs to be booked. In case you need any assistance, please feel free to connect with us.
        		</p>
        	</td>
        	</tr>
        	<tr>
        	<td style="padding:15px 25px 10px 25px;">
        		<div style="font-weight:bold;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;color:#444444;">BOOKING DETAILS</div>
        	
					<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">Booking ID :</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">' .
										$booking_details['reference_no'] .
									'</td>

							</tr>
						</table>
						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">City :</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">' .
										$city .
									'</td>

							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">No of Pax:</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">'.$no_of_seats.'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-seriff;color:#444444;">Check In Date:</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">' .
										$checkin_date .
									'</td>

							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">Check Out Date :</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">' .
                                    $checkout_date .
                                '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="34%" valign="top" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">No Of Nights :</td>
								
								<td valign="bottom" style="font-family:Poppins,Arial,Helvetica,sans-serif;color:#444444;">' .
                                    $no_of_nights .
                                '</td>
							</tr>
						</table>
						
					<br>

					<table border="1" cellspacing="0" cellpadding="5" width="100%" style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:12px;border-collapse:collapse;">
						<thead>
							<tr >
								<th colspan="8" style="text-align:left; font-size:16px;color:#fff" bgcolor="#785EFF">Hotel Options</th>
							</tr>
						</thead>
							<thead>
								<tr style="background-color:#f2f2f2; font-weight:bold;border: 1px solid #ccc;">
									<th style="border: 1px solid #ccc;text-align:left">Hotel Name</th>
									<th style="border: 1px solid #ccc;text-align:left">Hotel Address</th>
									
									<th style="border: 1px solid #ccc;text-align:left">Room Type</th>
									<th style="border: 1px solid #ccc;text-align:left">Meal Type</th>
									<th style="border: 1px solid #ccc;text-align:left">Per Night Price</th>
									<th style="border: 1px solid #ccc;text-align:left">Per Night Gst (18%)</th>
									<th style="border: 1px solid #ccc;text-align:left">Total Price (' . ($no_of_nights == 1 ? $no_of_nights . ' Night' : $no_of_nights . ' Nights') . ')</th>
									<th style="border: 1px solid #ccc;text-align:left">Cancellation Policy</th>
									
								</tr>
							</thead>
						<tbody>';
				        foreach ($options as $option) {

                            $divider = '<div style="border-bottom:1px solid #ddd; margin:6px 0;"></div>';
                            $total   = count($option['Rooms']);
                            $i       = 1;
                        
                            foreach ($option['Rooms'] as $room) {
                        
                                $mail_body .= '<tr>';
                        
                                // Hotel Name - only on first room, rowspan for remaining
                                if ($i == 1) {
                                    $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:180px;" rowspan="' . $total . '">'
                                        . $option['hotel_name']
                                    . '</td>';
                        
                                    // Hotel Address - only on first room
                                    $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:260px;" rowspan="' . $total . '">'
                                        . $option['hotel_address']
                                    . '</td>';
                                }
                        
                                // Room Type - one td per room
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:120px;">'
                                    . $room['RoomType']
                                . '</td>';
                        
                                // Meal Type - one td per room
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:120px;">'
                                    . $room['MealPlan']
                                . '</td>';
                        
                                // Per Night Price - one td per room
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:150px;">'
                                    . number_format($room['per_night_price'] ?? 0, 2)
                                . '</td>';
                        
                                // GST - one td per room
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:100px;">'
                                    . number_format($room['per_night_gst'], 2)
                                . '</td>';
                        
                                // Total Price - one td per room
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:150px;">'
                                    . number_format($room['TotalFare'], 2)
                                . '</td>';
                        
                                // Cancellation Policy - one td per room with divider between policies
                                $mail_body .= '<td style="border:1px solid #ccc; padding:8px; vertical-align:top; width:150px;">';
                                $mail_body .= '<ul style="padding-left:15px; margin:0;">';
                                if (is_array($room['CancellationSummary'])) {
                                    foreach ($room['CancellationSummary'] as $summary) {
                                        $mail_body .= '<li>' . $summary . '</li>';
                                    }
                                } else {
                                    $mail_body .= '<li>' . $room['CancellationSummary'] . '</li>';
                                }
                                $mail_body .= '</ul>';
                                $mail_body .= '</td>';
                        
                                $mail_body .= '</tr>';
                                $i++;
                            }
                        }

						$mail_body .= '</tbody>
					</table>
					<table border="0" cellspacing="0" width="100%" style="color:#444444;"font-family:Poppins,Arial,Helvetica,sans-serif;font-size:12px;" >
					
						
						<tr>
						
						<p style="font-weight:bold;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;color:#444444;">Note:</p>
						    <ul>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">Early check-in and late check-out are subject to availability and may incur additional charges.</li>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">Smoking and non-smoking rooms, as well as twin-bed configurations, are subject to availability.</li>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">Room rates and availability are not confirmed until final approval.</li>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">GST will be applied additionally to the total bill.</li>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">In the event of cancellation, full charges will apply for all nights of the hotel booking.</li>
						        <li style="color:#444444;font-family:Poppins,Arial,Helvetica,sans-serif;padding-bottom:5px;font-size:12px;">Meals served strictly during the hotels scheduled hours. The hotel and COTRAV team will not be responsible for any missed meals outside this time</li>
						    </ul>
						    
						</tr>
					</table>
					
					<table border="0" cellspacing="0" cellpadding="0" width="100%" bgcolor="#ffffff" style="background-color:#ffffff;">
    	<tr><td align="center" style="padding:0 10px;">
    	<!--[if mso]><table border="0" cellspacing="0" cellpadding="0" width="680" align="center"><tr><td><![endif]-->
    	<table border="0" cellspacing="0" cellpadding="0" width="680" bgcolor="#785EFF" style="background-color:#785EFF;width:680px;max-width:680px;">
    	<tr>
    	<td style="padding:20px 25px 14px 25px;">
    		<table border="0" cellspacing="0" cellpadding="0" width="100%"><tr>
    		<td valign="middle" width="60%">
    			<img src="https://corporate.taxivaxi.com/image/cotrav_logo_white.png" alt="CoTrav" height="36" style="height:36px;display:block;border:0;" />
    			<div style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:8px;color:#ffffff;letter-spacing:2px;margin-top:5px;">CORPORATE TRAVEL SIMPLIFIED</div>
    		</td>
    		<td valign="middle" align="right" width="40%">
    			<div style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:9px;color:#ffffff;letter-spacing:1px;margin-bottom:8px;text-align:right;">FOLLOW US</div>
    			<table border="0" cellspacing="0" cellpadding="0" align="right"><tr>
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['instagram_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/LinkedIn-01.svg"
     width="28"
     height="28"
     style="display:block;
            padding:0.2px;">
    				</a>
    			</td>
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['facebook_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/Facebook-01.svg" width="28" height="28" style="display:block;
            padding:0.2px;;">
    				</a>
    			</td>
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['twitter_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/X-01.svg" width="28" height="28" style="display:block;
           padding:0.2px;">
    				</a>
    			</td>
    			
    			<td style="padding-left:6px;">
    				<a href="' . $email_content_details['instagram_link'] . '" target="_blank" style="text-decoration:none;">
    				<img src="https://corporate.taxivaxi.com/image/Instagram-01.svg" width="28" height="28" style="display:block;
            padding:0.2px;">
    				</a>
    			</td>
    			</tr></table>
    		</td>
    		</tr></table>
    	</td>
    	</tr>
    	<tr>
    	<td style="padding:0 25px 6px 25px;">
    		<table border="0" cellspacing="0" cellpadding="0" width="100%"><tr><td style="border-top:1px solid #FFFFFF;font-size:0;line-height:0;">&nbsp;</td></tr></table>
    	</td>
    	</tr>
    	<tr>
    	<td align="center" style="padding:10px 25px 18px 25px;">
    		<div style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:12px;color:#FFFFFF;line-height:1.9;">
    			<strong style="color:#cbc0ff;">Customer Care :</strong> 0124-423-4958 &nbsp;|&nbsp; <strong style="color:#cbc0ff;">Website :</strong> <a href="https://cotrav.co" target="_blank" style="color:#FFFFFF;text-decoration:none;">cotrav.co</a>
    		</div>
    		<div style="font-family:Poppins,Arial,Helvetica,sans-serif;font-size:12px;color:#FFFFFF;line-height:1.7;">
    			<strong style="color:#cbc0ff;">Our Offices :</strong> Delhi | Gurugram | Pune | Bangalore 
    		</div>
    	</td>
    	</tr>
    	</table>
    	<!--[if mso]></td></tr></table><![endif]-->
    	</td></tr></table>
	';

// 	$mail_body .= $footer;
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

function ctpaymentConfirmation($booking_details)
{
    $formatted_payment_date = !empty($booking_details['payment_date']) 
    ? date("d F Y", strtotime($booking_details['payment_date'])) 
    : 'N/A';
        
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear Sir,<br><br>We hope this message finds you well.<br><br>
			We are writing to confirm that we have successfully processed the payment for reservation at your hotel. Please find the payment details below:<br><br>
			<u><b>Payment Details:</b></u><br><br>
			<br>Booking ID:'.$booking_details['reference_no'].'<br>No. of Nights:'.$booking_details['vendor_room_nights'].'<br>Total Booking Amount: '.$booking_details['paid_by_taxivaxi'].'<br>Is GST Bill: '.($booking_details['is_vendor_gst_applicable'] == 1 ? 'Yes' : 'No').'<br>
			Payment Amount: '.$booking_details['amount_paid'].'<br>Payment Date: '.$formatted_payment_date.'<br><br>';
			
			$mail_body = $mail_body.'Thank you for your assistance.<br><br>Please call '.$booking_details['username'].' ('.$booking_details['user_contact'].') in case you have any issues regarding the payment.<br><br>Note: Please provide GST Bill in case you have received your complete payment.
			<br><br>Thanks & Regards<br>Cotrav
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}


function ctpaymentConfirmationEmployee($booking_details,$name)
{
    $mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$name.',<br><br>We hope this message finds you well.<br><br>
			We are writing to confirm that we have successfully processed the payment for your reservation '.$booking_details['reference_no'].' <br><br>';
			
			$mail_body = $mail_body.'Thank you for your assistance.<br><br>In case of any issue, please show this message to the hotel.
			<br><br>Thanks & Regards<br>Cotrav
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function sendHotelListOfflineEmail($booking_details, $selected_hotels, $email_content_details)
{
    $footer = footer($email_content_details);
    $separator = '<div style="border-bottom:1px solid #ddd;margin:4px 0;"></div>';

    $mail_body = '<html>
    <head>
        <style>
            body,td{font-family:"Trebuchet MS", Helvetica, sans-serif;}
            table{border-collapse:collapse;font-size:12px;}
        </style>
    </head>
    <body>
    <table border="0" cellspacing="0" align="center" style="margin:0 auto;width:auto;">
    <tr><td></td><td width="750">';

 
    $mail_body .= '
    <table width="100%" bgcolor="#785eff">
        <tr>
            <td align="center">
                <img src="'.$email_content_details['hotel_icon'].'" style="max-width:70%;" />
            </td>
        </tr>
        <tr>
            <td align="center" style="color:#fff;font-size:16px;font-weight:bold;padding:5px 0;">
                Selected Hotel List
            </td>
        </tr>
    </table>';


    $mail_body .= '
    <table width="100%" style="margin-top:10px;">
        <tr><td style="font-size:16px;">Dear <b>Sir/Mam</b></td></tr>
        <tr><td>&nbsp;</td></tr>
        <tr>
            <td>Please find below the selected hotel details for your booking :</td>
        </tr>
    </table>';

  
    $mail_body .= '
    <table width="100%" style="margin-top:15px;">
        <tr>
            <td style="color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">
                Booking Details
            </td>
        </tr>
    </table>';

    $mail_body .= '
    <table width="100%" style="margin-top:5px;">
        <tr><td width="34%">Booking ID :</td><td>'.$booking_details['reference_no'].'</td></tr>
        <tr><td>City :</td><td>'.$booking_details['city_name'].'</td></tr>
        <tr><td>No of Passenger :</td><td>'.$booking_details['no_of_seats'].'</td></tr>
		      <tr><td>Room Occupancy:</td><td>'.$booking_details['room_occupancy'].'</td></tr>
        <tr><td>Check In Date :</td><td>'.date('d-m-Y', strtotime($booking_details['arrival_datetime'])).'</td></tr>
        <tr><td>Check Out Date :</td><td>'.date('d-m-Y', strtotime($booking_details['dep_datetime'])).'</td></tr>
        <tr><td>No Of Nights :</td><td>'.$booking_details['days'].'</td></tr>
    </table><br>';

  
    $mail_body .= '
    <table border="1" cellpadding="5" width="100%">
        <thead>
            <tr bgcolor="#785eff" style="color:#fff;">
                <th>Sr No</th>
                <th>Hotel Name</th>
                <th>Hotel Address</th>
                <th>Room Type</th>
                <th>Meal Plan</th>
                <th>Per Night Price</th>
            </tr>
        </thead>
        <tbody>';

    if (!empty($selected_hotels)) {
        $i = 1;
        foreach ($selected_hotels as $hotel) {

            $mail_body .= '
            <tr>
                <td align="center">'.$i++.'</td>
                <td>'.$hotel['hotel_name'].'</td>
                <td>'.$hotel['hotel_address'].'</td>
                <td>'.implode($separator, $hotel['room_types']).'</td>
                <td>'.implode($separator, $hotel['meal_plans']).'</td>
               <td align="right">'.implode(
        $separator,
        array_map(function ($p) {
            return number_format($p, 2);
        }, $hotel['prices'])
    ).'</td>
            </tr>';
        }
    } else {
        $mail_body .= '<tr><td colspan="6" align="center">NA</td></tr>';
    }

    $mail_body .= '</tbody></table><br>';

  
    $mail_body .= '
    <table width="100%" style="margin-top:10px;">
        <tr>
            <td style="font-weight:bold;font-size:15px;">Contact Details</td>
        </tr>
        <tr>
            <td>Customer Care: +91 97110 67654</td>
        </tr>
        <tr>
            <td>Email: <a href="mailto:hotel@cotrav.co">hotel@cotrav.co</a></td>
        </tr>
    </table><br>';

 
    $mail_body .= '
    <table width="100%">
        <tr>
            <td style="font-weight:bold;font-size:15px;">Note :</td>
        </tr>
        <tr>
            <td>
                <li>Hotel availability is subject to confirmation till final approval.</li>
            </td>
        </tr>
    </table>';

    $mail_body .= $footer;
    $mail_body .= '</td></tr></table></body></html>';

    return $mail_body;
}

function hotelCancellationRequestToHotelTeam($booking_details, $people, $requester, $reason, $request_id, $email_content_details = array())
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
                <td width="35%"><hr></td>
                <td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">'.$title.'</td>
                <td width="35%"><hr></td>
            </tr>
        </table>
        <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    };

    $footer = footer($email_content_details);
    $requester_name = isset($requester['name']) && trim($requester['name']) !== '' ? $escape($requester['name']) : 'Team';
    $passenger_name = isset($people['people_name']) && trim($people['people_name']) !== '' ? $escape($people['people_name']) : 'NA';
    $request_time = isset($booking_details['cancel_request_time']) ? $formatDate($booking_details['cancel_request_time']) : $formatDate(date('Y-m-d H:i:s'));
    $room_type = isset($booking_details['room_type_name']) && trim($booking_details['room_type_name']) !== '' ? $escape($booking_details['room_type_name']) : $value($booking_details, 'room_type', 'NA');
    $hotel_name = isset($booking_details['assigned_hotel']) && trim($booking_details['assigned_hotel']) !== '' ? $escape($booking_details['assigned_hotel']) : $value($booking_details, 'preferred_hotel', 'NA');

    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr>
            <td width="auto" align="center">
                <img style="font-family:Trebuchet MS, Helvetica, sans-serif;width:100%;max-width:70%;height:auto;" src="'.$escape($email_content_details['hotel_icon']).'" />
            </td>
        </tr>
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Cancellation Request</td>
        </tr>
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$value($booking_details, 'reference_no').'</td>
        </tr>
    </table>
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr><td>&nbsp;</td></tr>
        <tr>
            <td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">Team</span></td>
        </tr>
        <tr><td>&nbsp;</td></tr>
    </table>
    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr>
            <td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that a hotel cancellation request has been raised.</td>
        </tr>
    </table>
    <table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';

    $mail_body .= $section('Request Details');
    $mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">';
    $mail_body .= $row('Requested By', $requester_name);
    $mail_body .= $row('Request Time', $request_time);
    $mail_body .= $row('Reason', $reason !== '' ? $escape($reason) : 'NA');
    $mail_body .= '</table><table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';

    $mail_body .= $section('Booking Details');
    $mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;">';
    $mail_body .= $row('Booking ID', $value($booking_details, 'reference_no'));
    $mail_body .= $row('Company Name', $value($booking_details, 'corporate_name'));
    $mail_body .= $row('Passenger', $passenger_name);
    $mail_body .= $row('City', $value($booking_details, 'city'));
    $mail_body .= $row('Hotel', $hotel_name);
    $mail_body .= $row('Check In', $formatDate(isset($booking_details['arrival_datetime']) ? $booking_details['arrival_datetime'] : ''));
    $mail_body .= $row('Check Out', $formatDate(isset($booking_details['dep_datetime']) ? $booking_details['dep_datetime'] : ''));
    $mail_body .= $row('Room Type', $room_type);
    $mail_body .= $row('Room Occupancy', $value($booking_details, 'room_occupancy'));
    $mail_body .= $row('No. Of Rooms', $value($booking_details, 'no_of_seats'));
    $mail_body .= '</table>';

    $mail_body .= '<table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    $mail_body .= $footer;

    return $mail_body;
}

function hotelReassignRequestToApprover($booking_details, $requester, $reason, $request_id, $email_content_details = array())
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

    $footer = footer($email_content_details);
    $requester_name = isset($requester['name']) && trim($requester['name']) !== '' ? $escape($requester['name']) : 'Team';
    $hotel_name = isset($booking_details['assigned_hotel']) && trim($booking_details['assigned_hotel']) !== '' ? $escape($booking_details['assigned_hotel']) : $value($booking_details, 'preferred_hotel', 'NA');

    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
        <tr>
            <td width="auto" align="center">
                <img style="font-family:Trebuchet MS, Helvetica, sans-serif;width:100%;max-width:70%;height:auto;" src="'.$escape($email_content_details['hotel_icon']).'" />
            </td>
        </tr>
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Hotel Reassign Approval Request</td>
        </tr>
        <tr>
            <td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$value($booking_details, 'reference_no').'</td>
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
            <td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">A hotel booking reassign approval request has been raised. Please approve or reject it from the hotel reassign request page.</td>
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
    $mail_body .= $row('City', $value($booking_details, 'city'));
    $mail_body .= $row('Nearby Location', $value($booking_details, 'nearby_location'));
    $mail_body .= $row('Hotel', $hotel_name);
    $mail_body .= $row('Check In', $formatDate(isset($booking_details['arrival_datetime']) ? $booking_details['arrival_datetime'] : ''));
    $mail_body .= $row('Check Out', $formatDate(isset($booking_details['dep_datetime']) ? $booking_details['dep_datetime'] : ''));
    $mail_body .= $row('Room Occupancy', $value($booking_details, 'room_occupancy'));
    $mail_body .= $row('No. Of Rooms', $value($booking_details, 'no_of_seats'));
    $mail_body .= '</table>';

    $mail_body .= '<table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    $mail_body .= $footer;

    return $mail_body;
}

function hotelReassignRequestRejected($details, $rejection_reason, $request_id, $email_content_details = array())
{
    $escape = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    };
    $value = function ($key, $default = 'NA') use ($details, $escape) {
        return isset($details[$key]) && trim((string)$details[$key]) !== '' ? $escape($details[$key]) : $default;
    };
    $row = function ($label, $value) {
        return '<tr><td width="10%">&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-weight:bold;line-height:24px;">'.$label.':</td><td width="46%" valign="top" style="font-family:Trebuchet MS,Helvetica,sans-serif;line-height:24px;">'.$value.'</td><td width="10%">&nbsp;</td></tr>';
    };

    $header_color = isset($email_content_details['header_color_code']) ? $email_content_details['header_color_code'] : '#7557ff';
    $mail_body = CT_MAIL_HEADER;
    $mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$escape($header_color).'" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">'
        . '<tr><td align="center" style="color:#fff;font-size:20px;font-weight:bold;padding-top:35px;">Hotel Reassign Request Rejected</td></tr>'
        . '<tr><td align="center" style="color:#fff;font-weight:bold;padding-top:10px;padding-bottom:35px;">Booking ID: '.$value('reference_no').'</td></tr></table>'
        . '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">'
        . '<tr><td>&nbsp;</td></tr><tr><td align="center">Dear <strong>'.$value('requested_by_name', 'Team').'</strong>,</td></tr>'
        . '<tr><td>&nbsp;</td></tr><tr><td align="center">Your hotel booking reassign request has been rejected.</td></tr><tr><td>&nbsp;</td></tr></table>'
        . '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS,Helvetica,sans-serif;font-size:12px;">';
    $mail_body .= $row('Request ID', $escape($request_id));
    $mail_body .= $row('Booking ID', $value('reference_no'));
    $mail_body .= $row('Company Name', $value('corporate_name'));
    $mail_body .= $row('City', $value('city'));
    $mail_body .= $row('Hotel', $value('assigned_hotel'));
    $mail_body .= $row('Rejected By', $value('rejected_by_name'));
    $mail_body .= $row('Rejection Reason', nl2br($escape($rejection_reason)));
    $mail_body .= '</table><table border="0" cellspacing="0" width="100%"><tr><td>&nbsp;</td></tr></table>';
    $mail_body .= footer($email_content_details);

    return $mail_body;
}

?>
