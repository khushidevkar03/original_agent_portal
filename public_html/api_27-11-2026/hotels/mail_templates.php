<?php

$mail_header = '<html><head><style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';
$mail_footer = '<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td>&nbsp;</td></tr><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td></tr><!--<tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-weight:bold;font-size:17px;line-height:26px;">TaxiVaxi Team</td></tr>--><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" ><a href="https://corporate.taxivaxi.com/" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" ><img src="https://corporate.taxivaxi.com/image/TaxiVaxi_logo.png"><br/><span>Lets go somewhere</span></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>The App</td><td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" ><a href="https://play.google.com/store/apps/details?id=com.taxivaxi.app&hl=en" target="blank" ><img src="https://corporate.taxivaxi.com/image/google-play-store.png"></a></td><td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" ><a href="https://itunes.apple.com/al/app/taxivaxi/id1059328652?mt=8" target="blank" ><img src="https://corporate.taxivaxi.com/image/apple-app-store.png"></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%"bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="235" >&nbsp;</td><td width="5%" ><a href="https://www.facebook.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/facebook_circle.png"></a></td><td width="5%" ><a href="https://twitter.com/taxivaxi_india" target="blank" ><img src="https://corporate.taxivaxi.com/image/twitter_circle.png"></a></td><td width="5%" ><a href="https://www.instagram.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/instagram_circle.png"></a></td><td width="5%" ><a href="https://www.pinterest.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/pinterest_circle.png"></a></td><td width="5%" ><a href="mailto:info@taxivaxi.com" target="blank" ><img src="https://corporate.taxivaxi.com/image/webmail_circle.png"></a></td><td width="5%" ><a href="https://www.youtube.com/channel/UCJ0-W32JUlnyMJycidCG9qg" target="blank" ><img src="https://corporate.taxivaxi.com/image/youtube_circle.png"></a></td><td width="235" ></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;line-height:26px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Our Offices: </span>New Delhi | Gurugram | Pune</td></tr><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;;line-height:30px;color:#a9a9a9;" ><a href="https://corporate.taxivaxi.com/privacy.html" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Privacy Policy</a> | <a href="https://corporate.taxivaxi.com/aboutus" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >About Us</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Press</a> | <a href="http://corporate.taxivaxi.com/contactus" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Contact Us</a></td></tr><tr><td>&nbsp;</td></tr></table></td><td></td></tr></table></body></html>';

define("MAIL_HEADER" , $mail_header);
define("MAIL_FOOTER" , $mail_footer);


function hotelBookingCreatedToEmployee($booking_details, $oes, $oe_name)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>

							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$oe_name.'</span></td>
							</tr>

							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
							<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_text_1'].'</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
			if($booking_details['admin_id'] == '1')
					$mail_body .=	'<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
							</tr>
						</table>';							
		$mail_body .= '<table border="0" cellspacing="0" width="100%" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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


						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the hotel. </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of hotel shall be shared once the hotel are booked.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td></tr></table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}


function hotelBookingCreatedToSPOC($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Received</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>

							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$booking_details['user_name'].'</span></td>
							</tr>

							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the hotel booking.<br/> The booking is pending approval from your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
				if($booking_details['admin_id'] == '1')
						$mail_body .=	'<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the hotel. </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of hotel shall be shared once the hotel are booked.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td></tr></table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}


function sendLowBalanceNotificationEmail($portal_details)
{
    $mail_body = MAIL_HEADER;

   
    $username = isset($portal_details['username']) && !empty($portal_details['username']) 
        ? htmlspecialchars($portal_details['username']) 
        : 'User';
    $min_balance = isset($portal_details['min_balance']) ? number_format($portal_details['min_balance'], 2) : 'N/A';


    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Portal Wallet Balance Alert</h2>
            </td>
        </tr>
    </table>';

    // Main Message
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear ' . $username . ',</td></tr>
        <tr><td style="height:10px;"></td></tr>
        <tr>
            <td style="text-align:center;">
                This portal\'s balance has dropped below the minimum required threshold of 
                <strong>&#8377;' . $min_balance . '</strong>.
            </td>
        </tr>
        <tr><td style="text-align:center;">Please add funds to your account to continue smooth operations.</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';

    // Balance Table
    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="80%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
            <td>Portal Name</td>
            <td>Wallet Balance (&#8377;)</td>
            <td>Minimum Balance (&#8377;)</td>
        </tr>
        <tr>
            <td align="center">' . htmlspecialchars($portal_details['portal_name']) . '</td>
            <td align="center">' . number_format($portal_details['wallet_balance'], 2) . '</td>
            <td align="center">' . number_format($portal_details['min_balance'], 2) . '</td>
        </tr>
    </table>';

    $mail_body .= '<div style="height:20px;"></div>';
   

    return $mail_body;
}


function addHotelBankAccountSendEmail($hotel_details, $hotel_name)
{
    $hotel_id   = $hotel_details['hotel_id'];
    $hotel_city = $hotel_details['city_name'];
    $hotel_url  = "https://corporate.taxivaxi.com/taxivaxi/edit-hotel/" . $hotel_id;

    $mail_body = MAIL_HEADER;
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td align="center"><img style="width: 100%;max-width:70%;height:auto;" src="https://corporate.taxivaxi.com/image/received.jpg" /></td></tr>
        <tr><td align="center" style="color:#fff;font-size:25px;font-weight:bold;">Bank Account Added Approve This Details</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td>&nbsp;</td></tr>
        <tr><td style="text-align:center;font-size:10px;">Dear Sir</td></tr>
        <tr><td>&nbsp;</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td width="100%" align="center">Please approve this bank account. The details are mentioned below:</td></tr>
    </table>

   <table border="0" cellspacing="0" width="100%" style="padding-bottom:5px;font-size:14px;">
    <tr><td width="10%">&nbsp;</td><td width="34%">Hotel Name:</td><td width="10%">&nbsp;</td>
    <td><a href="'.$hotel_url.'" style="color:#007bff;text-decoration:none;font-weight:bold;">'.$hotel_name.'</a></td></tr>
    
    <tr><td width="10%">&nbsp;</td><td width="34%">Hotel City:</td><td width="10%">&nbsp;</td><td>'.$hotel_city.'</td></tr>
    
    <tr><td width="10%">&nbsp;</td><td width="34%">Beneficiary Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_name'].'</td></tr>
    
    <tr><td width="10%">&nbsp;</td><td width="34%">Account Number:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_account_no'].'</td></tr>
    
    <tr><td width="10%">&nbsp;</td><td width="34%">Bank Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['bank_name'].'</td></tr>
    
    <tr><td width="10%">&nbsp;</td><td width="34%">IFSC Code:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['ifsc_code'].'</td></tr>
    
  
    <tr><td width="10%">&nbsp;</td><td width="34%">Added By:</td><td width="10%">&nbsp;</td>
    <td>'.$hotel_details['added_by_username'].' ('.$hotel_details['added_by_contact_no'].')</td></tr>
</table>

    ';

    $mail_body .= MAIL_FOOTER;
    return $mail_body;
}

function addHotelBankAccountSendEmailapprove($hotel_details, $hotel_name)
{
    $hotel_id   = $hotel_details['hotel_id'];
    $hotel_city = $hotel_details['city_name'];
    $hotel_url  = "https://corporate.taxivaxi.com/taxivaxi/edit-hotel/" . $hotel_id;

    $mail_body = MAIL_HEADER;
    $mail_body .= '
   <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td align="center"><img style="width: 100%;max-width:70%;height:auto;" src="https://corporate.taxivaxi.com/image/received.jpg" /></td></tr>
        <tr><td align="center" style="color:#fff;font-size:25px;font-weight:bold;">Bank Account Approved Successfully</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td>&nbsp;</td></tr>
        <tr><td style="text-align:center;font-size:10px;">Dear Sir</td></tr>
        <tr><td>&nbsp;</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td width="100%" align="center">The following bank account has been approved successfully:</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" style="padding-bottom:5px;font-size:14px;">
        <tr><td width="10%">&nbsp;</td><td width="34%">Hotel Name:</td><td width="10%">&nbsp;</td>
        <td><a href="'.$hotel_url.'" style="color:#007bff;text-decoration:none;font-weight:bold;">'.$hotel_name.'</a></td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Hotel City:</td><td width="10%">&nbsp;</td><td>'.$hotel_city.'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Beneficiary Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_name'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Account Number:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_account_no'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Bank Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['bank_name'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">IFSC Code:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['ifsc_code'].'</td></tr>
    </table>
    ';

     $mail_body .= MAIL_FOOTER;
    return $mail_body;
}

function sendHotelBookingEmail($hotel_details, $hotel_name, $email_content_details)
{

    $separator = '<div style="border-bottom:1px solid #ddd;margin:4px 0;"></div>';

    $contact_name = $hotel_details['contact_name'];

    if($contact_name == '' || $contact_name == null){
        $contact_name = "Sir / Madam";
    }

    $checkin  = date("d-m-Y", strtotime($hotel_details['arrival_datetime']));
    $checkout = date("d-m-Y", strtotime($hotel_details['dep_datetime']));

	$nights = $hotel_details['days'];

    $passengers = $hotel_details['passengers'];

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
    <table width="100%" style="margin-top:10px;">
       <tr>
        <td style="font-size:16px;">
            Dear Team
        </td>
    </tr>
        <tr><td>&nbsp;</td></tr>
        <tr>
           <td>
            Please book the hotel as per the below details :
           </td>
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
        <tr>
            <td width="34%">Booking Reference :</td>
            <td>'.$hotel_details['reference_no'].'</td>
        </tr>

        <tr>
            <td>Hotel Name :</td>
            <td>'.$hotel_name.'</td>
        </tr>

        <tr>
            <td>City :</td>
            <td>'.$hotel_details['city_name'].'</td>
        </tr>

        <tr>
            <td>No of Passenger :</td>
            <td>'.$hotel_details['no_of_seats'].'</td>
        </tr>

        <tr>
            <td>Check In Date :</td>
            <td>'.$checkin.'</td>
        </tr>

        <tr>
            <td>Check Out Date :</td>
            <td>'.$checkout.'</td>
        </tr>

	   <tr>
            <td>No of Nights :</td>
            <td>'.$nights.'</td>
        </tr>

    </table><br>';



    $mail_body .= '
    <table width="100%" style="margin-top:15px;">
        <tr>
            <td style="color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">
                Passenger Details
            </td>
        </tr>
    </table>';



			$mail_body .= '
		<table border="1" cellpadding="5" width="100%">
			<thead>
				<tr bgcolor="#785eff" style="color:#fff;">
					<th>Sr No</th>
					<th>Passenger Name</th>
					<th>Contact No</th>
					<th>Email</th>
				</tr>
			</thead>
			<tbody>';

		if(!empty($passengers)){
			$i = 1;
			for($j = 0; $j < count($passengers); $j += 3){
				$name    = isset($passengers[$j]) ? $passengers[$j] : '';
				$contact = isset($passengers[$j+1]) ? $passengers[$j+1] : '';
				$email   = isset($passengers[$j+2]) ? $passengers[$j+2] : '';

				$mail_body .= '
				<tr>
					<td align="center">'.$i++.'</td>
					<td>'.$name.'</td>
					<td>'.$contact.'</td>
					<td>'.$email.'</td>
				</tr>';
			}
		}else{
			$mail_body .= '<tr><td colspan="4" align="center">NA</td></tr>';
		}

		$mail_body .= '</tbody></table><br>';

    $mail_body .= '
    <table width="100%" style="margin-top:10px;">
        <tr>
            <td>
                <br><br>
                Best Regards,<br>
                <b>Cotrav</b><br>
                Phone: +91 97110 67654<br>
                Email: <a href="mailto:hotel@cotrav.co">hotel@cotrav.co</a>
            </td>
        </tr>
    </table>';



    $mail_body .= '</td></tr></table></body></html>';

    return $mail_body;

}



function rejectHotelBankAccountSendEmail($hotel_details, $hotel_name, $rejected_reason)
{
    $hotel_id   = $hotel_details['hotel_id'];
    $hotel_city = $hotel_details['city_name'];
    $hotel_url  = "https://corporate.taxivaxi.com/taxivaxi/edit-hotel/" . $hotel_id;

    $mail_body = MAIL_HEADER;
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td align="center"><img style="width: 100%;max-width:70%;height:auto;" src="https://corporate.taxivaxi.com/image/received.jpg" /></td></tr>
        <tr><td align="center" style="color:#fff;font-size:25px;font-weight:bold;">Bank Account Rejected</td></tr>
    </table>
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td>&nbsp;</td></tr>
    <tr>
        <td style="text-align:center;font-size:12px;">
            Dear '.$hotel_details['added_by_username'].',
        </td>
    </tr>
        <tr><td>&nbsp;</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td width="100%" align="center">Unfortunately, the bank account you submitted has been <b>rejected</b>. Please check the reason below and update your details accordingly.</td></tr>
    </table>

    <table border="0" cellspacing="0" width="100%" style="padding-bottom:5px;font-size:14px;">
       <tr><td width="10%">&nbsp;</td><td width="34%">Hotel Name:</td><td width="10%">&nbsp;</td>
        <td><a href="'.$hotel_url.'" style="color:#007bff;text-decoration:none;font-weight:bold;">'.$hotel_name.'</a></td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Hotel City:</td><td width="10%">&nbsp;</td><td>'.$hotel_city.'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Beneficiary Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_name'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Account Number:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['beneficiary_account_no'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">Bank Name:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['bank_name'].'</td></tr>
        <tr><td width="10%">&nbsp;</td><td width="34%">IFSC Code:</td><td width="10%">&nbsp;</td><td>'.$hotel_details['ifsc_code'].'</td></tr>

        <!-- Rejection Reason -->
        <tr><td width="10%">&nbsp;</td><td width="34%" style="color:#dc3545;font-weight:bold;">Rejected Reason:</td>
        <td width="10%">&nbsp;</td><td style="color:#dc3545;">'.$rejected_reason.'</td></tr>

    </table>
    ';

    $mail_body .= MAIL_FOOTER;
    return $mail_body;
}


function sendSelectedHotelListForTeamBEmail($booking_details, $selected_hotels)
{
    $mail_body = MAIL_HEADER;

    // Header
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Selected Hotel List</h2>
            </td>
        </tr>
    </table>';

    // Intro
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear Team,</td></tr>
        <tr><td style="height:10px;"></td></tr>
        <tr><td style="text-align:center;">The following hotels have been selected for Booking ID: '.htmlspecialchars($booking_details['reference_no']).'</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';

    // Table with extra columns
    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="95%" align="center"
           style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
            <td>Sr No</td>
			  <td>Request Id</td>
            <td>Hotel Name</td>
            <td>City</td>
            <td>Per Night Price (&#8377;)</td>
            <td>Meal Plan</td>
            <td>AC Room</td>
            <td>GST Applicable</td>
            <td>Check In Date</td> 
            <td>Check Out Date</td>
        </tr>';

    if (!empty($selected_hotels)) {
        $srNo = 1; 
        foreach ($selected_hotels as $hotel) {
            $hotel_name      = isset($hotel['hotel_name']) ? $hotel['hotel_name'] : '-';
            $per_night_price = isset($hotel['per_night_price']) ? $hotel['per_night_price'] : '-';
            $meal_plan       = !empty($hotel['meal_plan']) ? $hotel['meal_plan'] : '-';
            $ac_room         = isset($hotel['is_ac_room']) && $hotel['is_ac_room'] == 1 ? 'Yes' : 'No';
            $gst             = isset($hotel['is_vendor_gst']) && $hotel['is_vendor_gst'] == 1 ? 'Yes' : 'No';

            $mail_body .= '<tr>';
            $mail_body .= '<td align="center">'. $srNo++ .'</td>';
			  $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['procurement_id']).'</td>';
            $mail_body .= '<td>'.htmlspecialchars($hotel_name).'</td>';
            $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['city_name']).'</td>';
            $mail_body .= '<td align="center">'.htmlspecialchars(number_format($per_night_price, 2)).'</td>';
            $mail_body .= '<td align="center">'.htmlspecialchars($meal_plan).'</td>';
            $mail_body .= '<td align="center">'.$ac_room.'</td>';
            $mail_body .= '<td align="center">'.$gst.'</td>';
            $mail_body .= '<td align="center">'.date('d-m-Y', strtotime($booking_details['arrival_datetime'])).'</td>';
            $mail_body .= '<td align="center">'.date('d-m-Y', strtotime($booking_details['dep_datetime'])).'</td>';
            $mail_body .= '</tr>';
        }
    } else {
        $mail_body .= '<tr><td colspan="9" align="center">NA</td></tr>';
    }

    $mail_body .= '</table>';
    $mail_body .= '<div style="height:20px;"></div>';
    $mail_body .= MAIL_FOOTER;

    return $mail_body;
}










function sendUpdateddHotelListForTeamBEmail($booking_details, $selected_hotels)
{
    $mail_body = MAIL_HEADER;

    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Updated Hotel List</h2>
            </td>
        </tr>
    </table>';

    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear Team,</td></tr>
        <tr><td style="height:10px;"></td></tr>
        <tr><td style="text-align:center;">The following hotels have been updated for this Booking Id: '.htmlspecialchars($booking_details['reference_no']).'</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';

    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="90%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
		  <td>Request Id</td>
            <td>City</td>
            <td>Nearby Location</td>
            <td>Hotel Name(s)</td>
            <td>Per Night Price</td>
            <td>GST</td>
            <td>Meal Plan</td>
            <td>AC Room</td>
            <td>Check In Date</td>
            <td>Check Out Date</td>
        </tr>';

    foreach ($selected_hotels as $hotel) {
        $mail_body .= '<tr>';
		    $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['procurement_id']).'</td>';
        $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['city_name']).'</td>';
        $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['nearby_location']).'</td>';
        $mail_body .= '<td>'.htmlspecialchars($hotel['hotel_name']).'</td>';

        $mail_body .= '<td>'
                    . 'Old - &#8377;' . number_format($hotel['existing_per_night_price'], 2) . '<br>'
                    . 'New - &#8377;' . number_format($hotel['new_per_night_price'], 2)
                    . '</td>';

        $mail_body .= '<td>'
                    . 'Old - ' . ($hotel['existing_gst'] ? 'Yes' : 'No') . '<br>'
                    . 'New - ' . ($hotel['new_gst'] ? 'Yes' : 'No')
                    . '</td>';

        $mail_body .= '<td>'
                    . 'Old - ' . htmlspecialchars($hotel['existing_meal_plan']) . '<br>'
                    . 'New - ' . htmlspecialchars($hotel['new_meal_plan'])
                    . '</td>';

        $mail_body .= '<td>'
                    . 'Old - ' . ($hotel['existing_is_ac_room'] ? 'Yes' : 'No') . '<br>'
                    . 'New - ' . ($hotel['new_is_ac_room'] ? 'Yes' : 'No')
                    . '</td>';

        $mail_body .= '<td align="center">'.date('d-m-Y', strtotime($booking_details['arrival_datetime'])).'</td>';
        $mail_body .= '<td align="center">'.date('d-m-Y', strtotime($booking_details['dep_datetime'])).'</td>';

        $mail_body .= '</tr>';
    }

    $mail_body .= '</table><div style="height:20px;"></div>';
    $mail_body .= MAIL_FOOTER;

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




function sendCityandPreferedHotelForTeamAEmail($booking_details)
{
    $mail_body = MAIL_HEADER;

    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Selected Hotel List</h2>
            </td>
        </tr>
    </table>';

    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear Team,</td></tr>
        <tr><td style="height:10px;"></td></tr>
<tr>
    <td style="text-align:center;">
        Please select the hotel list for this city and nearby location
    </td>
</tr>

        <tr><td style="height:15px;"></td></tr>
    </table>';

    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="95%" align="center"
           style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
            <td>Sr No</td>
            <td>City</td>
            <td>Preferred Hotel</td>
            <td>Nearby Location</td>
				   <td>Room Type</td>
			  <td>Room Occupancy</td>
		
			    <td>Checkin Date</td>
				  <td>Checkout Date</td>
        </tr>';

    $mail_body .= '<tr>';
    $mail_body .= '<td align="center">1</td>';
    $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['city_name']).'</td>';
    $mail_body .= '<td>'.htmlspecialchars($booking_details['preferred_hotel']).'</td>';
    $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['nearby_location']).'</td>';
	    $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['room_type']).'</td>';
	   $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['room_occupancy']).'</td>';
	      $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['arrival_datetime']).'</td>';
		     $mail_body .= '<td align="center">'.htmlspecialchars($booking_details['dep_datetime']).'</td>';
    $mail_body .= '</tr>';

    $mail_body .= '</table>';
    $mail_body .= '<div style="height:20px;"></div>';
  

    return $mail_body;
}





function sendSelectedHotelListToClientEmail($booking_details, $selected_hotels, $spoc_username)
{
    $mail_body = MAIL_HEADER;

  
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Recommended Hotels for Your Booking</h2>
            </td>
        </tr>
    </table>';

 
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
   <tr><td style="text-align:left;font-size:14px;padding:0 20px;">Dear '.htmlspecialchars($spoc_username).',</td></tr>

        <tr><td style="height:10px;"></td></tr>
        <tr><td style="text-align:left;padding:0 20px;">We are pleased to share a list of carefully selected hotels for your Booking ID: <strong>'.htmlspecialchars($booking_details['reference_no']).'</strong>. Please review the options below and select the hotel that best suits your preference.</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';


    if (!empty($selected_hotels)) {
        $mail_body .= '
        <table border="1" cellspacing="0" cellpadding="8" width="90%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
            <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
                <td>Sr. No.</td>
                <td>Hotel Name</td>

				    <td>AC Room</td>
                <td>Meal Plan</td>
         
                <td>Per Night Price (&#8377;)</td>
                <td>Check In Date</td>
                <td>Check Out Date</td>
            </tr>';

        $sr_no = 1;
        foreach ($selected_hotels as $hotel) {
			   $acRoomText = isset($hotel['is_ac_room']) && $hotel['is_ac_room'] == 1 ? 'Yes' : 'No';
            $mealPlanText = !empty($hotel['meal_plan']) ? $hotel['meal_plan'] : '-';

            $mail_body .= '<tr style="text-align:center;">';
            $mail_body .= '<td>'.$sr_no.'</td>';
            $mail_body .= '<td>'.htmlspecialchars($hotel['hotel_name']).'</td>';
			   $mail_body .= '<td>'.$acRoomText.'</td>';
            $mail_body .= '<td>'.$mealPlanText.'</td>';
    
            $mail_body .= '<td>'.($hotel['total_price'] ? number_format($hotel['total_price'], 2) : '-').'</td>';
            $mail_body .= '<td>'.(!empty($hotel['arrival_datetime']) ? date('d-m-Y', strtotime($hotel['arrival_datetime'])) : '-').'</td>';
            $mail_body .= '<td>'.(!empty($hotel['dep_datetime']) ? date('d-m-Y', strtotime($hotel['dep_datetime'])) : '-').'</td>';
            $mail_body .= '</tr>';
            $sr_no++;
        }

        $mail_body .= '</table><div style="height:20px;"></div>';
    }

   
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td style="text-align:center;font-size:15px;color:#333;padding:0 20px;">
                <strong>Kindly reply with your preferred hotel at the earliest so we can proceed with your booking.</strong>
            </td>
        </tr>
        <tr><td style="height:20px;"></td></tr>
    </table>';

    // Footer
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td style="text-align:center;">We look forward to serving you.<br><strong>Team Taxivaxi</strong></td>
        </tr>
        <tr><td style="height:20px;"></td></tr>
    </table>';

    $mail_body .= MAIL_FOOTER;

    return $mail_body;
}














function hotelBookingCreatedToApprover($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/approval-pending.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Need Approval</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>

							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">Sir/Ma\'am</span></td>
							</tr>

							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received a hotel booking from your team. <br/>We request you to please check the same and take the necessary action (either approve or reject the booking).</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
				if($booking_details['admin_id'] == '1')
					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the hotel.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td></tr></table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}



function hotelBookingApproved($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Approved By Your Company</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>

							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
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


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your booking has been approved successfully by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
				if($booking_details['admin_id'] == '1')
						$mail_body .=	'<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">We at TaxiVaxi will now check and confirm the availability of the Hotels. Once the booking is confirmed by TaxiVaxi, you shall be given the details of the hotel subsequently.</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td></tr></table>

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
		$mail_body .= MAIL_FOOTER;
		return $mail_body;
}



function hotelBookingRejected($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/rejected.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Rejected</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['booking_id'].'</td>
						</tr>
					</table>


						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>

							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
								if($to == 'spoc')
									$mail_body .= $booking_details['user_name'];
								else
									$mail_body .= $booking_details['people_name'];
								$mail_body .= '</span></td>
							</tr>

							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your booking has been rejected by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['auth_reject_reason'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
			if($booking_details['admin_id'] == '1')
					$mail_body .=	'<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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

						$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td></tr></table>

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
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}



function hotelBookingAssigned($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Confirmation from TaxiVaxi</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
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


						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';

								if($to == 'spoc')
									$mail_body .= 'This is to inform you that your hotel booking has been confirmed by TaxiVaxi Corporate Team.<br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that we have received the hotel booking for your travel from your company. <br/>The booking has been confirmed by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:';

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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">City/Area:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['city'].'</td>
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

						<!--<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['room_type_name'].'</td>
							</tr>
						</table>-->

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Hotel Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Address:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_hotel_address'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Hotel Contact: </td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['hotel_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Room Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['assigned_room_type'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Is AC Room:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['is_ac_room'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
			if($booking_details['admin_id'] == '1')
					$mail_body .=	'<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

					$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
								<tr>
									<td width="35%"><hr></td>
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td>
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
	$mail_body .= MAIL_FOOTER;

	return $mail_body;
}

function paymentRequest($booking_details, $payment_records, $current_payment_record)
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
	
	$mail_body = MAIL_HEADER;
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

function paymentConfirmation($booking_details)
{
    $formatted_payment_date = !empty($booking_details['payment_date']) 
        ? date("d/m/Y", strtotime($booking_details['payment_date'])) 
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
			
			$mail_body = $mail_body.'Thank you for your assistance.<br><br>Please call '.$booking_details['username'].' ('.$booking_details['contact_no'].') in case you have any issues regarding the payment.<br><br>Note: Please provide GST Bill in case you have received your complete payment.
			<br><br>Thanks & Regards<br>TaxiVaxi
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}


function hotelCheckoutMail($booking_details)
{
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
                    <br> TaxiVaxi Corporate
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

function bookingDetailsToOperator($booking_details, $employee_details)
{
	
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
			 No Payments will be done by customer, we will pay for the same.<br><br>Please call on the following if you have any Issues:<br>Vinod Singh: 9560073077<br>Ankit: 813037487111/9990045953<br><br>Thanks & Regards<br>TaxiVaxi
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function assignHotelMailToHotel($booking_details)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Confirmation from TaxiVaxi</td>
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
									This is to inform you that one booking from TaxiVaxi Corporate Team.<br/>The details of the booking are mentioned below:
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Hotel Payment Details</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td>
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
	$mail_body .= MAIL_FOOTER;

	return $mail_body;
}

function bookingAssignedToHotel($booking_details, $oes, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Hotel Booking Confirmation from TaxiVaxi</td>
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
									$mail_body .= 'The booking has been confirmed by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:';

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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Payment Details</td>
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
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_HOTEL_NUMBER.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_HOTEL_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_HOTEL_EMAIL.'</td>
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
	$mail_body .= MAIL_FOOTER;

	return $mail_body;
}
?>
