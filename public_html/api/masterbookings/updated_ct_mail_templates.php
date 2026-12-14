<?php

$CT_MAIL_HEADER = '<html><head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';

define("CT_MAIL_HEADER" , $CT_MAIL_HEADER);

function ctMasterBookingCreatedToEmployee($booking_details,$bookings, $oes, $oe_name,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Trip Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please check on the portal to get full details.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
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

function ctMasterBookingCreatedToSPOC($booking_details,$bookings, $oes,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Trip Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received your booking request. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please check on the portal to get full details.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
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

function ctMasterBookingCreatedToApprover($booking_details,$bookings,$approver, $oes,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Trip Booking Need Approval</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;">Trip Booking Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						
						
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please check on the portal to get full details.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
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


// Mail to employee and SPOC after approval
function ctMasterBookingApproved($booking_details,$bookings,$approved_by, $oes, $to, $oe_name = '',$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Trip Booking Approved</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your booking request has been approved by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
						$mail_body.= '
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						';
	$mail_body .= $footer;
	return $mail_body;
}

function ctMasterBookingRejected($booking_details,$bookings, $oes,$people_name,$rejected_by,$reason,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Trip Booking Rejected</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the booking request has been rejected by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($reason)
									$mail_body .= $reason;
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function ctMasterBookingCancelled($booking_details,$bookings, $oes,$people_name,$rejected_by,$reason,$email_content_details)
{
    $footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['master_booking_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Cancellation Confirmation of Your Booking</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Trip Booking ID: '.$booking_details['master_booking_id'].'</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the booking request has been rejected by the approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Booking ID:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['master_booking_id'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reason:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								if($reason)
									$mail_body .= $reason;
								else
									$mail_body .= 'NA';
								$mail_body .= '</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
						
						foreach($bookings as $booking)
						{
							$mail_body .='
							    <table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
    								';
    								if($booking['module'] == "hotel")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Hotel Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-In Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['arrival_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Check-Out Date</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y H:i',strtotime($booking['dep_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Occupancy</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['room_occupancy'].'</td>
    									</tr>';
    								}else if($booking['module'] == "bus")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Bus Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['drop_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['bus_type_priority_1'].'</td>
    									</tr>';
    								}else if($booking['module'] == "flight")
    								{
    									$mail_body .= '
    									
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Flight Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
            								<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Booking Id.</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Departure Date</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F Y',strtotime($booking['departure_date'])).'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Flight Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['flight_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Type</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['seat_type'].'</td>
        									</tr>
        									<tr>
        										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Any Preference</td>
        										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['preferred_flight'])
                									$mail_body .= $booking['preferred_flight'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
        									</tr>
        								';
    								}else if($booking['module'] == "taxi")
    								{
    									$mail_body .= '
    								    <tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Taxi Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['pickup_location'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
        										if($booking['drop_location'])
                									$mail_body .= $booking['drop_location'];
                								else
                									$mail_body .= 'NA';
                								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking['pickup_datetime'])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['trip'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['package'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['car_type'].'</td>
    									</tr>
    									';
    								}else if($booking['module'] == "train")
    								{
    									$mail_body .= '
    									<tr>
                							<td width="40%"><hr></td>
            								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:11px;text-transform:uppercase;">Train Booking</td>
            								<td width="40%"><hr></td>
    									</tr>
        								</table>
        								<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:10px;">
        								<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Booking Id.</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['reference_no'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['from_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['to_city'].'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking['time_range'])[0])).'</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
    										if($booking['preferred_trains'])
            									$mail_body .= $booking['preferred_trains'];
            								else
            									$mail_body .= 'NA';
            								$mail_body .= '</td>
    									</tr>
    									<tr>
    										<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type</td>
    										<td width="10%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking['coach_type_priority_1'].'</td>
    									</tr>
    									';
    								}
    								
							    $mail_body .= '</table>
						

						    ';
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$email_content_details['support_contact_no'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$email_content_details['support_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$email_content_details['support_email'].'</td></tr></table>
							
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