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
            
        $html = '<!DOCTYPE html>
        <html>
        <head>
            <title>Confirmation Voucher</title>
            <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->
        </head>
        <body style="font-family: PT Sans;">
            <table cellpadding="0" cellspacing="0" border="0" style="width: 620px; margin-bottom: 5px;">
                <tr>
                    <td style="width: 160px; text-align: left; vertical-align: middle;">'.$header_left_html.'</td>
                    <td style="width: 50px;">&nbsp;</td>
                    <td style="width: 200px; text-align: center; vertical-align: middle;">'.$header_middle_html.'</td>
                    <td style="width: 50px;">&nbsp;</td>
                    <td style="width: 160px; text-align: right; vertical-align: middle;">'.$header_right_html.'</td>
                </tr>
            </table>
            <table border="1" cellpadding="0" style="width: 620px">
                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tbody>
                        <tr>
                            <td style="width: 30%">
                                <span style="font-size:10px">' . $assign_time . '</span>
                            </td>
                            <td colspan="2">
                                <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <span style="font-size: 10px">'.$email_content_details['from_email_name'].' Booking Id: ' . $booking_ref_no . '</span><br>
                            </td>
                            <td style="width: 37%; text-align: right;">&nbsp;
                                <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
                                <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->
                            </td><!-- LOGO -->
                        </tr>
                    </tbody>
                </table><!-- End of TABLE 1 -->
                <table cellpadding="0" cellspacing="5" style="width: 620px">
                    <tbody>
                        <tr>
                            <td colspan="3"><strong style="font-size: 13px">Dear ' . $person_name . '</strong></td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr bgcolor="'.$email_content_details['header_color_code'].'">
                            <td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">
                                Your Booking is Confirmed
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">
                                <span>Thank You For using '.$email_content_details['site_link'].' to book your hotels.</span><br>
                                <span>For Your Reference,</span><br>
                                <span>Your '.$email_content_details['from_email_name'].' Booking ID is <b>' . $booking_ref_no . '</b></span><br>
                                <span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>
                                <span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>
                            </td>
                            <td width="10px">&nbsp;</td>
                            <td width="300px" style="font-size: 10px;">
                                <span>User Details</span><br>';
                $i = 1;
                foreach ($rlt['People'] as $people) {
                    $html .= '<span><b>Name: </b> ' . $people['people_name'] . '</span><br>';
                    $html .= '<span><b>Email :</b> ' . $people['people_email'] . '</span>';
                    if ($i == $rlt['no_of_seats'] - 1) {
                        $html .= "<br><br>";
                    }
                }
                $html .= '</td>
                        </tr>
                        <tr>
                            <td colspan="3">&nbsp;</td>
                        </tr>
                        <tr>
                            <td colspan="3" bgcolor="'.$email_content_details['footer_color_code'].'" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
                                <span style="font-size: 10px;float: none;">This is your hotel confirmation voucher.</span><br>
                                <span style="font-size: 10px;float: none;">Please make sure to bring a printed copy when you check in at the hotel.</span>
                            </td>
                        </tr>
                    </tbody>
                </table><!-- End of TABLE 2 -->
                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%;">
                    <tbody>
                        <tr>
                            <td colspan="2"><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Details</strong></td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <tr>
                            <td width="200px" style="font-size: 10px;">
                                <span>' . $hotel_name . '</span><br>
                                <span style="margin: 0">' . $hotel_address . '</span><br>
                                <br>
                                <span style="margin: 0">Contact: ' . $hotel_contact . '</span><br>
                                <span style="margin: 0">E-Mail: ' . $hotel_email . '</span>
                            </td>
                            <td width="396px">
                                <table width="400px">
                                    <thead>
                                    <tr style="font-size: 10px; text-align: left">
                                        <th>Check in</th>
                                        <th>Check out</th>
                                        <th>#Nights</th>
                                        <th>Travellers</th>
                                        <th>Is Room AC</th>
                                        <th>Meal Plan</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                        <tr style="font-size: 10px;">
                                            <td>' . $checkin_date . ' <br>(' . $checkin_time . ')</td>
                                            <td>' . $checkout_date . ' <br>(' . $checkout_time . ')</td>
                                            <td>' . $days . '</td>
                                            <td>' . $no_of_seats . '</td>
                                            <td>' . $is_ac_room . '</td>
                                            <td>' . $meal_plan . '</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <br>
                                <span style="font-size: 12px;"><b>Room Type:</b> ' . $room_type . '</span>
                            </td>
                        </tr>
                    </tbody>
                </table><!-- End of TABLE 3 -->
                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Cancellation Policy</strong>
                            <hr style="border: 2px solid #3498DB; margin: 0px">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px;margin: 0;">The Standard cancellation charges will apply as per the contract or as communicated at the time of booking.</span>
                                <!--<ul style="margin: 0;font-size: 10px;">
                                    <li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
                                    <ul>
                                        <li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
                                        <li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
                                        <li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
                                    </ul>
                                    <li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
                                </ul>-->
                            </td>
                        </tr>
                    </tbody>
                </table>
                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">General Hotel Policy</strong>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <ul style="margin: 0;font-size: 10px;">
                                    <li>The Standard check-in time: 12:00 PM</li>
                                    <li>The Standard check-out time: 12:00 PM</li>
                                    <li>Early check-in or late check-out is subject to availability and may incur additional charges.</li>
                                    <li>Any request for early check-in or late check-out must be confirmed directly with the hotel.</li>
                                    <li>All guests are required to present valid ID proof at check-in.</li>
                                    <li>Locals (within a 30 km radius) and unmarried couples are not allowed.</li>
                                    <li>Most hotels do not permit check-in for unmarried or unrelated couples. This decision is at the discretion of hotel management, and no refund will be issued if check-in is denied under such circumstances. </li>
                                    <li>'.$email_content_details['from_email_name'].' is not responsible for any changes in the hotel’s check-in, check-out, or other policies.</li>
                                </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Terms & Conditions</strong>
                            <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td>
                                <span style="font-size: 10px; margin: 0;">'.$email_content_details['from_email_name'].' provides a platform to facilitate transactions between agents, clients, users, and customers.</span>
                                <span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is responsible for:</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>Issuing a valid hotel voucher (accepted by the hotel).</li>
                                        <li>Offering support in case of cancellations.</li>
                                        <li>Providing customer support and assistance if needed.</li>
                                    </ul>
                                <span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is not responsible for:</span>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>Rude behaviour from hotel staff.</li>
                                        <li>Service issues from the agent or hotel.</li>
                                        <li>Hotel cancellations due to unavoidable reasons.</li>
                                    </ul>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                    <tbody>
                        <tr>
                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">'.$email_content_details['from_email_name'].' Contact Information</strong>
                            <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>
                        <!--<tr>
                            <td>
                                <hr style="border: 2px solid #3498DB;">
                            </td>
                        </tr>-->
                        <tr>
                            <td style="display: inline-block;">
                                <span style="font-size: 10px;margin: 0;"><b>Email: </b>'.$email_content_details['support_email'].'</span><br>
                                <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
                            </td>
                        </tr>
                    </tbody>
                </table>
            </table><!-- End of MAIN TABLE -->
        </body>
        </html>';
        return $html;
