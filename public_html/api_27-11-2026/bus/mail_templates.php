<?php

$mail_header = '<html><head><style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';
$mail_footer = '<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td>&nbsp;</td></tr><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td></tr><!--<tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-weight:bold;font-size:17px;line-height:26px;">TaxiVaxi Team</td></tr>--><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" ><a href="https://corporate.taxivaxi.com/" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" ><img src="https://corporate.taxivaxi.com/image/TaxiVaxi_logo.png"><br/><span>Lets go somewhere</span></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>The App</td><td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" ><a href="https://play.google.com/store/apps/details?id=com.taxivaxi.app&hl=en" target="blank" ><img src="https://corporate.taxivaxi.com/image/google-play-store.png"></a></td><td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td><td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" ><a href="https://itunes.apple.com/al/app/taxivaxi/id1059328652?mt=8" target="blank" ><img src="https://corporate.taxivaxi.com/image/apple-app-store.png"></a></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%"bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="235" >&nbsp;</td><td width="5%" ><a href="https://www.facebook.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/facebook_circle.png"></a></td><td width="5%" ><a href="https://twitter.com/taxivaxi_india" target="blank" ><img src="https://corporate.taxivaxi.com/image/twitter_circle.png"></a></td><td width="5%" ><a href="https://www.instagram.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/instagram_circle.png"></a></td><td width="5%" ><a href="https://www.pinterest.com/taxivaxi/" target="blank" ><img src="https://corporate.taxivaxi.com/image/pinterest_circle.png"></a></td><td width="5%" ><a href="mailto:info@taxivaxi.com" target="blank" ><img src="https://corporate.taxivaxi.com/image/webmail_circle.png"></a></td><td width="5%" ><a href="https://www.youtube.com/channel/UCJ0-W32JUlnyMJycidCG9qg" target="blank" ><img src="https://corporate.taxivaxi.com/image/youtube_circle.png"></a></td><td width="235" ></td></tr><tr><td>&nbsp;</td></tr></table><table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;line-height:26px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Address: </span>6/813 Main Market, Mehrauli, New Delhi 110030</td></tr><tr><td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;;line-height:30px;color:#a9a9a9;" ><a href="https://corporate.taxivaxi.com/privacy.html" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Privacy Policy</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >About Us</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Press</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Contact Us</a></td></tr><tr><td>&nbsp;</td></tr></table></td><td></td></tr></table></body></html>';

define("MAIL_HEADER" , $mail_header);
define("MAIL_FOOTER" , $mail_footer);

function bookingDetailsToSpoc_New($booking_details, $n, $user_details, $employee_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$booking_details['name'].'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the travel of your team from you.<br/> The details of your booking are mentioned below:</span></td>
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
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%" >
						<tr>
							<td>&nbsp;</td>
						</tr>
					</table>						
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="35%"><hr></td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
							<td width="35%"><hr></td>
						</tr>
					</table>';	
											
					foreach($oes as $oe)
					{
						$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
					}
				
				if($booking_details['has_auth_level'] == '1')				
					$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability of cars.</td>
							</tr>
						</table>';
						
					$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>	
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

function bookingDetailsToUser_New($booking_details, $n, $user_details, $employee_details, $oes, $oe_name)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$oe_name.'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your travel from your company.<br/> The details of your booking are mentioned below:</span></td>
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
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%" >
						<tr>
							<td>&nbsp;</td>
						</tr>
					</table>						
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="35%"><hr></td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
							<td width="35%"><hr></td>
						</tr>
					</table>';	
											
					foreach($oes as $oe)
					{
						$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
					}
								
				if($booking_details['has_auth_level'] == '1')				
					$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability of cars.</td>
							</tr>
						</table>';
					$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>	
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

function bookingDetailsToAuthone_New($booking_details, $n, $user_details, $employee_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/approval-pending.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Need Approval</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$booking_details['approver_1'].'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your team from your company. <br/>We request you to please check the same and take the necessary action (either approve or reject the booking).</span></td>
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
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%" >
						<tr>
							<td>&nbsp;</td>
						</tr>
					</table>						
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="35%"><hr></td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
							<td width="35%"><hr></td>
						</tr>
					</table>';	
											
					foreach($oes as $oe)
					{
						$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability of cars.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>	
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

function bookingDetailsToAuthtwo_New($booking_details, $n, $user_details, $employee_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/approval-pending.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Need Approval</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">'.$booking_details['approver_2'].'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your team from your company. <br/>We request you to please check the same and take the necessary action (either approve or reject the booking).</span></td>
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
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('l, d F Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
						<tr>
							<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
							<td width="10%">&nbsp;</td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
						</tr>
					</table>
					<table border="0" cellspacing="0" width="100%" >
						<tr>
							<td>&nbsp;</td>
						</tr>
					</table>						
					<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="35%"><hr></td>
							<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
							<td width="35%"><hr></td>
						</tr>
					</table>';	
											
					foreach($oes as $oe)
					{
						$mail_body .= '<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability of cars.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>	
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

function rejectionByTaxivaxiToSpoc($booking_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$booking_details['name'].',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['reference_no'].'<br>Pickup Location          : '.$booking_details['pickup_location'].'<br>Pickup DateTime          : '.$booking_details['pickup_datetime'].'<br>Trip          : '.$booking_details['trip'].'<br>Package          : '.$booking_details['package'].'<br>Car Type          : '.$booking_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.'TaxiVaxi'.'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason of Cancelation:</b></u>'.$booking_details['cancel_reason'].'<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function rejectionByTaxivaxiToEmployee($booking_details, $n, $user_details, $employee_details)
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.'Employee'.',<br><br>We regret to inform that your booking request has been rejected. Please find the details of the following below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['reference_no'].'<br>Pickup Location          : '.$booking_details['pickup_location'].'<br>Pickup DateTime          : '.$booking_details['pickup_datetime'].'<br>Trip          : '.$booking_details['trip'].'<br>Package          : '.$booking_details['package'].'<br>Car Type          : '.$booking_details['car_type'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details;
			$mail_body = $mail_body.'<u><b>Rejected By:</b></u>'.'TaxiVaxi'.'<br><br>';
			$mail_body = $mail_body.'<u><b>Reason of Cancelation:</b></u>'.$booking_details['cancel_reason'].'<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function busBookingCreatedToEmployee($booking_details, $oes, $oe_name)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your travel from your company.<br/> The booking is pending approval from your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_BUS_TRAIN_EMAILS.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_BUS_TRAIN_EMAILS.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
							</tr>
						
							<tr>
								<td width="5%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

function trainBookingCreatedToEmployee($booking_details, $oes, $oe_name)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the railway travel for you from your company.<br/> The booking is pending approval from your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['preferred_trains'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets. </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of tickets shall be shared once the tickets are booked.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

function busBookingCreatedToSPOC($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the travel of your team from you. <br/>The booking has been accepted and assigned by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
							</tr>
						</table>';
						}
						$mail_body.= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_BUS_TRAIN_EMAILS.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_BUS_TRAIN_EMAILS.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
							</tr>
						
							<tr>
								<td width="5%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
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

function trainBookingCreatedToSPOC($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/received.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Received</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the railway booking from you for your team.<br/> The booking is pending approval from your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['preferred_trains'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets. </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of tickets shall be shared once the tickets are booked.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%">
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

function busBookingCreatedToApprover($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/approval-pending.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Need Approval</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your team from your company. <br/>We request you to please check the same and take the necessary action (either approve or reject the booking).</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets.</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Once the booking is accepted by TaxiVaxi, the details shall be shared at least 4 hours prior to the pick-up.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_BUS_TRAIN_EMAILS.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_BUS_TRAIN_EMAILS.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
							</tr>
						
							<tr>
								<td width="5%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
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

function trainBookingCreatedToApprover($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/approval-pending.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Need Approval</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for your team from your company. <br/>We request you to please check the same and take the necessary action (either approve or reject the booking).</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['preferred_trains'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that once the booking is approved, TaxiVaxi will further accept the booking based on availability and book the tickets.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

// Mail to employee and SPOC after approval
function busBookingApproved($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Bus Booking Approved</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
							</tr>
						</table>';
						}
						$mail_body.= '
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of the Bus and Ticket shall be shared at least 4 hours prior to the journey date and time.</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
							</tr>
						
							<tr>
								<td width="5%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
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

function trainBookingApproved($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Approved By Your Company</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">From City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">To City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['preferred_trains'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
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
							</table>
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
								<tr>
									<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
									<td width="10%">&nbsp;</td>
									<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
								</tr>
							</table>
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
								<tr>
									<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
									<td width="10%">&nbsp;</td>
									<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
								</tr>
							</table>
							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
								<tr>
									<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
									<td width="10%">&nbsp;</td>
									<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">We at TaxiVaxi will now check and confirm the availability of the Tickets. Once the booking is confirmed by TaxiVaxi, you shall be given the details of the tickets subsequently.</td>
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
						
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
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

// // Mail to employee and SPOC after approval
// function busBookingRejected($booking_details, $oes, $to, $oe_name = '', $rejected_by = 'approver')
// {
// 	$mail_body = MAIL_HEADER;
// 	$str_by = "";
// 	if($rejected_by == 'approver')
// 		$str_by = 'your approving authority';
// 	else
// 		$str_by = 'TaxiVaxi';
	
// 	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 						<tr>
// 							<td width="auto" align="center" >
// 								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/rejected.jpg" />
// 							</td>
// 						</tr>
// 						<tr>
// 							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Bus Booking Rejected</td>
// 						</tr>
// 						<tr>
// 							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: '.$booking_details['reference_no'].'</td>
// 						</tr>
// 					</table>
				
					
// 						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
						
// 							<tr>
// 								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
// 								if($to == 'spoc')
// 									$mail_body .= $booking_details['user_name'];
// 								else
// 									$mail_body .= $booking_details['people_name'];
// 								$mail_body .= '</span></td>
// 							</tr>
					
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
				
					
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your booking has been rejected by '.$str_by.'. <br/>The details of your booking are mentioned below:</span></td>
// 							</tr>
							
// 						</table>
					
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
					
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td width="35%"><hr></td>
// 								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Booking Details</td>
// 								<td width="35%"><hr></td>
// 							</tr>
// 						</table>
					
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
					
// 						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Booking ID:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['reference_no'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_priority_1'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>

// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td width="35%"><hr></td>
// 								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Spoc Details</td>
// 								<td width="35%"><hr></td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Spoc Employee Id:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_cid'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_name'].'</td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['user_contact'].'</td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$booking_details['email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$booking_details['email'].'</a></td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%" >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
						
// 							<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 								<tr>
// 									<td width="35%"><hr></td>
// 									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Passenger Details</td>
// 									<td width="35%"><hr></td>
// 								</tr>
// 							</table>';
						
// 						foreach($oes as $oe)
// 						{
// 							$mail_body .= '<table border="0" cellspacing="0" width="100%">
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>						
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_name'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_contact'].'</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
// 							<tr>
// 								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
// 								<td width="10%">&nbsp;</td>
// 								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
// 							</tr>
// 						</table>';
// 						}
// 						$mail_body.= '
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>				
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">For any query you can reach us at: </td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
// 						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
// 							</tr>
// 						</table>
						
// 						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
// 							<tr>
// 								<td width="5%" >&nbsp;</td>
// 								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
// 							</tr>
						
// 							<tr>
// 								<td width="5%">&nbsp;</td>
// 								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0px;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
// 							</tr>
// 						</table>

// 						<table border="0" cellspacing="0" width="100%"	 >
// 							<tr>
// 								<td>&nbsp;</td>
// 							</tr>
// 						</table>';
// 	$mail_body .= MAIL_FOOTER;
// 	return $mail_body;
// }

function trainBookingRejected($booking_details, $oes, $to, $oe_name = '', $rejected_by='approver')
{
	$mail_body = MAIL_HEADER;
	$str_by = "";
	if($rejected_by == 'approver')
	{
		$str_by = 'your approving authority';
	}
	else
		$str_by = 'TaxiVaxi';
		
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/rejected.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Rejected</td>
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
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your booking has been rejected by '.$str_by.'. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Reson for Rejection:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_comment'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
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

function taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Taxi Booking Approved</td>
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
									$mail_body .= $booking_details['name'];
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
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
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The details of the Cab and Driver shall be shared at least 4 hours prior to the journey date and time.</td>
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
						
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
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

function taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/rejected.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Taxi Booking Rejected</td>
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
									$mail_body .= $booking_details['name'];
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Car Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['car_type'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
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
						</table><table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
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
						
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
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

function taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Confirmation From TaxiVaxi</td>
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
									$mail_body .= $booking_details['name'];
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the travel of your team. <br/>The booking has been accepted and assigned by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Journey Type</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package'].'</td>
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
								<td width="auto"style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Car Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxi_type_name'].'</td>
							</tr>
						</table>						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Model:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxi_model_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Registration No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxi_reg_no'].'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Driver Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Driver Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['driver_name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Driver Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['driver_contact'].'</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['name'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['corporate_name'].'</td>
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
						</table>';						
						if($oe['has_dummy_email'] == '0')
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
								<tr>
									<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
									<td width="10%">&nbsp;</td>
									<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['people_cid'].'</td>
								</tr>
							</table>';
						}
						
						
							$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
						if($oe['has_dummy_email'] == '0')
						{
							$mail_body .= '<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.$oe['people_email'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.$oe['people_email'].'</a></td>
							</tr>
						</table>';
						}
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
						
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

function taxiBookingAccepted($booking_details, $user_details, $employee_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Confirmation From TaxiVaxi</td>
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
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">';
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the travel of your team. <br/>The booking has been confirmed by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_location'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop Location:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_location'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime'])).'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Journey Type</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Trip:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['trip'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Package:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['package_name'].'</td>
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
								<td width="auto"style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Car Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Model:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pending</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Taxi Registration No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pending</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Driver Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Driver Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pending</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Driver Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pending</td>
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
						
						
						
						<table border="0" cellspacing="0" width="100%" >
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
						</table>';						
							$mail_body .= '<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						</table>';
						
					}
						
					$mail_body .= '<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">The driver and car details shall be shared at least 4 hours prior to the pick-up.</td>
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
						
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['taxivaxi_loc_ot_number'].'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td></tr></table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}

function busBookingAssigned_New($booking_details, $user_details, $oes, $to)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Booking Confirmation from TaxiVaxi</td>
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
									$mail_body .= $booking_details['people_name'];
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
									$mail_body .= 'This is to inform you that we have received the booking for the travel of your team from you. <br/>The booking has been accepted and assigned by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that we have received the booking for your travel from your company. <br/>The booking has been accepted and assigned by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:';
									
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pickup_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>									<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['drop_city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Bus Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['operator_contact'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime_taxivaxi'])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point_taxivaxi'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['bus_type_allocated'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Ticket Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['ticket_number'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">PNR Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pnr_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['seat_number'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td>
							</tr>
						</table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="10%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0;" >TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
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

function trainBookingAssigned($booking_details, $oes, $to, $oe_name = '')
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:25px;font-weight:bold;">Railway Booking Confirmation from TaxiVaxi</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">';
								
								if($to == 'spoc')
									$mail_body .= 'This is to inform you that your railway travel has been confirmed by TaxiVaxi Corporate Team.<br/>The details of your booking are mentioned below:';
								else
									$mail_body .= 'This is to inform you that we have received the railway booking for your travel from your company. <br/>The booking has been confirmed by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:';
									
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['booking_id'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup City:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['from_city'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop City:</td>									<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['to_city'].'</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point'].'</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[1])).'<br>To<br>'.date('d M Y - H:i', strtotime(explode('::',$booking_details['time_range'])[0])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Preferred Trains:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['preferred_trains'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type Requested:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_priority_1'].'</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Train Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['train_name'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Train No.:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['train_number'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.date('d F, Y | h:i A',strtotime($booking_details['pickup_datetime_taxivaxi'])).'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Boarding Point:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['boarding_point_taxivaxi'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Coach Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['coach_type_allocated'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">PNR Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$booking_details['pnr_number'].'</td>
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
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Seat:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['coach_no'].' - '.$oe['seat_no'].'</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.TAXIVAXI_EMAIL.'</td>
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

function testMail()
{
	$mail_body = '<table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;Margin: 0 auto;width: auto;" >
	<tr>
		<td></td>
		<td width="600" >
				
					<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/header.jpg" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:40px;font-weight:bold;">Booking Confirmation</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-weight:bold;padding-top:10px;padding-bottom:50px;">Booking ID: [TVTCS]</td>
						</tr>
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:20px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#feba00;font-weight:bold;">[SPOC]</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that we have received the booking for the travel of your team from you. <br/>The booking has been accepted and assigned by TaxiVaxi Corporate Team. <br/>The details of your booking are mentioned below:</span></td>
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
								<td valign="bottom">[TVTCS6327]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Pickup city:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[Meet Nagar, New Delhi, Delhi, India]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Drop city:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[Meet Nagar, New Delhi, Delhi, India]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bording Point:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[Meet Nagar, New Delhi, Delhi, India]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Journey Date | Time:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[8 July, 2016] | [09:10:00]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bus Type:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[AC Sleeper]</td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#feba00;font-weight:bold;font-size:20px;text-transform:uppercase;">Bus Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[VRL Travels]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Ticket Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[123455]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">PNR Number:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[123455]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Contact:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[9999999999]</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[1252729]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[Ankit Garg]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Company Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[TCS]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;word-wrap: break-word;table-layout: fixed;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:garg.2@tcs.com" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >[garg.2@tcs.com]</a></td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" >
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
							</table>
						
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>						
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Employee Id:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[887653]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Name:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[Praveen Kumar Sharma]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Contact No:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[9958987219]</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;word-wrap: break-word;table-layout: fixed;padding-bottom:5px;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:sharma.praveen@tcs.com" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >[sharma.praveen@tcs.com]</a></td>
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
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td>
								<td width="3%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">[9560073077, 8130374111, 9990045953]</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="20%" >&nbsp;</td>
								<td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td>
								<td width="4%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="mailto:corporate.oe@taxivaxi.com" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >corporate.oe@taxivaxi.com</td>
							</tr>
						</table>
							
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="10%" >&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;">Note:</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="10%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left: 10px;margin-left:0;" >Please note that all the buses are provided by third party operators and not owned by TaxiVaxi.</li></ul></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="10%">&nbsp;</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;"><ul style="font-family:Trebuchet MS, Helvetica, sans-serif;margin-top:0px;" ><li style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:10px;margin-left:0;">TaxiVaxi takes no responsibility of any baggage of the passenger left in the vehicle.</li></ul></td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-weight:bold;font-size:17px;line-height:26px;">TaxiVaxi Team</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" >
									<a href="https://corporate.taxivaxi.com/" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" >
										<img src="https://corporate.taxivaxi.com/image/TaxiVaxi_logo.png"><br/>
										<span>Lets go somewhere</span>
									</a>
								</td>
							</tr>
							
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							
							<tr>
								<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;text-transform:uppercase;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;font-size:15px;">Download<br/>The App</td>
								<td width="1%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-right:5px;" >
									<a href="https://play.google.com/store/apps/details?id=com.taxivaxi.app&hl=en" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/google-play-store.png">
									</a>
								</td>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;width:0.1%;border-left:2px solid #000;" ></td>
								<td width="" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-left:5px;" >
									<a href="https://itunes.apple.com/al/app/taxivaxi/id1059328652?mt=8" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/apple-app-store.png">
									</a>
								</td>
							</tr>
						
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="235" >&nbsp;</td>
								<td width="5%" >
									<a href="https://www.facebook.com/taxivaxi/" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/facebook_circle.png">
									</a>
								</td>
								<td width="5%" >
									<a href="https://twitter.com/taxivaxi_india" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/twitter_circle.png">
									</a>
								</td>
								<td width="5%" >
									<a href="https://www.instagram.com/taxivaxi/" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/instagram_circle.png">
									</a>
								</td>
								<td width="5%" >
									<a href="https://www.pinterest.com/taxivaxi/" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/pinterest_circle.png">
									</a>
								</td>
								<td width="5%" >
									<a href="mailto:info@taxivaxi.com" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/webmail_circle.png">
									</a>
								</td>
								<td width="5%" >
									<a href="https://www.youtube.com/channel/UCJ0-W32JUlnyMJycidCG9qg" target="blank" >
										<img src="https://corporate.taxivaxi.com/image/youtube_circle.png">
									</a>
								</td>
								<td width="235" ></td>
							</tr>
						
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						
						<table border="0" cellspacing="0" width="100%"	bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="5%" >&nbsp;</td>
								<td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:right;font-size:14px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Customer Care: </span>011 39595267<br/>022 33836163</td>
								<td width="2%" >&nbsp;</td>
								<td width="30%" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:left;font-size:14px;" valign="top" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Email: </span><a href="mailto:info@taxivaxi.com" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;"  >info@taxivaxi.com</a></td>
							</tr>
						</table>
						
						
						<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;line-height:26px;" ><span style="font-family:Trebuchet MS, Helvetica, sans-serif;font-weight:bold;">Address: </span>6/813 Main Market, Mehrauli, New Delhi 110030</td>
							</tr>
						
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;;line-height:30px;color:#a9a9a9;" ><a href="https://corporate.taxivaxi.com/privacy.html" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Privacy Policy</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >About Us</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Press</a> | <a href="#" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#a9a9a9;" >Contact Us</a></td>
							</tr>
						
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
		</td>
		<td></td>
	</tr>
</table>';

return $mail_body;
}
function BusBookingAcceptRejectToSpoc($booking_details, $user_details, $employee_details, $status = 'accepted', $by = 'Approver1/2')
{
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$booking_details['user_name'].',<br><br>The booking with following details has been '.$status.' by '.$by. '.<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['booking_id'].'<br>Pickup City          : '.$booking_details['pickup_city'].'<br>Drop City          : '.$booking_details['drop_city'].'<br>Journey Date          : '.$booking_details['date_of_journey'].'<br>Bus Type          : '.$booking_details['bus_type_priority_1'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.'<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function busBookingCreated($booking_details, $user_details, $employee_details, $to = 'spoc')
{
	switch($to)
	{
		case 'spoc':
		{
			$start_text = "TaxiVaxi is India’s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you. The details of your booking are mentioned below:";
			$end_text = 'Please note that once your booking request is approved, TaxiVaxi will further accept the booking based on availability of cars.<br><br>Once the booking is accepted by TaxiVaxi, the driver and car details shall be shared with you shortly.<br><br>For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate.oe@taxivaxi.com';
			$name = $booking_details['user_name'];
			$approver_text = '<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';
			break;
		}
		case 'approver1':
		{
			$start_text = "A booking has come from your team. We request you to please check the same and approve.";
			$end_text = 'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com';
			$name = $booking_details['approver1_name'];
			$approver_text = '<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			break;
		}
		case 'approver2':
		{
			$start_text = "A booking has come from your team. We request you to please check the same and approve.";
			$end_text = 'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com';
			$name = $booking_details['approver2_name'];
			$approver_text = '<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			break;
		}
	}
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			Dear '.$name.',<br><br>'.$start_text.'<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID:          '.$booking_details['booking_id'].'<br>Pickup City          : '.$booking_details['pickup_city'].'<br>Drop City          : '.$booking_details['drop_city'].'<br>Journey Date          : '.$booking_details['date_of_journey'].'<br>Bus Type          : '.$booking_details['bus_type_priority_1'].'<br><br>'.
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.$approver_text;
			$mail_body = $mail_body.$end_text.'
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function busBookingAssigned($booking_details, $user_details, $employee_details, $to = 'spoc')
{
	$journey_datetime = $booking_details['pickup_datetime_taxivaxi'];
	$journey_datetime = date("d-M-Y h:i a", strtotime($journey_datetime));
	$journey_date = explode(" ",$journey_datetime)[0];
	$journey_time = explode(" ",$journey_datetime)[1]." ".explode(" ",$journey_datetime)[2];
	
	switch($to)
	{
		case 'spoc':
		{
			$name = $booking_details['user_name'];
			$approver_text = '<u><b>Approval Status:</b></u><br>Approver 1: '.'Pending'.'<br>Approver 2: '.'Pending'.'<br><br>';
			break;
		}
		case 'employee':
		{
			$name = $booking_details['people_name'];
			$approver_text = '<u><b>Approval Matrix:</b></u><br>Approver 1: '.$booking_details['approver1_name'].'<br>Approver 2: '.$booking_details['approver2_name'].'<br><br>';
			break;
		}
	}
	
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div style="border: solid 1px #222; width:600px; border-radius: 10px; padding: 5px">
			<div style="text-align: center;">
				<img src="http://taxivaxi.in/corporate/images/company_logos/logo_corporate.png" width="150px" /><br>
				<span>Let\'s Go Somewhere...</span>
			</div>
			<hr>
			Dear '.$name.',<br><br>TaxiVaxi is India\'s first marketplace for booking Radio Taxi, Tour taxi, Self Drive cars and carpooling on one platform.<br><br>TaxiVaxi corporate is India’s first corporate solution which allows cash less and paperless travel for corporate travellers and allow booking Radio Taxi and Outstation taxi on one platform.<br><br>This is to inform you that we have received the booking from you for your corporate travel. The details of your booking are mentioned below:<br><br>
			<u><b>Booking Details:</b></u><br>Booking ID: '.$booking_details['reference_no'].'<br>Pickup City          : '.$booking_details['pickup_city'].'<br>Drop City         : '.$booking_details['drop_city'].'<br>Journey Date: '.$journey_date.'<br>Journey Time: '.$journey_time.'<br>Boarding Point: '.$booking_details['boarding_point_taxivaxi'].'<br><br>'.
			'<u><b>Ticket Details</b></u><br>Ticket #:'.$booking_details['ticket_number'].'<br>PNR #: '.$booking_details['pnr_number'].'<br>Seat No.: '.$booking_details['seat_number'].'<br><br>'.
			'<u><b>Bus Details:</b></u><br>Bus Type: '.$booking_details['bus_type_allocated'].'<br><br>'.
			'<u><b>Operator Details:</b></u><br>Operator Name          : '.$booking_details['operator_name'].'<br>Operator Contact          : '.$booking_details['operator_contact'].'<br><br>'.
			
			
			'<u><b>Spoc Details:</b></u><br>';
			$mail_body = $mail_body.$user_details;
			$mail_body = $mail_body.'<u><b>Employee Details:</b></u><br>';
			$mail_body = $mail_body.$employee_details.'<br><br>';
			//$mail_body = $mail_body.$approver_text;
			$mail_body = $mail_body.'For any query you can reach us at '.TAXIVAXI_NUMBER.'or mail us at '.TAXIVAXI_EMAIL.'.<br><br>Best Regards,<br>TaxiVaxi Team<br>corporate@taxivaxi.com
		</div>
		
	</body>
	</html>';
	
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

function busBookingRejected($booking_details, $oes)
{
	$mail_body = MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="https://corporate.taxivaxi.com/image/Bus.png" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Booking Rejected</td>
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
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#785eff;font-weight:bold;">'.$booking_details['user_name'].'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that your bus booking request has been rejected by your approving authority. <br/>The details of your booking are mentioned below:</span></td>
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">Booking Details</td>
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
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'. $booking_details['auth_reject_reason'] .'</td>
								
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
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">Spoc Details</td>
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
									<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:#785eff;font-weight:bold;font-size:16px;text-transform:uppercase;">Passenger Details</td>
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
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Age:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['age'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Gender:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['gender'].'</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:12px;" >
							<tr>
								<td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">ID Proof:</td>
								<td width="10%">&nbsp;</td>
								<td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$oe['id_proof_type'].' ('.$oe['id_proof_no'].')</td>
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
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Please note that this email is not monitored, so any replies will not be received. For any query you can reach us at: </td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
						<table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Phone:</td><td width="3%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.TAXIVAXI_BUS_TRN_NUMBER.'</td></tr></table><table border="0" cellspacing="0" width="100%"style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" ><tr><td width="20%" >&nbsp;</td><td width="5%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Email:</td><td width="4%">&nbsp;</td><td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;"><a href="'.CT_TAXIVAXI_EMAIL.'" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none; color:#000;" >'.CT_TAXIVAXI_EMAIL.'</td></tr></table>
							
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
						
					

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= MAIL_FOOTER;
	return $mail_body;
}
?>