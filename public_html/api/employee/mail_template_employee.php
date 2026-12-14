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