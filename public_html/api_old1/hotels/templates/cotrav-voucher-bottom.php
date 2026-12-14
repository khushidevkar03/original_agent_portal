<?php

        $city = $rlt['city'];
        $booking_ref_no = $rlt['reference_no'];
        $voucher_no = $rlt['voucher_number'];
        $room_type = $rlt['assigned_room_type'];
        $hotel_name = $rlt['assigned_hotel'];
        $hotel_address = $rlt['assigned_hotel_address'];
        $room_occupancy = $rlt['room_occupancy'];
        $hotel_contact = $rlt['hotel_contact'];
        $hotel_email = $rlt['hotel_email'];
        $checkin_date = $rlt['arrival_datetime'];
        $pickup_datetime_taxivaxi = $rlt['arrival_datetime'];
        $checkin_date = date('d-m-Y', strtotime($rlt['arrival_datetime']));
        $checkin_time = date('h:i A', strtotime($rlt['arrival_datetime']));
        $checkout_date = date('d-m-Y', strtotime($rlt['dep_datetime']));
        $checkout_time = date('h:i A', strtotime($rlt['dep_datetime']));
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));
        $person_name = $rlt['people_name'];
        $person_contact = $rlt['people_contact'];
        $person_email = $rlt['people_email'];
        $no_of_seats = $rlt['no_of_seats'];
        $days = $rlt['days'];
        $agent_booking_id = $rlt['agent_id'];
        $is_ac_room = $rlt['is_ac_room'];
        $daily_breakfast = $rlt['daily_breakfast'];
        $meal_plan = $rlt['meal_plan'];
        $admin_id = $rlt['admin_id'];
        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
        
        $use_cotrav_logo = 0;
        $sql_admin_logo = mysqli_query($this->db, "SELECT use_cotrav_logo FROM admins WHERE id = '$admin_id'");
        if (mysqli_num_rows($sql_admin_logo) > 0) {
            $admin_logo_row = mysqli_fetch_assoc($sql_admin_logo);
            $use_cotrav_logo = intval($admin_logo_row['use_cotrav_logo']);
        }
        $main_entity_logo = !empty($email_content_details['main_entity_logo']) ? $email_content_details['main_entity_logo'] : '';
        $client_icon = !empty($email_content_details['icon']) ? $email_content_details['icon'] : '';

        $header_left_html = ($use_cotrav_logo == 1)
            ? '<img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" alt="Cotrav" style="max-height:50px;">'
            : '&nbsp;';
        $header_middle_html = !empty($main_entity_logo)
            ? '<img src="' . $main_entity_logo . '" alt="Main Entity Logo" style="max-height:50px;">'
            : '&nbsp;';
        $header_right_html = !empty($client_icon)
            ? '<img src="' . $client_icon . '" alt="Client Logo" style="max-height:50px;">'
            : '&nbsp;';
            
$header_color = '#6c63ff';

$html = '<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8"/>
<style>
    body { font-family: dejavusans; font-size:11px; }
    p { margin:0 0 6px; }
    li { margin-bottom:3px; }
</style>
</head>
<body>

<!-- HEADER -->
<table width="100%">
<tr>
    <td width="33%">'.$header_left_html.'</td>
    <td width="34%" align="center">'.$header_middle_html.'</td>
    <td width="33%" align="right">'.$header_right_html.'</td>
</tr>
</table>

<!-- TITLE -->
<p align="center" style="font-size:20px; font-weight:bold; color:'.$header_color.';">
BOOKING VOUCHER
</p>

<!-- BOOKING ID -->
<table width="100%">
<tr>
<td align="center">
    <table>
        <tr>
            <td style="
                background-color:'.$header_color.';
                color:#fff;
                padding:8px 25px;
                font-weight:bold;
            ">
                Booking ID: '.$booking_ref_no.'
            </td>
        </tr>
    </table>
</td>
</tr>
</table>

<p align="center">Booked on: '.$assign_time.'</p>

<!-- HOTEL CARD -->
<table width="100%" cellpadding="0" cellspacing="0" style="border:2px solid '.$header_color.'; border-radius:12px;">
<tr>

    <!-- LEFT SECTION -->
    <td width="75%" style="padding:20px;">

        <!-- HOTEL NAME -->
        <div style="font-size:20px; color:'.$header_color.'; font-weight:bold;">
            '.$hotel_name.'
        </div>

        <!-- LINE -->
        <div style="height:1px; background:#ddd; margin:8px 0;"></div>

        <!-- ADDRESS -->
        <div style="font-size:11px; line-height:16px;">
            '.$hotel_address.'
        </div>

        <!-- LINE -->
        <div style="height:1px; background:#ddd; margin:8px 0;"></div>

        <!-- CONTACT ROW -->
        <table cellpadding="3">
            <tr>
                <td style="color:'.$header_color.'; font-size:14px;">☎</td>
                <td style="font-weight:bold;">'.$hotel_contact.'</td>

                <td width="20"></td>

                <td style="color:'.$header_color.'; font-size:14px;">✉</td>
                <td style="font-weight:bold;">'.$hotel_email.'</td>
            </tr>
        </table>

    </td>

    <!-- RIGHT SECTION -->
    <td width="25%" valign="top" style="border-left:2px solid '.$header_color.'; padding:0;">

        <!-- TOP BADGE -->
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td align="right">
                    <div style="
                        background:'.$header_color.';
                        color:#fff;
                        font-size:11px;
                        padding:6px 10px;
                        font-weight:bold;
                        border-bottom-left-radius:10px;
                    ">
                        ✔ CONFIRMED
                    </div>
                </td>
            </tr>
        </table>

        <!-- ICON CENTER -->
        <table width="100%" height="120" cellpadding="0" cellspacing="0">
            <tr>
                <td align="center" valign="middle">

                    <div style="font-size:38px; color:'.$header_color.';">
                        📍
                    </div>

                    <div style="font-size:11px; color:'.$header_color.';">
                        Google Location
                    </div>

                </td>
            </tr>
        </table>

    </td>

</tr>
</table>

<!-- ATTENDEE -->
<p>
'.$person_name.' |
<span style="color:'.$header_color.';">✉</span> '.$person_email.'
</p>

<!-- ROOM BOX -->
<table width="100%" cellpadding="6" style="border:2px solid '.$header_color.';">
<tr>
<td colspan="2">
<b style="color:'.$header_color.';">
Room '.$room_occupancy.' - '.$room_type.' ('.$meal_plan.')
</b>
</td>
</tr>

<tr>
<td>
Check-in: '.$checkin_date.' '.$checkin_time.'
</td>

<td>
Check-out: '.$checkout_date.' '.$checkout_time.'
</td>
</tr>
</table>

<!-- GUEST DETAILS -->
<table width="100%" cellpadding="6" style="border:2px solid '.$header_color.'; border-top:0;">
<tr>
<td>'.$person_name.'</td>
<td>M/F: '.$room_type.'</td>
<td><span style="color:'.$header_color.';">✉</span> '.$person_email.'</td>
<td><span style="color:'.$header_color.';">☎</span> '.$person_contact.'</td>
</tr>
</table>

<!-- POLICY -->
<p><b>General Hotel Policy</b></p>
<ul>
<li>The Standard check-in time: 11:00 AM</li>
<li>The Standard check-out time: 11:00 AM</li>
<li>Early check-in or late check-out is subject to availability.</li>
<li>Booking is non-refundable once confirmed.</li>
<li>Valid ID proof required at check-in.</li>
</ul>

<!-- SUPPORT -->
<p><b>Support</b></p>
<p><span style="color:'.$header_color.';">☎</span> +91 8840165393</p>
<p><span style="color:'.$header_color.';">✉</span> nistha.tiwari@cotrav.co</p>

<!-- FOOTER -->
<div>
<img src="https://aws-taxivaxi-bucket.s3.us-east-2.amazonaws.com/cotravin_assets/Footer.png">
</div>

</body>
</html>';

$html_top = '
    <table width="100%">
    <tr>
        <td width="33%">'.$header_left_html.'</td>
        <td width="34%" align="center">'.$header_middle_html.'</td>
        <td width="33%" align="right">'.$header_right_html.'</td>
    </tr>
    </table>

    <p align="center" style="font-size:20px; font-weight:bold; color:'.$header_color.';">
    BOOKING VOUCHER
    </p>

    <table width="100%">
    <tr>
    <td align="center">
        <table>
            <tr>
                <td style="background-color:'.$header_color.'; color:#fff; padding:8px 25px;">
                    Booking ID: '.$rlt['reference_no'].'
                </td>
            </tr>
        </table>
    </td>
    </tr>
    </table>

    <p align="center">Booked on: '.date('d-m-Y', strtotime($rlt['taxivaxi_assign_time'])).'</p>
    <br><br>
    ';

    // ================= BOTTOM HTML =================
    $html_bottom = '

    <p>'.$rlt['people_name'].' | ✉ '.$rlt['people_email'].'</p>

    <table width="100%" cellpadding="6" style="border:2px solid '.$header_color.';">
    <tr>
    <td colspan="2">
    <b style="color:'.$header_color.';">
    Room '.$rlt['room_occupancy'].' - '.$rlt['assigned_room_type'].'
    </b>
    </td>
    </tr>

    <tr>
    <td>
    Check-in: '.date('d-m-Y', strtotime($rlt['arrival_datetime'])).'
    </td>

    <td>
    Check-out: '.date('d-m-Y', strtotime($rlt['dep_datetime'])).'
    </td>
    </tr>
    </table>

    <br>

    <p><b>Guest Details</b></p>

    <table width="100%" cellpadding="6" style="border:2px solid '.$header_color.';">
    <tr>
    <td>'.$rlt['people_name'].'</td>
    <td>'.$rlt['people_email'].'</td>
    <td>'.$rlt['people_contact'].'</td>
    </tr>
    </table>

    <br>

    <p><b>Support</b></p>
    <p>☎ +91 8840165393</p>
    <p>✉ nistha.tiwari@cotrav.co</p>
    ';

        return $html_bottom;
    //     return [
    //     'top' => $html_top,
    //     'bottom' => $html_bottom
    // ];