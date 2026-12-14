<?php

ini_set('memory_limit', '-1');

header("Access-Control-Allow-Origin: *");

//header('Content-Type: text/html; charset=utf-8');

error_reporting(E_ERROR | E_PARSE);

// ini_set('display_errors', '1');

require_once '../tcpdf/tcpdf.php';

require "../api2pdf.php";

include "../common.php";

include "mail_templates.php";

// include "ct_mail_templates.php";

include "updated_ct_mail_templates.php";

require_once "../db.php";

include "../GCM.php";

require_once "../Rest.inc.php";

// require_once '../phpMailer/class.phpmailer.php';

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");

define("BASE_URL", "https://corporate.taxivaxi.com/");

define("TAXIVAXI_HOTEL_NUMBER", "8800471679");  //Siddharth and Shubham for Non-TCS

define("TAXIVAXI_TCS_HOTEL_NUMBER", "8826241886"); //Anjasha for TCS

define("TAXIVAXI_HOTEL_EMAIL", "hotel@taxivaxi.com");

define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

use Razorpay\Api\Api;

class HOTELS extends REST

{

    public $data = "";

    private $db = null;

    public function __construct()

    {

        parent::__construct(); // Init parent contructor

        $this->dbConnect(); // Initiate Database connection

    }

    public function __destruct()

    {

        $this->dbClose(); // Initiate Database connection

    }

    /*

     *  Database connection

     */

    private function dbConnect()

    {

        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);

        if ($this->db) {

            mysqli_select_db($this->db, DB);

        }

    }

    private function dbClose()

    {

        mysqli_close($this->db);

    }

    /*

     * Public method for access api.

     * This method dynamically call the method based on the query string

     *

     */

    public function processApi()

    {

        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));

        if ((int) method_exists($this, $func) > 0) {

            $this->$func();

        } else {

            $this->response('', 404);

        }

        // If the method not exist with in this class, response would be "Page not found".

    }

    public function get_base_url()

    {

        $base_url = "http://";

        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {

            $base_url = "https://";

        }

        $base_url .= $_SERVER["SERVER_NAME"];

        return $base_url;

    }

    public function get_image_url()

    {

        $base_url = "http://";

        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {

            $base_url = "https://";

        }

        $base_url .= $_SERVER["SERVER_NAME"] . "/images/";

        return $base_url;

    }

    public function createVoucherHTML($rlt)

    {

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

        $html = '<!DOCTYPE html>

        <html>

        <head>

            <title>Confirmation Voucher</title>

            <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->

        </head>

        <body style="font-family: PT Sans;">

            <table border="1" cellpadding="0" style="width: 620px">

                <table cellpadding="0" cellspacing="5" style="width: 620px">

                    <tr>

                        <td style="width: 30%">

                            <span style="font-size:10px">' . $assign_time . '</span>

                        </td>

                        <td colspan="2">

                            <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>

                        </td>

                    </tr>

                    <tr>

                        <td>

                            <span style="font-size: 10px">Taxivaxi Booking Id: ' . $booking_ref_no . '</span><br>

                        </td>

                        <td>&nbsp;</td>

                        <td style="width: 37%; text-align: right;">&nbsp;

                            <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>

                            <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->

                        </td><!-- LOGO -->

                    </tr>

                </table><!-- End of TABLE 1 -->

                <table cellpadding="0" cellspacing="5" style="width: 620px">

                    <tbody>

                        <tr>

                            <td colspan="3"><strong style="font-size: 13px">Dear ' . $person_name . '</strong></td>

                        </tr>

                        <tr>

                            <td colspan="3">&nbsp;</td>

                        </tr>

                        <tr bgcolor="#bd8100">

                            <td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">

                                Your Booking is Confirmed

                            </td>

                        </tr>

                        <tr>

                            <td colspan="3">&nbsp;</td>

                        </tr>

                        <tr>

                            <td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">

                                <span>Thank You For using Taxivaxi.com to book your hotels.</span><br>

                                <span>For Your Reference,</span><br>

                                <span>Your TaxiVaxi Booking ID is <b>' . $booking_ref_no . '</b></span><br>

                                <span>Agent Booking ID is <b>' . $agent_booking_id . '</b></span><br>

                                <span>Your Voucher ID(To be Used at the Hotel) is <b>' . $voucher_no . '</b></span><br><br>

                            </td>

                            <td width="10px">&nbsp;</td>

                            <td width="180px" style="font-size: 10px;">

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

                            <td colspan="3" bgcolor="#fff9e8" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">

                                <span style="font-size: 10px;float: none;">THIS IS YOUR HOTEL CONFIRMATION VOUCHER</span><br>

                                <span style="font-size: 10px;float: none;">A PRINTED COPY OF THIS MUST BE PRESENTED AT THE HOTEL AT THE TIME OF CHECK-IN</span>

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

                                <!--<span style="margin: 0">Mall Road, Shimla</span><br>-->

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

                                <span style="font-size: 10px;margin: 0;">The standard cancellation charges shall be applicable as per the contract or as conveyed at the time of booking.</span>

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

                                    <li>The standard checkin time is 12:00 PM and the standard checkout time is 12:00 PM. Early checkin or late checkout is strictly subjected to availability and may be chargeable by the hotel. Any early checkin or late checkout request must be directed and reconfirmed with hotel directly.</li>

                                    <li>Valid ID proof is required at the time of check in for all guests.</li>

                                    <li>Locals and unmarried couples are not allowed ( 30 KM area radius from hotel take as a local area).</li>

                                    <li>Most hotels do not allow unmarried / unrelated couples to checkin.</li>

                                    <li>This is at full discretion of the hotel management. No refund would be applicable in case the hotel denies checkin under such circumstances .</li>

                                    <li>In case the hotel policy changes for check-in or check-out or any other services, TaxiVaxi takes no responsibility of the same.</li>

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

                                <span style="font-size: 10px; margin: 0;">TaxiVaxi only provides a platform to enable transaction between agent, clients, users & agent\'s customers.</span>

                                <span style="font-size: 12px;margin: 0;">Platform is responsible for</span>

                                    <ul style="margin: 0;font-size: 10px;">

                                        <li>Issuing a valid hotel voucher (a voucher that should be accepted by the hotel).</li>

                                        <li>Providing support in the event of cancellation.</li>

                                        <li>Providing customer support and information in case of any inconvenience.</li>

                                    </ul>

                                <span style="font-size: 12px;margin: 0;">Platform is not responsible for</span>

                                    <ul style="margin: 0;font-size: 10px;">

                                        <li>The hotel employees being rude.</li>

                                        <li>Deficiency in service by agent or hotel.</li>

                                        <li>The hotel canceling the booking due to unavoidable reasons.</li>

                                    </ul>

                            </td>

                        </tr>

                    </tbody>

                </table>

                <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">

                    <tbody>

                        <tr>

                            <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">TaxiVaxi Contact Information</strong>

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

                                <span style="font-size: 10px;margin: 0;"><b>Email: </b>hotel@taxivaxi.com</span><br>

                                <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->

                            </td>

                        </tr>

                    </tbody>

                </table>

            </table><!-- End of MAIN TABLE -->

        </body>

        </html>';

        return $html;

    }

    public function createCotravVoucherHTML($rlt)

    {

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

        $email_content_details = $this->getEmailContentData($admin_id);

        $html = '<!DOCTYPE html>

        <html>

        <head>

            <title>Confirmation Voucher</title>

            <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->

        </head>

        <body style="font-family: PT Sans;">

                    <tr>

                        <td colspan="3" style="text-align:right">

                            <img src="'.$email_content_details['icon'].'" width="200">

                        </td>

                    </tr>

            <table border="1" cellpadding="0" style="width: 620px">

                <table cellpadding="0" cellspacing="5" style="width: 620px">

                    <tr>

                        <td style="width: 30%">

                            <span style="font-size:10px">' . $assign_time . '</span>

                        </td>

                        <td colspan="2">

                            <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>

                        </td>

                    </tr>

                    <tr>

                        <td>

                            <span style="font-size: 10px">'.$email_content_details['from_email_name'].' Booking Id: ' . $booking_ref_no . '</span><br>

                        </td>

                        <td>&nbsp;</td>

                        <td style="width: 37%; text-align: right;">&nbsp;

                            <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>

                            <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->

                        </td><!-- LOGO -->

                    </tr>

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

    }

    public function createBillHTML($rlt)

    {

        $html = '<!DOCTYPE html>

		<html>

		<head>

			<title>Local Invoice</title>

		</head>

		<body style="font-family: Arial;">

			<div style="font-size:9px;">

				<table border="0" cellspacing="0" cellpadding="0">

					<tbody>

						<tr>

							<td colspan="4">

								<img src="taxi-head-format.png">

							</td>

						</tr>

					</tbody>

				</table>

				<div style="border-left: 1px solid #444;border-right: 1px solid #444;border-bottom: 1px solid #444;">

					<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">

						<tbody>

							<tr align="center">

								<td colspan="4">

									<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">INVOICE</p>

								</td>

							</tr>

							<tr>

								<td width="50%" style="border-right: 1px solid #444;">

									<table width="100%" style="">

										<tbody>

											<tr>

												<th align="left" width="40%;">BILLED BY : </th>

												<td width="60%;">BAI Infosolutions Private Limited<br>

													1/1075/1/2 GF 4, Mehrauli<br>

													New Delhi 110030<br>

													India

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">BILL DATE : </th>

												<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">BILL NUMBER : </th>

												<td width="60%;">' . $rlt['bill_reference_no'] . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">GSTIN : </th>

												<td width="60%;">07AAGCB3556P1Z7</td>

											</tr>

											<tr>

												<th align="left" width="40%;">Pan Number : </th>

												<td>AAGCB3556P</td>

											</tr>

											<tr>

												<th align="left" width="40%;">CIN Number : </th>

												<td width="60%;">U72200DL2015PTC283027</td>

											</tr>

										</tbody>

									</table>

								</td>

								<td width="50%">

									<table width="100%" style="">

										<tbody>

											<tr>

												<th align="left" width="40%;">BILL TO : </th>

												<td width="60%;">' . $rlt['billing_entity'] . '<br>

												' . $rlt['billing_address'] . '

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">GSTIN : </th>

												<td width="60%;">' . $rlt['gst_id'] . '

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">Booked By : </th>

												<td width="60%;">' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">HSN/SAC Code : </th>

												<td width="60%;">998559</td>

											</tr>

										</tbody>

									</table>

								</td>

							</tr>

							<tr align="center">

								<td colspan="2">

									<p style="margin: 3px 0;">USAGE TYPE: <b>Hotel</b></p>

								</td>

							</tr>

							<tr align="center">

								<td colspan="2">

									<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b></p>

								</td>

							</tr>

						</tbody>

					</table>

					<div>

						<table border="0" style="" cellpadding="0" cellspacing="0">

							<tbody>

								<tr>

									<td width="50%" style="">

										<table width="100%" style="padding-left:5px;">

											<tbody>

												<!--<tr>

													<th align="left" width="50%;">Booking Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['booking_date'])) . '</td>

												</tr>-->

												<tr>

													<th align="left" width="50%;">Check-In Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['arrival_datetime'])) . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Check-Out Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['dep_datetime'])) . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">City</th>

													<td width="50%;">' . $rlt['city'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">No. Of Nights</th>

													<td width="50%;">' . $rlt['days'] . '</td>

												</tr>

											</tbody>

										</table>

									</td>

									<td width="50%">

										<table width="100%" style="">

											<tbody>

												<tr>

													<th align="left" width="50%;">Hotel Name</th>

													<td width="50%;">' . $rlt['assigned_hotel'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Room Type</th>

													<td width="50%;">' . $rlt['assigned_room_type'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Guest Name</th>

													<td>' . $rlt['people_name'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Guest Contact</th>

													<td width="50%;">' . $rlt['people_contact'] . '</td>

												</tr>

											</tbody>

										</table>

									</td>

								</tr>

							</tbody>

						</table>

					</div>

					<div style="margin: 1% 0;">

						<table border="0">

							<tbody>

								<tr>

									<td width="50%" style="">

										<table width="100%" style="padding-left:5px;">

											<tbody>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

											</tbody>

										</table>

									</td>

									<td width="50%">

										<table width="100%" style="">

											<tbody>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

											</tbody>

										</table>

									</td>

								</tr>

							</tbody>

						</table>

					</div>

					<div>

						<table border="0" style="padding-left:5px;">

							<tr></tr>

							<tr>

								<th align="left">Tarrif (Per Night) [In INR]</th>

								<td>' . $rlt['per_night_price'] . '</td>

							</tr>

							<tr>

								<th align="left">No. Of Nights</th>

								<td>' . $rlt['days'] . '</td>

							</tr>

							<tr>

								<th align="left">Total Room Price [In INR]</th>

								<td>' . number_format(round($rlt['total_ex_tax'], 2), 2, '.', ',') . '</td>

							</tr>' . $rlt['gst_html'] . $rlt['mgmt_fee_html'] . '

							<tr>

								<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>

								<td style="font-size: 11px;"><b>INR ' . number_format(round($rlt['sub_total'], 2), 2, '.', ',') . '</b></td>

							</tr>

						</table>

					</div>

				</div>

				<div style="">

					<table border="0" cellpadding="2" cellspacing="0" width="100%" style="">

						<tr>

							<td style="border: 1px solid #444;">For BAI Infosolutions Private Ltd</td>

						</tr>

						<tr>

							<td style="height: 40px;border-left:1px solid #444;border-right:1px solid #444;"></td>

						</tr>

						<tr>

							<td style="border-bottom: 1px solid #444;border-left:1px solid #444;border-right:1px solid #444;">Authorized Signatory</td>

						</tr>

					</table>

				</div>

			</div>

		</body>

		</html>';

        return $html;

    }

    public function createCotravBillHTML($rlt)

    {

        $html = '<!DOCTYPE html>

		<html>

		<head>

			<title>Local Invoice</title>

		</head>

		<body style="font-family: Arial;">

			<div style="font-size:9px;">

				<table border="0" cellspacing="0" cellpadding="0">

					<tbody>

						<tr>

							<td colspan="4">

								<img src="https://corporate.taxivaxi.com/image/cotrav_main_header.png">

							</td>

						</tr>

					</tbody>

				</table>

				<div style="border-left: 1px solid #444;border-right: 1px solid #444;border-bottom: 1px solid #444;">

					<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">

						<tbody>

							<tr align="center">

								<td colspan="4">

									<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">INVOICE</p>

								</td>

							</tr>

							<tr>

								<td width="50%" style="border-right: 1px solid #444;">

									<table width="100%" style="">

										<tbody>

											<tr>

												<th align="left" width="40%;">BILLED BY : </th>

												<td width="60%;">BAI Infosolutions Private Limited<br>

													1/1075/1/2 GF 4, Mehrauli<br>

													New Delhi 110030<br>

													India

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">BILL DATE : </th>

												<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">BILL NUMBER : </th>

												<td width="60%;">' . $rlt['bill_reference_no'] . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">GSTIN : </th>

												<td width="60%;">07AAGCB3556P1Z7</td>

											</tr>

											<tr>

												<th align="left" width="40%;">Pan Number : </th>

												<td>AAGCB3556P</td>

											</tr>

											<tr>

												<th align="left" width="40%;">CIN Number : </th>

												<td width="60%;">U72200DL2015PTC283027</td>

											</tr>

										</tbody>

									</table>

								</td>

								<td width="50%">

									<table width="100%" style="">

										<tbody>

											<tr>

												<th align="left" width="40%;">BILL TO : </th>

												<td width="60%;">' . $rlt['billing_entity'] . '<br>

												' . $rlt['billing_address'] . '

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">GSTIN : </th>

												<td width="60%;">' . $rlt['gst_id'] . '

												</td>

											</tr>

											<tr>

												<th align="left" width="40%;">Booked By : </th>

												<td width="60%;">' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '</td>

											</tr>

											<tr>

												<th align="left" width="40%;">HSN/SAC Code : </th>

												<td width="60%;">998559</td>

											</tr>

										</tbody>

									</table>

								</td>

							</tr>

							<tr align="center">

								<td colspan="2">

									<p style="margin: 3px 0;">USAGE TYPE: <b>Hotel</b></p>

								</td>

							</tr>

							<tr align="center">

								<td colspan="2">

									<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b></p>

								</td>

							</tr>

						</tbody>

					</table>

					<div>

						<table border="0" style="" cellpadding="0" cellspacing="0">

							<tbody>

								<tr>

									<td width="50%" style="">

										<table width="100%" style="padding-left:5px;">

											<tbody>

												<!--<tr>

													<th align="left" width="50%;">Booking Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['booking_date'])) . '</td>

												</tr>-->

												<tr>

													<th align="left" width="50%;">Check-In Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['arrival_datetime'])) . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Check-Out Date | Time</th>

													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['dep_datetime'])) . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">City</th>

													<td width="50%;">' . $rlt['city'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">No. Of Nights</th>

													<td width="50%;">' . $rlt['days'] . '</td>

												</tr>

											</tbody>

										</table>

									</td>

									<td width="50%">

										<table width="100%" style="">

											<tbody>

												<tr>

													<th align="left" width="50%;">Hotel Name</th>

													<td width="50%;">' . $rlt['assigned_hotel'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Room Type</th>

													<td width="50%;">' . $rlt['assigned_room_type'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Guest Name</th>

													<td>' . $rlt['people_name'] . '</td>

												</tr>

												<tr>

													<th align="left" width="50%;">Guest Contact</th>

													<td width="50%;">' . $rlt['people_contact'] . '</td>

												</tr>

											</tbody>

										</table>

									</td>

								</tr>

							</tbody>

						</table>

					</div>

					<div style="margin: 1% 0;">

						<table border="0">

							<tbody>

								<tr>

									<td width="50%" style="">

										<table width="100%" style="padding-left:5px;">

											<tbody>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="60%;">&nbsp;</th>

													<td width="40%;">&nbsp;</td>

												</tr>

											</tbody>

										</table>

									</td>

									<td width="50%">

										<table width="100%" style="">

											<tbody>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

												<tr>

													<th align="left" width="70%;">&nbsp;</th>

													<td width="30%;">&nbsp;</td>

												</tr>

											</tbody>

										</table>

									</td>

								</tr>

							</tbody>

						</table>

					</div>

					<div>

						<table border="0" style="padding-left:5px;">

							<tr></tr>

							<tr>

								<th align="left">Tarrif (Per Night) [In INR]</th>

								<td>' . $rlt['per_night_price'] . '</td>

							</tr>

							<tr>

								<th align="left">No. Of Nights</th>

								<td>' . $rlt['days'] . '</td>

							</tr>

							<tr>

								<th align="left">Total Room Price [In INR]</th>

								<td>' . number_format(round($rlt['total_ex_tax'], 2), 2, '.', ',') . '</td>

							</tr>' . $rlt['gst_html'] . $rlt['mgmt_fee_html'] . '

							<tr>

								<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>

								<td style="font-size: 11px;"><b>INR ' . number_format(round($rlt['sub_total'], 2), 2, '.', ',') . '</b></td>

							</tr>

						</table>

					</div>

				</div>

				<div style="">

					<table border="0" cellpadding="2" cellspacing="0" width="100%" style="">

						<tr>

							<td style="border: 1px solid #444;">For BAI Infosolutions Private Ltd</td>

						</tr>

						<tr>

							<td style="height: 40px;border-left:1px solid #444;border-right:1px solid #444;"></td>

						</tr>

						<tr>

							<td style="border-bottom: 1px solid #444;border-left:1px solid #444;border-right:1px solid #444;">Authorized Signatory</td>

						</tr>

					</table>

				</div>

			</div>

		</body>

		</html>';

        return $html;

    }

    public function createBillPDF($rlt, $html)

    {

        $ref_no = $rlt['bill_reference_no'];

        $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');

        $api_response = $a2p_client->wkhtmltopdf_from_html($html, $inline = true, $filename = $ref_no . '.pdf');

        $api_response = json_decode(json_encode($api_response), true);

        $pdf_url = $api_response['pdf'];

        //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/bills/";

        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";

        $this->downloadFile($pdf_url, $output_path, $ref_no . '.pdf');

        return $output_path . $ref_no . '.pdf';

    }

    public function downloadFile($url, $toDir, $withName)

    {

        // open file in rb mode

        if ($fp_remote = fopen($url, 'rb')) {

            // local filename

            $local_file = $toDir . "/" . $withName;

            // read buffer, open in wb mode for writing

            if ($fp_local = fopen($local_file, 'wb')) {

                // read the file, buffer size 8k

                while ($buffer = fread($fp_remote, 8192)) {

                    // write buffer in  local file

                    fwrite($fp_local, $buffer);

                }

                // close local

                fclose($fp_local);

            } else {

                // could not open the local URL

                fclose($fp_remote);

                return false;

            }

            // close remote

            fclose($fp_remote);

            return true;

        } else {

            // could not open the remote URL

            return false;

        }

    }

    public function createPDF($rlt, $html)

    {

        $reference_no = $rlt['reference_no'];

        //$reference_no = time();

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information

        $pdf->SetCreator(PDF_CREATOR);

        $pdf->SetAuthor('TaxiVaxi');

        $pdf->SetTitle($reference_no);

        $pdf->SetSubject($reference_no);

        $pdf->SetKeywords('');

        // remove default header/footer

        $pdf->setPrintHeader(false);

        $pdf->setPrintFooter(false);

        // set default monospaced font

        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins

        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);

        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);

        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks

        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);

        // set image scale factor

        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)

        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {

            require_once dirname(__FILE__) . '/lang/eng.php';

            $pdf->setLanguageArray($l);

        }

        //echo dirname(__FILE__); die;

        // ---------------------------------------------------------

        // set default font subsetting mode

        $pdf->setFontSubsetting(true);

        // Set font

        // dejavusans is a UTF-8 Unicode font, if you only need to

        // print standard ASCII chars, you can use core fonts like

        // helvetica or times to reduce file size.

        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page

        // This method has several options, check the source code documentation for more information.

        $pdf->AddPage();

        // set text shadow effect

        //$pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));

        // Set some content to print

        // Print text using writeHTMLCell()

        $pdf->writeHTML($html, true, false, true, false, '');

        // ---------------------------------------------------------

        // Close and output PDF document

        // This method has several options, check the source code documentation for more information.

        $output_path = getcwd();

        $pos = strrpos($output_path, "/api");

        $output_path = substr($output_path, 0, $pos + 1);

        if ($image_name) {

            $img_name = $image_name . "." . $image_ext;

        } else {

            $img_name = time() . "." . $image_ext;

        }

        //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/";

        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";

        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+

        // END OF FILE

        //============================================================+

        $pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';

        return $output_path . $reference_no . '.pdf';

    }

    public function createCotravPDF($rlt, $html)

    {

        $reference_no = $rlt['reference_no'];

        //$reference_no = time();

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information

        $pdf->SetCreator(PDF_CREATOR);

        $pdf->SetAuthor('Cotrav');

        $pdf->SetTitle($reference_no);

        $pdf->SetSubject($reference_no);

        $pdf->SetKeywords('');

        // remove default header/footer

        $pdf->setPrintHeader(false);

        $pdf->setPrintFooter(false);

        // set default monospaced font

        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

        // set margins

        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);

        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);

        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

        // set auto page breaks

        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);

        // set image scale factor

        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        // set some language-dependent strings (optional)

        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {

            require_once dirname(__FILE__) . '/lang/eng.php';

            $pdf->setLanguageArray($l);

        }

        //echo dirname(__FILE__); die;

        // ---------------------------------------------------------

        // set default font subsetting mode

        $pdf->setFontSubsetting(true);

        // Set font

        // dejavusans is a UTF-8 Unicode font, if you only need to

        // print standard ASCII chars, you can use core fonts like

        // helvetica or times to reduce file size.

        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page

        // This method has several options, check the source code documentation for more information.

        $pdf->AddPage();

        // set text shadow effect

        //$pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));

        // Set some content to print

        // Print text using writeHTMLCell()

        $pdf->writeHTML($html, true, false, true, false, '');

        // ---------------------------------------------------------

        // Close and output PDF document

        // This method has several options, check the source code documentation for more information.

        $output_path = getcwd();

        $pos = strrpos($output_path, "/api");

        $output_path = substr($output_path, 0, $pos + 1);

        if ($image_name) {

            $img_name = $image_name . "." . $image_ext;

        } else {

            $img_name = time() . "." . $image_ext;

        }

        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";

        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        //============================================================+

        // END OF FILE

        //============================================================+

        $pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';

        return $output_path . $reference_no . '.pdf';

    }

    //-------------------------------PROFILES------------------------------//

    //----------------------------------Bookings-Company Admin------------------------------//

    private function getAllAdminHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        try {

            $query = "SELECT b.*, r.name `room_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,

                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,

				        AVG(tsf.rating) AS average_rating, 

                        GROUP_CONCAT(

                            CONCAT(

                                CASE 

                                    WHEN tsf.user_type = 'employee' THEN pf.people_name

                                    ELSE uf.user_name

                                END,

                                ' (', 

                                tsf.rating, ')'

                            ) ORDER BY tsf.rating DESC SEPARATOR ','

                        ) AS userf_name_with_ratings

						from hotel_bookings `b`

						left join room_types `r` on b.room_type_2 = r.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join bills on i.bill_id = bills.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join `groups` `g` on b.group_id = g.id

						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id

                        LEFT JOIN people AS p ON pb.people_id = p.id

                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id

                        left join feedback_types `ft` on ft.id = tsf.issue_type

                        left join feedback_details `fd` on fd.id = tsf.issue_detail

                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'

                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'

						where b.admin_id = '$admin_id' AND (b.arrival_datetime >= NOW() - INTERVAL 6 MONTH) GROUP BY b.id order by b.arrival_datetime desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                    $booking_id = $rlt['id'];

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_spoc'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }else if ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':{

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':{

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':{

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':{

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                        case '4':{

                            $status_taxivaxi = 'Higher Bucket Requested';

                            $status_taxivaxi_color = 'red';

                            break;

                        }

                    }

                    $checkin_datetime = $rlt['arrival_datetime'];

                    $checkout_datetime = $rlt['dep_datetime'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < strtotime($checkout_datetime)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    /*$passengers = array();

                    $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` 

                    INNER JOIN people_hotel_bookings `pb` on pb.people_id = p.id 

                    WHERE pb.booking_id = '$booking_id'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {

                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                            $passengers[] = $rlt_p;

                        }

                    }

                    $rlt['Passengers'] = $passengers;*/

                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category

                    if ((time() < (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3') {

                        $rlt['booking_type'] = 'assigned';

                        array_push($result, $rlt);

                    }

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    //Get All SPOC's Bookings with Details

    private function getAllSpocHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $spoc_id = $this->checkEmployee($token_id);

        $pending_invoices = array();

        try {

            $query = "SELECT b.*, r.name `room_type_name`,r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,

                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,

				        AVG(tsf.rating) AS average_rating, 

                        GROUP_CONCAT(

                            CONCAT(

                                CASE 

                                    WHEN tsf.user_type = 'employee' THEN pf.people_name

                                    ELSE uf.user_name

                                END,

                                ' (', 

                                tsf.rating, ')'

                            ) ORDER BY tsf.rating DESC SEPARATOR ','

                        ) AS userf_name_with_ratings

						from hotel_bookings `b`

						left join room_types `r` on b.room_type = r.id

						left join room_types `r2` on b.room_type_2 = r2.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join bills on i.bill_id = bills.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join `groups` `g` on b.group_id = g.id

						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id

                        LEFT JOIN people AS p ON pb.people_id = p.id

                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id

                        left join feedback_types `ft` on ft.id = tsf.issue_type

                        left join feedback_details `fd` on fd.id = tsf.issue_detail

                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'

                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'

						where b.user_id = '$spoc_id' and DATEDIFF( NOW() , b.arrival_datetime ) < 90 

						group by b.id

						order by b.arrival_datetime desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_offline = $rlt['is_offline'];

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_spoc'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':{

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':{

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':{

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':{

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                    }

                    $checkin_datetime = $rlt['arrival_datetime'];

                    $checkout_datetime = $rlt['dep_datetime'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < (strtotime($checkout_datetime))) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['no_of_seats'] == '0') {

                        $status_company = "TBA | " . $status_company;

                        $status_taxivaxi = "TBA | " . $status_taxivaxi;

                    }

                    if ($is_offline == "1") {

                        $status_company = "Offline Booking | Need NOM Approval";

                        $status_company_color = "red";

                    }

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    $passengers = array();

                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {

                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                            $passengers[] = $rlt_p;

                        }

                    }

                    $rlt['Passengers'] = $passengers;

                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category

                    if ((time() < (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3') {

                        $rlt['booking_type'] = 'assigned';

                        array_push($result, $rlt);

                    }

                    //If Archived Assigned and Checkout mail not attached, then also show in Pending Checkout Category

                    if ((time() > (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3' && $rlt['checkout_acknowledge_mail'] == '') {

                        $rlt['booking_type'] = 'pending-checkout';

                        array_push($result, $rlt);

                    }

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllAuthoneHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        try {

            $query = "SELECT b.*, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,

                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,

				        AVG(tsf.rating) AS average_rating, 

                        GROUP_CONCAT(

                            CONCAT(

                                CASE 

                                    WHEN tsf.user_type = 'employee' THEN pf.people_name

                                    ELSE uf.user_name

                                END,

                                ' (', 

                                tsf.rating, ')'

                            ) ORDER BY tsf.rating DESC SEPARATOR ','

                        ) AS userf_name_with_ratings

						from hotel_bookings `b`

						left join room_types `r` on b.room_type = r.id

						left join room_types `r2` on b.room_type_2 = r2.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join bills on i.bill_id = bills.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join `groups` `g` on b.group_id = g.id

						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id

                        LEFT JOIN people AS p ON pb.people_id = p.id

                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id

                        left join feedback_types `ft` on ft.id = tsf.issue_type

                        left join feedback_details `fd` on fd.id = tsf.issue_detail

                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'

                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'

						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id') 

						group by b.id

						order by b.arrival_datetime desc";

            //$response = array('success' => "0", 'error' => $token_id, 'id' => $auth_id);

            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_spoc'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    } elseif ($status_auth_taxivaxi == '4') {

                        $status_company = 'Pending for Bucket Approval';

                        $status_company_color = 'red';

                    }

                    switch ($status_taxivaxi) {

                        case '0':{

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':{

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':{

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':{

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                        case '4':{

                                $status_taxivaxi = 'Higher Bucket Requested';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                    }

                    $checkin_datetime = $rlt['arrival_datetime'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < (strtotime($checkin_datetime) + 86400)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['no_of_seats'] == '0') {

                        $status_company = "TBA | " . $status_company;

                        $status_taxivaxi = "TBA | " . $status_taxivaxi;

                    }

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category

                    if ((time() < (strtotime($checkin_datetime) + 86400)) && $status_taxivaxi == 'Assigned') {

                        $rlt['booking_type'] = 'assigned';

                        array_push($result, $rlt);

                    }

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $auth_id);

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    //Add Hotel Booking

    public function addHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        //Spoc Id

        $spoc_id = $this->_request['spoc_id'];

        $user_type = $this->_request['user'];

        $sms_nodes = array();

        $auth_id = 0;

        if ($this->_request['user'] == 'Taxivaxi') {

            $auth_id = $this->checkTaxivaxiAdmin($token_id);

        } else {

            $spoc_id = $this->checkEmployee($token_id);

        }

        $admin_id = intval($this->_request['admin_id']);

        $group_id = intval($this->_request['group_id']);

        $subgroup_id = intval($this->_request['subgroup_id']);

        //$room_type = $this->_request['room_type'];

        //$room_type_2 = $this->_request['room_type_2'];

        $room_type = '1';

        $room_type_2 = '2';

        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);

        //$from_city_code = $this->_request['from_city_code'];

        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);

        $no_of_seats = intval($this->_request['no_of_seats']);

        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);

        $city_id = $this->_request['city_id'];

        $arrival_datetime = $this->_request['arrival_datetime'];

        $dep_datetime = $this->_request['dep_datetime'];

        $arrival_details = mysqli_escape_string($this->db, $this->_request['arrival_details']);

        $preferred_hotel = mysqli_escape_string($this->db, $this->_request['preferred_hotel']);

        $preferred_hotel_address = mysqli_escape_string($this->db, $this->_request['preferred_hotel_address']);

        $nearby_location = mysqli_escape_string($this->db, $this->_request['nearby_location']);

        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $contact_1 = $this->_request['contact_1'];

        $daily_breakfast = "No";

        $room_occupancy = $this->_request['room_occupancy'];

        $extra_bed = "No";

        $days = $this->_request['days'];

        $people_id = $this->_request['people_id'];

        $booking_date = $this->_request['booking_date'];

        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);

        $has_single_employee = $this->_request['has_single_employee'];

        $booking_email = $this->_request['booking_email'];

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);

        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $is_offline = 0;

        if ($this->_request['is_offline']) {

            $is_offline = $this->_request['is_offline'];

        }

        $send_email = $this->_request['send_email'];

        $send_sms = $this->_request['send_sms'];

        $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

        //Check Check-In Date with Current date. Difference shall be more than 96 hours (Only For TCS)

        $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

        if ($this->_request['user'] != 'Taxivaxi') {

            if ($hourdiff < 96 && $admin_id == '1') {

                $is_offline = 1;

                //$response = array('success' => "0", 'error' => 'Check-In Date Shall be 96 Hours from now');

                //$this->response($this->json($response),200);

            }

        }

        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);

        if ($days < 1) {

            $response = array('success' => "0", 'error' => 'Please correct Check-out date');

            $this->response($this->json($response), 200);

        }

        if ($days > 10 && $admin_id == '1') {

            $response = array('success' => "0", 'error' => 'You cannot raise request for more than 10 Nights.');

            $this->response($this->json($response), 200);

        }

        $a_id = array();

        $a_id_new = array();

        $a_id_old = array();

        $a_contact = array();

        $a_email = array();

        $a_name = array();

        $a_age = array();

        $a_gender = array();

        $a_id_proof_type = array();

        $a_id_proof_no = array();

        $assessment_center_ids=array();

        $i = 1;

        if ($has_single_employee == '1') {

            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");

            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

            array_push($a_id, $rltp['id']);

            array_push($a_name, $rltp['people_name']);

            array_push($a_contact, $rltp['people_contact']);

            array_push($a_email, $rltp['people_email']);

            $no_of_seats = 1;

        } 

        else {

            for ($i; $i <= (int) $no_of_seats; $i++) {

                array_push($a_id, $this->_request['employee_id_' . $i]);

                array_push($a_id_new, $this->_request['new_employee_id_' . $i]);

                array_push($a_id_old, $this->_request['old_employee_id_' . $i]);

                array_push($a_contact, $this->_request['contact_' . $i]);

                array_push($a_name, $this->_request['employee_name_' . $i]);

                array_push($a_age, $this->_request['age_' . $i]);

                array_push($a_gender, $this->_request['gender_' . $i]);

                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);

                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);

                array_push($a_email, $this->_request['employee_email_' . $i]);

                array_push($assessment_center_ids, $this->_request['assessment_center_id_' . $i]);

            }

        }

        for ($i = 0; $i < $no_of_seats; $i++) {

            $eid = $a_id[$i];

            //Check for any Active bookings of the passenger between check-in and check-out date

            $q = "SELECT b.id, reference_no from hotel_bookings `b` "

                    . "INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id "

                    . "WHERE b.admin_id = 1 "

                    . "AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND "

                    . "b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) "

                    . "AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) "

                    . "OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND "

                    . "pb.people_id = '$eid'";

            $sql = mysqli_query($this->db, $q);

            if (mysqli_num_rows($sql) > 0) {

                if ($user_type != 'Taxivaxi') {

                    $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');

                    $this->response($this->json($response), 200);

                }

            }

        }

        //Get Zone

        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");

        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);

        $zone_name = $rlt_zone['zone_name'];

        /* $arrival_datetime = $arrival_datetime." 12:00:00";

        $dep_datetime = $dep_datetime." 12:00:00"; */

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code, corporate_name FROM admins WHERE id='$admin_id'");

        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

        $has_auth_level = $rlt_auth_check['has_auth_level'];

        $corporate_code = $rlt_auth_check['corporate_code'];

        $corporate_name = $rlt_auth_check['corporate_name'];

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");

        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);

        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required

            $has_auth_level = '0';

        if ($user_type == 'Taxivaxi' || $is_offline == '1') {

            $has_auth_level = '0';

            $booking_date = $this->_request['booking_date'];

            if ($is_offline == '1' && $user_type != 'Taxivaxi') {

                $booking_date = date('Y-m-d H:i', time());

            }

            $auth_accept_timing = $booking_date;

        } else {

            $booking_date = date('Y-m-d H:i', time());

        }

        $query = '';



        $is_tba_booking = 0;

        if (count($a_id) <= 0) 

        {

            $is_tba_booking = 1;

        }



        if ($has_auth_level == '1') 

        {

            $status = 'Pending for Approval';

            if (count($a_id) <= 0) {

                $status = 'TBA Unassigned | Pending for Approval';

            }

            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,

					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name)

					values ('$room_type','$room_type_2','$from_city', '$to_city','$city_id',

					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','$status','0','0','$assessment_city', '$billing_entity','$is_tba_booking', '$is_offline','$auth_id','$booking_email','$zone_name')";

        } 

        else 

        {

            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,

					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,

					created, modified,user_id,

					admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name)

					values ('$room_type','$room_type_2','$from_city', '$to_city', '$city_id',

					now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_date','$assessment_city', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name')";

        }

        mysqli_query($this->db, $query);

        if (mysqli_error($this->db)) {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

        $booking_id = mysqli_insert_id($this->db);

        if($user_type == 'Taxivaxi'){

            $query = "UPDATE hotel_bookings set

	           created_by = '$auth_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'

	           where id = '$booking_id'";

        }else{

            $query = "UPDATE hotel_bookings set

	           created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'

	           where id = '$booking_id'";

        }

        mysqli_query($this->db, $query);

        $reference_no = "TV" . $corporate_code . "HTL" . $booking_id;

        try {

            $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$booking_id'";

            mysqli_query($this->db, $query);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

        /* for($i=0;$i<$no_of_seats;$i++)

        { */

        if ($user_type != 'Taxivaxi') {

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $assessment_center_id=$assessment_center_ids[$i];

                //Insert into people_bookings

                $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid','$assessment_center_id')";

                mysqli_query($this->db, $q);

            }

            //Update contact numbers

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $e_age = $a_age[$i];

                $e_gender = $a_gender[$i];

                $e_id_proof_type = $a_id_proof_type[$i];

                $e_id_proof_no = $a_id_proof_no[$i];

                $q = "UPDATE people set people_contact = '$econtact',age = '$e_age',gender = '$e_gender',id_proof_type = '$e_id_proof_type',id_proof_no = '$e_id_proof_no' where id = '$eid'";

                mysqli_query($this->db, $q);

            }

        } 

        else //If TaxiVaxi User

        {

            for ($i = 0; $i < $no_of_seats; $i++) 

            {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $has_dummy_email = 0;

                $assessment_center_id=$assessment_center_ids[$i];

                if ($a_id_new[$i] != '') {

                    $ecid = $a_id_new[$i];

                } 

                elseif ($a_id_old[$i] != '') 

                {

                    $ecid = $a_id_old[$i];

                } 

                else 

                {

                    $ecid = time() + $i;

                }

                if (!$eemail) {

                    $eemail = 'a' . time() . $i . "@taxivaxi.com";

                    $has_dummy_email = 1;

                }

                if ($a_id[$i]) //If Employee is selected from existing employee

                {

                    if ($ename != '' && $econtact != '' && $eemail != '' && $ecid != '') { //Update only if all variables are non-blank

                        $q = "UPDATE people set people_contact = '$econtact', people_name = '$ename' where id = '$eid'";

                        mysqli_query($this->db, $q);

                    }

                    $emp_id = $a_id[$i];

                    $assessment_center_id=$assessment_center_ids[$i];

                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                } 

                else //If New Employee Added

                {

                    $emp_id = 0;

                    $assessment_center_id=$assessment_center_ids[$i];

                    $sqlp = mysqli_query($this->db, "SELECT id FROM people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                    if (mysqli_num_rows($sqlp) > 0) {

                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                        $emp_id = $rltp['id'];

                    } 

                    else {

                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");

                        $emp_id = mysqli_insert_id($this->db);

                    }

                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                }

                mysqli_query($this->db, $q);

                $eid = null;

            }

        }

        //}

        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from hotel_bookings `b`

				left join room_types `rt` on b.room_type = rt.id

				left join users `u` on b.user_id = u.id

				left join `groups` `g` on b.group_id = g.id

				left join group_authenticater `ga` on ga.id = g.authenticater_id

				left join subgroups `sg` on b.subgroup_id = sg.id

				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                left join admins `a` on a.id = b.admin_id

                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                where b.id = '$booking_id'");

        $booking_details = array();

        $passenger_name_contact_no = '';
        $passenger_ids = '';

        if (mysqli_num_rows($sql) > 0) {

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $oes = array();

            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";
                
                $passenger_ids .= $rlt2['id'] . ",";

                $oes[] = $rlt2;

            }

        } else {

            $response = array('success' => "0", 'error' => "Booking Not Added");

            $this->response($this->json($response), 200);

        }

        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
        
        $passenger_ids = rtrim($passenger_ids, ",");

        mysqli_query($this->db, "UPDATE hotel_bookings SET passenger_details = '$passenger_name_contact_no',passenger_ids='$passenger_ids' where id = '$booking_id'");

        $booking_details['booking_id'] = $booking_details['reference_no'];

        $sms_sender_id = $booking_details['sms_sender_id'];

        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

        $is_sms_sent = $booking_details['is_sms_sent'];

        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);

        $ref_no = $booking_details['reference_no'];

        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));

        $checkout_date = date('d M Y H:i', strtotime($booking_details['dep_datetime']));

        $booking_details['has_single_employee'] = $has_single_employee;

        //Email to Employee

        $sms_oe = '';

        if($has_single_employee == '0' || empty($has_single_employee))

        {

            foreach ($oes as $oe) 

            {

                //sms to employee

                if ($send_sms == '1') {

                    if ($sms_sender_id == 'TXIVXI'){

                        $template_name = "Hotel Booking Created"; 

                        $placeholders = [

                            'name' => $oe['people_name'],

                            'reference_no' => $booking_details['reference_no'],

                            'area' => $booking_details['city'],

                            'checkedin_date' => $checkin_date,

                            'room_type' => $booking_details['room_type_name'],

                            'room_occupancy' => $booking_details['room_occupancy'],

                            'number' => $taxivaxi_support_numbers

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                    }

                    // else if ($sms_sender_id == 'COTRAV'){

                    //     $template_name = "booking_received"; 

                    //     $placeholders = [

                    //         'name' => $oe['people_name'],

                    //         'reference_no' => $booking_details['reference_no']

                    //     ];

                    //     $sms_nodes[] = [

                    //         'template_name' => $template_name,

                    //         'contact_no' => $oe['people_contact'],

                    //         'placeholders' => $placeholders

                    //     ];

                    // }

                }

            }

        }

        //Communication to Approvers

        $sms_approver = '';

        if ($has_auth_level == '1') 

        {

                $cc_emails = [];

                foreach ($oes as $oe) {

                    if (!empty($oe['people_email'])) {

                        $cc_emails[] = $oe['people_email'];

                    }

                }

                $cc_emails = implode(',', $cc_emails);

            if ($send_email == '1') {

                $email_content_details = $this->getEmailContentData($admin_id);

                if(!empty($email_content_details['cc_emails']))

                    $cc_emails .= ',' . $email_content_details['cc_emails'];

                else

                    $cc_emails .= ',' . $booking_details['email'];

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                    sendEmail($booking_details['approver2_email'], " $ref_no | Hotel Booking Need Approval ", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);

                    sendCotravCustomizeEmail($booking_details['approver2_email'], " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails);

                }

                if($booking_details['approver2_email'] != $booking_details['approver1_email'])

                {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                        sendEmail($booking_details['approver1_email'], " $ref_no | Hotel Booking Need Approval ", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingCreatedToApprover($booking_details, 'Approver 1',$oes,$email_content_details);

                        sendCotravCustomizeEmail($booking_details['approver1_email'], " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails);

                    }

                }

            }

            if ($send_sms == '1') {

                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Hotel Booking For Approval"; 

                    $placeholders = [

                        'name' => $booking_details['approver2_name'],

                        'user_name' => $booking_details['user_name'],

                        'reference_no' => $ref_no,

                        'area_type' => $booking_details['city'],

                        'area_name' => '',

                        'checkedin_date' => $checkin_date,

                        'room_type' => $booking_details['room_type_name'],

                        'room_occupancy' => $booking_details['room_occupancy'],

                        'number' => $taxivaxi_support_numbers

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver2_contact'],

                        'placeholders' => $placeholders

                    ];

                }else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_to_be_approved"; 

                    $placeholders = [

                        'name' => $booking_details['approver2_name'],

                        'reference_no' => $ref_no

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver2_contact'],

                        'placeholders' => $placeholders

                    ];

                    $placeholders = [

                        'name' => $booking_details['approver1_name'],

                        'reference_no' => $ref_no

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver1_contact'],

                        'placeholders' => $placeholders

                    ];

                    $approver1 = $booking_details['approver1_name'];

                    $approver2 = $booking_details['approver2_name'];

                    $approver1contact = $booking_details['approver1_contact'];

                    $approver2contact = $booking_details['approver2_contact'];

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $regards = $email_content_details['regards'];

                    $refno = $booking_details['reference_no'];

                    if($is_whatsapp_sent){

                        // $dynamicData2 = [$approver2,$refno,'Hotel'];

                        $dynamicData2 = [$approver2,$refno,'Hotel',$regards];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);

                        if($approver2contact != $approver1contact){

                            // $dynamicData1 = [$approver1,$refno,'Hotel'];

                            $dynamicData1 = [$approver1,$refno,'Hotel',$regards];

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);

                        }

                    }

                }

            }

            // foreach ($oes as $oe) 

            // {

            //     if ($sms_sender_id == 'COTRAV'){

            //         $template_name = "booking_pending_for_approval"; 

            //         $placeholders = [

            //             'name' => $oe['people_name'],

            //             'reference_no' => $booking_details['reference_no']

            //         ];

            //         $sms_nodes[] = [

            //             'template_name' => $template_name,

            //             'contact_no' => $oe['people_contact'],

            //             'placeholders' => $placeholders

            //         ];

            //     }

            // }

            //sms to spoc

            if ($send_sms == '1') {

                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Hotel Booking Created"; 

                    $placeholders = [

                        'name' => $booking_details['user_name'],

                        'reference_no' => $booking_details['reference_no'],

                        'area' => $booking_details['city'],

                        'checkedin_date' => $checkin_date,

                        'room_type' => $booking_details['room_type_name'],

                        'room_occupancy' => $booking_details['room_occupancy'],

                        'number' => $taxivaxi_support_numbers

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_pending_for_approval"; 

                //     $placeholders = [

                //         'name' => $booking_details['user_name'],

                //         'reference_no' => $booking_details['reference_no']

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

            }

        }

        else

        {

            foreach ($oes as $oe) 

            {

                if ($send_email == '1') 

                {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], " $ref_no | New Hotel Booking", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }else{

                                sendCotravCustomizeEmail($oe['people_email'], " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }

                        }

                }

            }

            //Communication to Spoc

            if ($send_email == '1') {

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);

                    sendEmail($booking_details['email'], " $ref_no | New Hotel Booking", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);

                    if(empty($email_content_details['cc_emails']))

                        sendCotravCustomizeEmail($booking_details['email'], " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                }

            }

            // if ($sms_sender_id == 'COTRAV'){

            //     $template_name = "booking_received"; 

            //     $placeholders = [

            //         'name' => $booking_details['user_name'],

            //         'reference_no' => $booking_details['reference_no']

            //     ];

            //     $sms_nodes[] = [

            //         'template_name' => $template_name,

            //         'contact_no' => $booking_details['user_contact'],

            //         'placeholders' => $placeholders

            //     ];

            // }

            if ($user_type != 'Taxivaxi')

            {

                //Send Communication to TaxiVaxi | WhatsApp

                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                $spoc_name =  $booking_details['user_name'];

                $spoc_contact = $booking_details['user_contact'];  

                $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$to_city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];

                $dynamicDatawhatsapp = ['hotel',$ref_no];

                    if ($sms_sender_id == 'TXIVXI'){

                        if($admin_id != '1')

                        {

                            $to_numbers = ["918800471679","918826241886"];

                            foreach($to_numbers as $to_number){

                                sendWhatsappMessageTaxivaxi('new_booking_agent', $dynamicDatawhatsapp, $to_number);

                            }

                        }

                    }

                // if($admin_id != '1')

                // {

                //     $to_numbers = ["918800471679"];

                //     sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);

                // }

            }

                if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['hotel',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }

        }

        if($is_sms_sent){

            newsmstemplatefunction($sms_nodes,$sms_sender_id);

        }

        $success_msg = "Booking $ref_no Added Successfully";

        if ($user_type != 'Taxivaxi' && $is_offline == '1') {

            $success_msg = "The booking is with the check-in of less than 96 hours from booking date, it shall be offline booking. NOM Approval shall be required for the same";

        }

        $result = array('access_token' => $token_id, 'Message' => $success_msg, 'booking_id' => $ref_no);

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }

    private function getTaxivaxiSupportNumbers($admin_id)

    {

        if($admin_id == '1')

            return TAXIVAXI_TCS_HOTEL_NUMBER;

        else

            return TAXIVAXI_HOTEL_NUMBER;

    }

    private function editHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $is_assign = $this->_request['is_assign'];

        $arrival_datetime = $this->_request['arrival_datetime'];

        $dep_datetime = $this->_request['dep_datetime'];

        $tr_no = $this->_request['tr_no'];

        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

        $city_id = $this->_request['city_id'];

        $city = $this->_request['city'];

        // $booking_email = $this->_request['booking_email'];

        $cancelled_email = $this->_request['cancelled_email'];

        $checkout_acknowledge_email = $this->_request['acknowledge_mail'];

        //Do not allow to reassign

        if($taxivaxi_admin_id != '8' && $taxivaxi_admin_id != '6')

        {

            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");

            if (mysqli_num_rows($sqlpaymentraised) > 0) {

                $response = array('success' => "0", 'message' => 'Booking details cannot be edited.','error' => 'Booking details cannot be edited. Kindly contact your administrator for further assistance in making any changes.');

                $this->response($this->json($response), 200);

            }

        }

        if (!$city_id) {

            $response = array('success' => "0", 'error' => 'Nothing to Edit');

            $this->response($this->json($response), 200);

        }

        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);

        $sql = mysqli_query($this->db, "SELECT id, days, admin_id from hotel_bookings where id = '$booking_id'");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $prev_days = $rlt['days'];

        $admin_id = $rlt['admin_id'];

        $query = "UPDATE hotel_bookings set tr_no = '$tr_no', ass_code = '$ass_code', arrival_datetime = '$arrival_datetime', dep_datetime = '$dep_datetime', days = '$days', city = '$city', city_id = '$city_id', cancelled_email='$cancelled_email', checkout_acknowledge_mail = '$checkout_acknowledge_email' where id = '$booking_id'";

        // $query = "UPDATE hotel_bookings set tr_no = '$tr_no', ass_code = '$ass_code', arrival_datetime = '$arrival_datetime', dep_datetime = '$dep_datetime', days = '$days', city = '$city', city_id = '$city_id', booking_email = '$booking_email',cancelled_email='$cancelled_email', checkout_acknowledge_mail = '$checkout_acknowledge_email' where id = '$booking_id'";

        mysqli_query($this->db, $query);

        if (!mysqli_error($this->db)) {

            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, taxivaxi_user_id, city_id, arrival_datetime, dep_datetime, cancelled_email,tr_no, assessment_code, checkout_acknowledge_mail) VALUES ('$booking_id','$taxivaxi_admin_id','$city_id','$arrival_datetime','$dep_datetime','$cancelled_email', '$tr_no', '$ass_code', '$checkout_acknowledge_email')");

            $message = "Booking Edited Successfully";

            if ($is_assign == '1') {

                if ($prev_days != $days) {

                    $this->_updateClientBilling($booking_id, $prev_days, $admin_id,$taxivaxi_admin_id);

                }

            }

            $result = array('access_token' => $token_id, 'message' => $message);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

    }

    private function updateHotelCompanyDetails()

    {

        $token_id = $this->_request['access_token'];

        $booking_id = $this->_request['booking_id'];

        $admin_id = $this->_request['admin_id'];

        $billing_entity = $this->_request['billing_entity'];

        $user_id = $this->_request['user_id'];

            $sqlpaymentraised = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and payment_status in(3,4,5)");

            $sqluser = mysqli_query($this->db, "SELECT * from users where id = '$user_id'");

            if (mysqli_num_rows($sqluser) > 0) {

                $rltuser = mysqli_fetch_array($sqluser, MYSQLI_ASSOC);

                $group_id = $rltuser['group_id'];

                $subgroup_id = $rltuser['subgroup_id'];

            }

        mysqli_query($this->db, "UPDATE hotel_bookings set admin_id = '$admin_id',billing_entity='$billing_entity',user_id ='$user_id',group_id='$group_id',subgroup_id='$subgroup_id' where id = '$booking_id'");

        if (!mysqli_error($this->db)) {

            $result = array('access_token' => $token_id, 'message' => 'Booking Details Updated Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

    }

    private function editHotelPassengerBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $no_of_seats = $this->_request['no_of_seats'];

        $admin_id = intval($this->_request['admin_id']);

        $group_id = intval($this->_request['group_id']);

        $subgroup_id = intval($this->_request['subgroup_id']);

        $spoc_id = intval($this->_request['spoc_id']);

        $user_type = $this->_request['user'];

        $a_id = array();

        $a_id_new = array();

        $a_id_old = array();

        $a_contact = array();

        $a_email = array();

        $a_name = array();

        $a_age = array();

        $a_gender = array();

        $a_id_proof_type = array();

        $a_id_proof_no = array();

        $i = 1;

        for ($i; $i <= (int) $no_of_seats; $i++) {

            array_push($a_id, $this->_request['employee_id_' . $i]);

            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);

            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);

            array_push($a_contact, $this->_request['employee_contact_' . $i]);

            array_push($a_name, $this->_request['employee_name_' . $i]);

            array_push($a_email, $this->_request['employee_email_' . $i]);

        }

        $room_occupancy = "Single";

        if ($no_of_seats == 2) {

            $room_occupancy = "Double";

        }

        if ($no_of_seats == 3) {

            $room_occupancy = "Triple";

        }

        for ($i = 0; $i < $no_of_seats; $i++) {

            $eid = $a_id[$i];

            //Check for any Active bookings of the passenger between check-in and check-out date

            $q = "SELECT b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id WHERE b.admin_id = 1 AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND pb.people_id = '$eid'";

            $sql = mysqli_query($this->db, $q);

            if (mysqli_num_rows($sql) > 0) {

                $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');

                $this->response($this->json($response), 200);

            }

        }

        $sql_d = mysqli_query($this->db, "DELETE from people_hotel_bookings where booking_id='$booking_id'");

        if (mysqli_affected_rows($this->db) > 0) {

            mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy' where id = '$booking_id'");

        } else {

            mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy', tba_update_date = NOW() where id = '$booking_id'");

        }

        for ($i = 0; $i < (int) $no_of_seats; $i++) {

            if ($a_id[$i]) {

                //$response = array('success'=> "0",'error'  => $a_id);

                //$this->response($this->json($response),200);

                $eid = $a_id[$i];

                $ecid = $a_id_old[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $q = "UPDATE people set people_cid = '$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";

                mysqli_query($this->db, $q);

                $eid = $a_id[$i];

                $q1 = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";

                mysqli_query($this->db, $q1);

            } else {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $has_dummy_email = 0;

                if ($a_id_new[$i] != '') {

                    $ecid = $a_id_new[$i];

                } elseif ($a_id_old[$i] != '') {

                    $ecid = $a_id_old[$i];

                } else {

                    $ecid = time() + $i;

                }

                if (!$eemail) {

                    $eemail = 'a' . time() . $i . "@taxivaxi.com";

                    $has_dummy_email = 1;

                }

                $emp_id = 0;

                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                if (mysqli_num_rows($sqlp) > 0) {

                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                    $emp_id = $rltp['id'];

                } else {

                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail','$has_dummy_email')");

                    $emp_id = mysqli_insert_id($this->db);

                }

                $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";

                mysqli_query($this->db, $q);

            }

            $passenger_name_contact_no = '';

            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");

            if(mysqli_num_rows($sql) > 0)

            {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                    $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";

                }

                $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

                mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");

            }

            else

            {

                $response = array('success'=> "0",'error'  => "Oops! There is Something Wrong! Please contact your site Administrator");

                $this->response($this->json($response),200);

            }

        }

        $result = array('access_token' => $token_id, 'message' => "Passenger(s) Edited Successfully");

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }

    private function copyHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $arrival_datetime = $this->_request['arrival_datetime'];

        $dep_datetime = $this->_request['dep_datetime'];

        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);

        $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no from hotel_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $corporate_code = $rlt['corporate_code'];

        $reference_no = $rlt['reference_no'];

        $reason_booking = "Copied Booking of $reference_no";

        $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,

					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name)

					SELECT room_type, room_type_2,from_city,city,city_id,

					now(),'$arrival_datetime', '$dep_datetime', arrival_details, preferred_hotel,preferred_hotel_address, '$days', tr_no, contact_1, daily_breakfast,now(), now(),user_id,admin_id,group_id, subgroup_id, '$reason_booking', no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,'Booking Requested',1, status_auth2,now(),assessment_city, billing_entity, is_tba_booking, 0, '$taxivaxi_admin_id', booking_email, zone_name FROM hotel_bookings WHERE id = '$booking_id'";

        mysqli_query($this->db, $query);

        if (!mysqli_error($this->db)) {

            $new_booking_id = mysqli_insert_id($this->db);

            $reference_no = "TV" . $corporate_code . "HTL" . $new_booking_id;

            $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";

            mysqli_query($this->db, $query);

            $query = "SELECT people_id from people_hotel_bookings WHERE booking_id = '$booking_id'";

            $sql_p = mysqli_query($this->db, $query);

            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                $people_id = $rlt_p['people_id'];

                mysqli_query($this->db, "INSERT INTO people_hotel_bookings(booking_id, people_id) VALUES ('$new_booking_id', '$people_id')");

            }

            $passenger_name_contact_no = '';

            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");

            if(mysqli_num_rows($sql) > 0)

            {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                    $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";

                }

                $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

                mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$new_booking_id'");

            }

            else

            {

                $response = array('success'=> "0",'error'  => "Oops! There is Something Wrong! Please contact your site Administrator");

                $this->response($this->json($response),200);

            }

            $message = "Booking Copied Successfully - $reference_no";

            $result = array('access_token' => $token_id, 'message' => $message);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

    }

    public function _updateClientBilling($booking_id, $no_of_nights, $admin_id,$taxivaxi_admin_id)

    {

        $query = "SELECT i.id, i.total, i.tax_on_room, i.total_ex_tax, i.discount, i.is_billed, i.bill_id, b.days, a.hotel_mgmt_fee_0_7,a.hotel_mgmt_fee_8_14,a.hotel_mgmt_fee_15, be.gst_id from hotel_invoice `i` inner join hotel_bookings `b` ON i.booking_id = b.id inner JOIN admins `a` on b.admin_id = a.id LEFT JOIN billing_entities `be` ON be.entity_name = b.billing_entity  WHERE b.id = '$booking_id'";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $invoice_id = $rlt['id'];

            $is_billed = $rlt['is_billed'];

            $bill_id = $rlt['bill_id'];

            $total_ex_tax = $rlt['total_ex_tax'];

            $updated_days = $rlt['days'];

            $prev_per_night_price = $total_ex_tax / $no_of_nights;

            $new_room_price = $prev_per_night_price * $updated_days;

            $per_day_price = $new_room_price / $updated_days;

            $gst_code = substr($gst_id, 0, 2);

            $hotel_mgmt_fee = 0;

            if ($updated_days > 14) {

                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_15'];

            } elseif ($updated_days > 7) {

                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_8_14'];

            } else {

                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_0_7'];

            }

            $room_igst = 0;

            $room_cgst = 0;

            $room_sgst = 0;

            $room_igst_rate = 0;

            $room_cgst_rate = 0;

            $room_sgst_rate = 0;

            if ($per_day_price >= 1000 && $per_day_price < 7500) {

                if ($gst_code == '07') {

                    $room_cgst_rate = 6;

                    $room_sgst_rate = 6;

                } else {

                    $room_igst_rate = 12;

                }

            } elseif ($per_day_price >= 7500) {

                if ($gst_code == '07') {

                    $room_cgst_rate = 9;

                    $room_sgst_rate = 9;

                } else {

                    $room_igst_rate = 18;

                }

            }

            /* elseif($per_day_price >= 7500)

            {

            if($gst_code == '07')

            {

            $room_cgst_rate = 14;

            $room_sgst_rate = 14;

            }

            else

            {

            $room_igst_rate = 28;

            }

            } */

            if ($admin_id == '46') {

                $room_cgst_rate = 9;

                $room_sgst_rate = 9;

                $room_igst_rate = 0;

            }

            $total_ex_tax = $new_room_price;

            $room_igst = ($room_igst_rate * $total_ex_tax) / 100;

            $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;

            $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;

            $tax_on_room = $room_cgst + $room_igst + $room_sgst;

            $total = $total_ex_tax + $tax_on_room;

            $management_fee = $hotel_mgmt_fee * $updated_days;

            $mgmt_fee_igst = 0;

            $mgmt_fee_cgst = 0;

            $mgmt_fee_sgst = 0;

            $mgmt_fee_igst_rate = 0;

            $mgmt_fee_cgst_rate = 0;

            $mgmt_fee_sgst_rate = 0;

            if ($gst_code == '07') {

                $mgmt_fee_cgst_rate = 9;

                $mgmt_fee_sgst_rate = 9;

            } else {

                $mgmt_fee_igst_rate = 18;

            }

            $taxivaxi_tax_rate = 18;

            $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;

            $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;

            $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;

            $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;

            $sub_total = $total + $management_fee + $taxivaxi_tax_charge;

            mysqli_query($this->db, "UPDATE hotel_invoice set total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total' WHERE  id = '$invoice_id'");

            $queryhotel = "SELECT * from hotel_assign_log WHERE booking_id = '$booking_id'";

            $sqlhotel = mysqli_query($this->db, $queryhotel);

            $assigned_hotel = '';

            $assigned_room_type = '';

            $voucher_number = '';

            $daily_breakfast = '';

            $meal_plan = '';

            if (mysqli_num_rows($sqlhotel) > 0) {

                $rlthotel = mysqli_fetch_array($sqlhotel, MYSQLI_ASSOC);

                $assigned_hotel = $rlthotel['hotel_name'];

                $assigned_room_type = $rlthotel['room_type'];

                $voucher_number = $rlthotel['voucher_no'];

                $daily_breakfast = $rlthotel['daily_breakfast'];

                $meal_plan = $rlthotel['meal_plan'];

            }

            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,

                total, daily_breakfast, meal_plan) VALUES ('$booking_id','$taxivaxi_admin_id','$assigned_hotel',

                '$assigned_room_type','$voucher_number','$total', '$daily_breakfast', '$meal_plan')");

            if ($is_billed == '1') {

                mysqli_query($this->db, "UPDATE bills SET bill_amount = '$sub_total', total_tax = '$taxivaxi_tax_charge' WHERE id = '$bill_id'");

            }

        }

    }

    public function calculateRoomNights($from_date, $to_date)

    {

        /* $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date']; */

        $hour_diff = (strtotime($to_date) - strtotime($from_date)) / (60 * 60);

        $days = round((strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24));

        $hour_reminder = $hour_diff % 24;

        if ($hour_reminder >= 12) {

            $days -= 1;

        }

        $adHour = date('H', strtotime($from_date)); //Hour of Arrival Time

        $adMin = date('i', strtotime($from_date)); //Minute of Arrival Time

        $ddHour = date('H', strtotime($to_date)); //Hour of Arrival Time

        $ddMin = date('i', strtotime($to_date)); //Minute of Arrival Time

        if ($adMin > 0) {

            if ($adHour != '11') {

                $adHour += 1;

            }

        }

        if ($ddMin > 0) {

            if ($ddHour != '11') {

                $ddHour += 1;

            }

        }

        if ($adHour == 12 && $ddHour == 12 && $adMin == 0 && $ddMin == 0) {

            $days += 0;

        } elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder >= 12) {

            $days += 2;

        } elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder < 12) {

            $days += 1;

        } elseif ($adHour < 12 && $ddHour > 12) {

            $days += 2;

        } elseif ($adHour >= 12 && $ddHour > 12) {

            $days += 1;

        } elseif ($adHour >= 12 && $ddHour < 12) {

            $days += 1;

        } elseif ($adHour >= 12 && $ddHour >= 12 && $hour_reminder >= 12) {

            $days += 2;

        } elseif ($adHour >= 12 && $ddHour >= 12 && $hour_reminder < 12) {

            $days += 1;

        }

        return $days;

    }

    public function calculateRoomDays($from_date, $to_date)

    {

        /* $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date']; */

        $ts_from = strtotime($from_date);

        $ts_to = strtotime($to_date);

        $from_dt = date('Y-m-d', $ts_from);

        $to_dt = date('Y-m-d', $ts_to);

        $from_hr = date('H', $ts_from);

        $to_hr = date('H', $ts_to);

        $from_min = date('i', $ts_from);

        $to_min = date('i', $ts_to);

        if ((int) $from_hr >= 12) {

            $from_date = date('Y-m-d 00:00', strtotime($from_dt));

        } else {

            $from_date = date('Y-m-d 00:00', strtotime($from_dt) - (24 * 3600));

        }

        if ((int) $to_hr == 12 && (int) $to_min == 0) {

            $to_date = date('Y-m-d 00:00', strtotime($to_dt));

        } elseif ((int) $to_hr == 12 && (int) $to_min > 0) {

            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));

        } elseif ((int) $to_hr > 12) {

            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));

        } elseif ((int) $to_hr < 12) {

            $to_date = date('Y-m-d 00:00', strtotime($to_dt));

        }

        $days = (strtotime($to_date) - strtotime($from_date)) / (24 * 3600);

        return $days;

    }

    //----------------------------------People -Dashboard------------------------------//

    //*********************************************************************************************************************//

    //Group Auth (Level 2)

    //**************************************************************************************************//

    //Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)

    private function getAllAuthtwoHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $type = $this->_request['type'];

        try {

            switch ($type) {

                case '1': //Active

                    {

                        /* $query = "SELECT b.*,

                        sg.subgroup_name, r.name `room_type_name`

                        from hotel_bookings `b`

                        left join subgroups `sg` on sg.id = b.subgroup_id

                        left join room_types `r` on b.room_type = r.id

                        where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')

                        AND b.arrival_datetime > DATE_SUB(NOW(), INTERVAL 24 HOUR)

                        AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2

                        order by b.id desc"; */

                        $query = "SELECT b.*,

						sg.subgroup_name, r.name `room_type_name`

						from hotel_bookings `b`

						left join subgroups `sg` on sg.id = b.subgroup_id

						left join room_types `r` on b.room_type = r.id

						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')

						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2

						order by b.status_auth2 desc, b.id desc";

                        break;

                    }

                case '2': //Archived

                    {

                        $query = "SELECT b.*,

						sg.subgroup_name, r.name `room_type_name`

						from hotel_bookings `b`

						left join subgroups `sg` on sg.id = b.subgroup_id

						left join room_types `r` on b.room_type = r.id

						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0

						AND b.arrival_datetime <= DATE_SUB(NOW(), INTERVAL 24 HOUR)

						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2

						order by b.id desc";

                        break;

                    }

                case '3': //Cancelled

                    {

                        $query = "SELECT b.*,

						sg.subgroup_name, r.name `room_type_name`

						from hotel_bookings `b`

						left join subgroups `sg` on sg.id = b.subgroup_id

						left join room_types `r` on b.room_type = r.id

						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0

						and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)

						order by b.id desc";

                        break;

                    }

            }

            $sql = mysqli_query($this->db, $query);

            $current_time = time();

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function acceptAuthtwoHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $booking_id = $this->_request['booking_id'];

        $booking_status = $this->_request['booking_status'];

        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)

        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime, is_extension FROM hotel_bookings where id = '$booking_id' and group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");

        if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $arrival_datetime = $rlt['arrival_datetime'];

            $admin_id = $rlt['admin_id'];

            $is_extension = $rlt['is_extension'];

            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

            if ($admin_id == '1' && $hourdiff < 72) {

                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');

                $this->response($this->json($response), 200);

            }

        } else {

            $this->sendErrorResponse("You are not authorized to Approve this Booking");

        }

        try {

            $q = "UPDATE hotel_bookings set status_auth2 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved' where id = '$booking_id'";

            if ($booking_status == '4') {

                $q = "UPDATE hotel_bookings set status_auth2 = '1',  status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";

            }

            $query = mysqli_query($this->db, $q);

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $project_code = $booking_details['ass_code'];

                $ref_no = $booking_details['reference_no'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                if ($booking_details['new_bucket_requested'] != 'NA') {

                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];

                }

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver2_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employee

                foreach ($oes as $oe) 

                {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingApproved($booking_details,$booking_details['approver2_name'], $oes, 'oe', $oe["people_name"],$email_content_details);

                            $cc = "hotel@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver2_email'];

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }else{

                                $cc .= ','.$email_content_details['cc_emails'];

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $sms_spoc);

                    //SMS to Approver 1

                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nHotel Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS($booking_details['approver2_contact'], $m);

                    //sms to taxivaxi

                    if ($booking_status == '4') {

                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                        //sms to Bindu

                        //sendESMS('8860375872', $m);

                    } else {

                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                        //sendESMS('9881102875', $m);

                        //sms to Bindu

                        //sendESMS('8860375872', $m);

                    }

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['user_name'],

                //         'reference_no' => $booking_details['reference_no'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['hotel',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Accept!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function acceptAuthoneHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $booking_id = $this->_request['booking_id'];

        $booking_status = $this->_request['booking_status'];

        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)

        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' and subgroup_id IN (SELECT id from subgroups where authenticater_id = '$auth_id')");

        if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $arrival_datetime = $rlt['arrival_datetime'];

            $admin_id = $rlt['admin_id'];

            $is_extension = $rlt['is_extension'];

            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

            //if($is_extension == '0')

            //{

            if ($admin_id == '1' && $hourdiff < 72) {

                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');

                $this->response($this->json($response), 200);

            }

            //}

        } else {

            $this->sendErrorResponse("You are not authorized to Approve this Booking");

        }

        $status = 'Approved';

        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");

        if (mysqli_num_rows($sql) == 0) {

            $status = 'TBA | Approved';

        }

        try {

            $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status' where id = '$booking_id'";

            if ($booking_status == '4') {

                $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth2 = '0', status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";

            }

            $query = mysqli_query($this->db, $q);

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,

                sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, 

                sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, 

                ga.cid `approver2_cid`, a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b` 

                    INNER JOIN admins `a` ON b.admin_id = a.id 

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Found");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $corporate_name = $booking_details['corporate_name'];

                $city = $booking_details['city'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $project_code = $booking_details['ass_code'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $spoc_name = $booking_details['user_name'];

                $spoc_contact = $booking_details['user_contact'];

                $nearby_location = $booking_details['nearby_location'];

                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));

                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));

                $days = $booking_details['days'];

                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                if ($booking_details['new_bucket_requested'] != 'NA') {

                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];

                }

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employee

                foreach ($oes as $oe) 

                {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);

                            $cc = "hotel@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }else{

                                $cc .= ','.$email_content_details['cc_emails'];

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $sms_spoc);

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['user_name'],

                //         'reference_no' => $booking_details['reference_no'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                //Whatsapp Message to TaxiVaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];

                    if($admin_id != '1')

                    {

                        $to_numbers = ["918800471679"];

                        sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);

                    }

                    if ($booking_status == '4') {

                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                    } else {

                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                    }

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['hotel',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Accept!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function acceptAuthAdminHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];

        $booking_status = $this->_request['booking_status'];

        $admin_approver_reason = $this->_request['admin_approver_reason'];

        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)

        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' ");

        if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $arrival_datetime = $rlt['arrival_datetime'];

            $admin_id = $rlt['admin_id'];

            $is_extension = $rlt['is_extension'];

            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);

            //if($is_extension == '0')

            //{

            if ($admin_id == '1' && $hourdiff < 72) {

                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');

                $this->response($this->json($response), 200);

            }

            //}

        } else {

            $this->sendErrorResponse("You are not authorized to Approve this Booking");

        }

        $status = 'Approved';

        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");

        if (mysqli_num_rows($sql) == 0) {

            $status = 'TBA | Approved';

        }

        try {

            $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status',admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'";

            if ($booking_status == '4') {

                $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth2 = '0', status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";

            }

            $query = mysqli_query($this->db, $q);

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,

                sga.contact_no `approver1_contact`, 

                sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, 

                ga.cid `approver2_cid`, a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b` 

                    INNER JOIN admins `a` ON b.admin_id = a.id 

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $raised_by = $booking_details['created_type'];

                    $raised_id = $booking_details['created_by'];

                    if($raised_by === 'Employee' || $raised_by === 'employee'){

                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 

                        left join subgroups `sg` on p.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where p.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }else{

                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`

                        left join subgroups `sg` on u.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where u.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Found");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $corporate_name = $booking_details['corporate_name'];

                $city = $booking_details['city'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $project_code = $booking_details['ass_code'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $spoc_name = $booking_details['user_name'];

                $spoc_contact = $booking_details['user_contact'];

                $nearby_location = $booking_details['nearby_location'];

                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));

                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));

                $days = $booking_details['days'];

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $booking_details['approver1_contact'] = $approver1['contact_no'];

                    $booking_details['approver1_name'] = $approver1['name'];

                    $booking_details['approver1_email'] = $approver1['email'];

                    $booking_details['approver1_cid'] = $approver1['cid'];

                }

                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                if ($booking_details['new_bucket_requested'] != 'NA') {

                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];

                }

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employee

                foreach ($oes as $oe) 

                {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);

                            $cc = "hotel@cotrav.co,parmod.yadav@cotrav.co," . $booking_details['approver1_email'];

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }else{

                                $cc .= ','.$email_content_details['cc_emails'];

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $sms_spoc);

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['user_name'],

                //         'reference_no' => $booking_details['reference_no'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                //Whatsapp Message to TaxiVaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];

                    if($admin_id != '1')

                    {

                        $to_numbers = ["918800471679"];

                        sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);

                    }

                    if ($booking_status == '4') {

                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                    } else {

                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";

                    }

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['hotel',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Accept!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectAuthtwoHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $booking_id = $this->_request['booking_id'];

        $reason = '';

        $sms_nodes = array();

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        }

        try {

            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employees

                foreach ($oes as $oe) 

                {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver2_name'],  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }else{

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['hotel_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['user_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['user_name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe['people_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Reject!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectAuthoneHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $booking_id = $this->_request['booking_id'];

        $reason = '';

        $sms_nodes = array();

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        }

        try {

            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employees

                foreach ($oes as $oe) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }else{

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['hotel_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['user_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['user_name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Hotel',$taxivaxi_support_numbers];

                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe['people_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Hotel',$taxivaxi_support_numbers];

                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Reject!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectAuthAdminHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];

        $reason = '';

        $sms_nodes = array();

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        }

        try {

            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver',admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $raised_by = $booking_details['created_type'];

                if($raised_by != "Employee" || $raised_by != "employee"){

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employees

                foreach ($oes as $oe) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }else{

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }

                        }

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['hotel_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    //SMS to Spoc

                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['user_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['user_name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Hotel',$taxivaxi_support_numbers];

                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe['people_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Hotel',$taxivaxi_support_numbers];

                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Reject!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectSpocHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = 'NA';

        }

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and user_id = '$auth_id' and status_auth_taxivaxi = 0");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_spoc = '2', spoc_cancel_date=now(),status='Cancelled By SPOC',spoc_cancel_reason = '$reason'  where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,

						a.corporate_name from hotel_bookings `b`

						left join users `u` on b.user_id = u.id

						left join admins `a` on b.admin_id = a.id

						where b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb);

                //Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['reference_no'] = $resultb['reference_no'];

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                $email_content_details = $this->getEmailContentData($admin_id);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['hotel_support_number'];

                if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $booking_details["user_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details['user_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $booking_details['user_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe['people_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                }

                        if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc',  'oe', $booking_details["user_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails']))

                                sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                        }

                foreach ($oes as $oe) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                            if($oe['people_email'] != $booking_details['email'])

                                sendEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc',  'oe', $oe["people_name"],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $booking_details['email'])

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }else{

                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            }

                        }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Cancel!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    //*********************************************************************************************************************//

    //Taxivaxi Portal

    //**************************************************************************************************//

    //Request for Higher Bucket Approval By TaxiVaxi

    private function requestBucketApproval()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $bucket = $this->_request['bucket'];

        $reason = '';

        if ($this->_request['reason_bucket_approval']) {

            $reason = $this->_request['reason_bucket_approval'];

        }

        try {

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = 4, reason_bucket_approval = '$reason', new_bucket_requested = '$bucket', request_bucket_time = now(), status_auth_taxivaxi = 4,status='Pending for Bucket Approval' where id = '$booking_id'");

            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $ref_no = $booking_details['reference_no'];

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                //Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

						p.*

						from people_hotel_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                //Email to Employees

                /* foreach($oes as $oe)

                {

                $mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);

                sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);

                } */

                //Email to approvers

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested higher bucket approval. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>Area: " . $booking_details['city'] . "<br>Check-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "<br>Room Type: " . $booking_details['room_type_name'] . "<br>Room Occupancy: " . $booking_details['room_occupancy'] . "<br>New Bucket Requested: " . $bucket . "<br>Reason for Request: " . $reason . "<br><br>Please call at " . $taxivaxi_support_numbers . " for any query.<br><br>Regards,<br>TaxiVaxi Corporate";

                    sendEmail($booking_details['approver1_email'] . "," . $booking_details['approver2_email'], "$ref_no | Request for Higher Bucket Approval", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = "Dear Sir/Ma'am,<br><br>Cotrav has requested higher bucket approval. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>Area: " . $booking_details['city'] . "<br>Check-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "<br>Room Type: " . $booking_details['room_type_name'] . "<br>Room Occupancy: " . $booking_details['room_occupancy'] . "<br>New Bucket Requested: " . $bucket . "<br>Reason for Request: " . $reason . "<br><br>Please call at " . $taxivaxi_support_numbers . " for any query.<br><br>Regards,<br>Cotrav";

                    sendCotravCustomizeEmail($booking_details['approver1_email'] . "," . $booking_details['approver2_email'], "$ref_no | Request for Higher Bucket Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Requested New Bucket Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Process Your Request!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    //Get All Bookings with Details

    private function getAllHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            $sql = mysqli_query($this->db, "SELECT b.*,rt.name `room_name`,u.user_name,u.user_contact from bookings `b` left join user_bookings `ub` on ub.booking_id = b.id left join users `u` on u.id = ub.user_id left join cities `c` on b.to_city = c.id left join room_types `rt` on b.room_type = rt.id order by arrival_datetime desc");

            $current_time = time();

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql)) {

                    //$bk_time = strtotime($rlt['pickup_datetime']) + (12*60*60);

                    /* if($type == '1') //Active Bookings

                    {

                    if($bk_time > $current_time)

                    array_push($result, $rlt);

                    }

                    elseif($type == '2') //Old Bookings

                    {

                    if($bk_time < $current_time)

                    array_push($result, $rlt);

                    }

                    elseif($type == '3') // Rejected Bookings

                    {

                    array_push($result, $rlt);

                    } */

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllTaxivaxiHotelBookings()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $user_id = $this->_request['user_id'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            switch ($type) {

                case '1': //Active (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,c.tbo_city_code,a.is_self_payment,a.has_auth_level_after_options,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,s.name as state_name,sga.email `approver1_email`,ga.email `approver2_email`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

        				left join group_authenticater `ga` on ga.id = g.authenticater_id

        				left join subgroups `sg` on b.subgroup_id = sg.id

        				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

						left join admins `a` on g.admin_id = a.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                        left join cities `c` ON c.id = b.city_id

                        left join states `s` ON s.id = c.state_id

                        LEFT JOIN taxivaxi_admins tr_sub 

                            ON u.hotel_rm_ids IS NOT NULL 

                            AND u.hotel_rm_ids != '' 

                            AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

                        where b.status_auth_taxivaxi in (0,1,4)

                        and (

                            a.has_auth_level_after_options = 1 

                            OR (b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) )    

                        ) ";

                        break;

                        // where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";

                    }

                case '10': //Active (Unassigned) - Tango April 2023

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.ass_code = 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '4': //Archived Assigned

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 ";

                        break;

                    }

                case '3': //Archived Unassigned

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";

                        break;

                    }

                case '5': //Cancelled /Rejected

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 ";

                        break;

                    }

                case '2': //Active (Assigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                       left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                       LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.dep_datetime > NOW() ";

                        break;

                    }

                case '6': // Today's Check-ins

                    {

                        $cur_date = date('Y-m-d');

                        $next_date = date('Y-m-d', strtotime(' +1 day'));

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                    where b.arrival_datetime>='$cur_date' and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)

                    ";

                        break;

                    }

                case '7': // Today's Check-outs

                    {

                        $cur_date = date('Y-m-d');

                        $next_date = date('Y-m-d', strtotime(' +1 day'));

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                    where b.dep_datetime>='$cur_date' and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)

                    ";

                        break;

                    }

                case '8': //TBA (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.no_of_seats = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";

                        break;

                    }

                case '9': //TBA (Assigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

						from hotel_bookings `b`

						left join hotel_invoice `i` on i.id = b.invoice_id

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.no_of_seats = 0 and i.is_billed = 0";

                        break;

                    }

                case '1-0': //Active (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,h.hotel_name `soft_assign_hotel_name`

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join `groups` `g` on b.group_id = g.id

                            left join admins `a` on g.admin_id = a.id

                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                            left join hotels `h` on b.tba_hotel_id = h.id

                            LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

                            where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";

                        break;

                    }

                case '1-1': //Active Non TBA(Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                from hotel_bookings `b`

                                left join room_types `rt` on b.room_type = rt.id

                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                left join users `u` on b.user_id = u.id

                                left join `groups` `g` on b.group_id = g.id

                                left join admins `a` on g.admin_id = a.id

                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

                                where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '1-2': //Active (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                    from hotel_bookings `b`

                                    left join room_types `rt` on b.room_type = rt.id

                                    left join room_types `rt2` on b.room_type_2 = rt2.id

                                    left join users `u` on b.user_id = u.id

                                    left join `groups` `g` on b.group_id = g.id

                                    left join admins `a` on g.admin_id = a.id

                                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                   left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                   LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

                                    where b.admin_id!=1 AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '3-0': //TBA Pending

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

                                            from hotel_bookings `b`

                                            left join room_types `rt` on b.room_type = rt.id

                                            left join room_types `rt2` on b.room_type_2 = rt2.id

                                            left join users `u` on b.user_id = u.id

                                            left join `groups` `g` on b.group_id = g.id

                                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                            left join admins `a` on g.admin_id = a.id where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";

                        break;

                    }

                case '3-1': //TBA Updated

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

                                                from hotel_bookings `b`

                                                left join room_types `rt` on b.room_type = rt.id

                                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                                left join users `u` on b.user_id = u.id

                                                left join `groups` `g` on b.group_id = g.id

                                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                                left join admins `a` on g.admin_id = a.id where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";

                        break;

                    }

                case '3-2': //Non TCS Bookings

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`

                                                from hotel_bookings `b`

                                                left join room_types `rt` on b.room_type = rt.id

                                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                                left join users `u` on b.user_id = u.id

                                                left join `groups` `g` on b.group_id = g.id

                                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                                left join admins `a` on g.admin_id = a.id where b.admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";

                        break;

                    }

                case '1-3': //TCS Non TBA Bookings

                    {

                       $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                    from hotel_bookings `b`

                                    left join room_types `rt` on b.room_type = rt.id

                                    left join room_types `rt2` on b.room_type_2 = rt2.id

                                    left join users `u` on b.user_id = u.id

                                    left join `groups` `g` on b.group_id = g.id

                                    left join admins `a` on g.admin_id = a.id

                                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                                   left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                                   LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0

                                    where b.admin_id=1 AND b.status_spoc = 1 and  b.no_of_seats > 0  AND b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

            }

             if ($type != '10') {

                $query .= " AND b.ass_code != 'Tango April 2023'  GROUP BY b.id";

            }

            if ($type == '1' || $type == '1-0' || $type == '1-1' || $type == '1-2' || $type == '1-3') {

                $TBAPending = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where b.is_tba_booking=1 and b.no_of_seats= 0 AND b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");

                $countRow = mysqli_fetch_assoc($TBAPending);

                $activeTBAPendCount = $countRow['COUNT(b.id)'];

                $TBAUpdated = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 AND b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");

                $countRow = mysqli_fetch_assoc($TBAUpdated);

                $activeTBAUpdatedCount = $countRow['COUNT(b.id)'];

                $NonTCS = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where b.admin_id!=1 AND b.ass_code != 'Tango April 2023' AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");

                $countRow = mysqli_fetch_assoc($NonTCS);

                $TCSBookingCount = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where b.admin_id=1 AND b.ass_code != 'Tango April 2023' AND  b.no_of_seats > 0  AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");

                $countTCSRow = mysqli_fetch_assoc($TCSBookingCount);

                // $activeNonTCSBookingCount = $countRow['COUNT(b.id)'];           

               if($countRow['COUNT(b.id)']==NULL || $countRow['COUNT(b.id)']==0){

                    $activeNonTCSBookingCount = 0;

                } else {

                    $activeNonTCSBookingCount = $countRow['COUNT(b.id)'];

                }

                if($countTCSRow['COUNT(b.id)']==NULL || $countTCSRow['COUNT(b.id)']==0){

                    $activeTCSBookingCount = 0;

                } else {

                    $activeTCSBookingCount = $countTCSRow['COUNT(b.id)'];

                }

                $allBookings = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where b.ass_code != 'Tango April 2023' AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");

                $countRow = mysqli_fetch_assoc($allBookings);

                $activeallBookingCount = $countRow['COUNT(b.id)'];

            }

            if ($type == '3' || $type == '3-0' || $type == '3-1' || $type == '3-2') {

                $TBAPending = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b` where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");

                $countRow = mysqli_fetch_assoc($TBAPending);

                $TBAPendCount = $countRow['COUNT(b.id)'];

                $TBAUpdated = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b` where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");

                $countRow = mysqli_fetch_assoc($TBAUpdated);

                $TBAUpdatedCount = $countRow['COUNT(b.id)'];

                $NonTCS = mysqli_query($this->db, "SELECT COUNT(b.id) from hotel_bookings `b`

                where admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");

                $countRow = mysqli_fetch_assoc($NonTCS);

                $TCSBookingCount = mysqli_query($this->db, "SELECT COUNT(b.id) from hotel_bookings `b`

                where admin_id=1 and b.status_spoc = 1 and b.no_of_seats > 0 AND b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");

                $countTCSRow = mysqli_fetch_assoc($TCSBookingCount);

                // $NonTCSBookingCount = $countRow['COUNT(b.id)'];

               if($countRow['COUNT(b.id)']==NULL || $countRow['COUNT(b.id)']==0){

                    $NonTCSBookingCount = 0;

                } else {

                    $NonTCSBookingCount = $countRow['COUNT(b.id)'];

                }

                if($countTCSRow['COUNT(b.id)']==NULL || $countTCSRow['COUNT(b.id)']==0){

                    $activeTCSBookingCount = 0;

                } else {

                    $activeTCSBookingCount = $countTCSRow['COUNT(b.id)'];

                }

                $allBookings = mysqli_query($this->db, "SELECT COUNT(b.id)

                from hotel_bookings `b`

                where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime");

                $countRow = mysqli_fetch_assoc($allBookings);

                $allBookingCount = $countRow['COUNT(b.id)'];

            }

            // Get Operation Management Access Details

            $user_id = $this->_request['user_id'];

            $sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 6");

            $rslt_access = "";

            while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {

                //array_push($rslt_access, $rlt);

                $rslt_access = $rlt['admin_id'] . ",";

            }

            if (mysqli_num_rows($sql_get_access) > 0) {

                $query .= " AND b.admin_id IN ('$rslt_access')";

            }

            if ($type == '9' || $type == '8' || $type == '1' || $type == '1-0' || $type == '1-1' || $type == '1-2' || $type == '1-3' || $type == '10' || $type == '2') {

                $query .= " order by b.arrival_datetime asc";

            } else {

                $query .= " order by b.arrival_datetime desc";

            }

            // END Get Operation Management Access Details

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['id'];

                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from

						hotel_booking_accept_log `hbal`

						left join taxivaxi_admins `ta` on hbal.taxivaxi_user_id = ta.id

						WHERE hbal.booking_id = '$booking_id' ORDER BY hbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {

                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];

                    } else {

                        $rlt['accepted_by_name'] = '';

                    }

                    $rlt['employee_name'] = 'NA';

                    $rlt['employee_contact'] = 'NA';

                    $rlt['employee_email'] = 'NA';

                    $rlt['employee_cid'] = 'NA';

                  /* $sql2 = mysqli_query($this->db, "select p.id as people_id,p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    $people = array();

                    while ($rlt2 = mysqli_fetch_array($sql2)) {

                        array_push($people, $rlt2);

                    }

                    $rlt['People'] = $people;*/

                    /*  $sqlslslsl = "SELECT tbts.*,ta.username from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";

                    $sql3 = mysqli_query($this->db, $sqlslslsl);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {

                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";

                    } else {

                        $taxivaxi_comment1 = "";

                        $taxivaxi_comment2 = "";

                    }

                    $rlt['taxi_booking_status'] = $taxivaxi_comment1;

                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;*/

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result, 'TBAPendingBookingCount' => $TBAPendCount, 'TBAUpdateBookingCount' => $TBAUpdatedCount, 'NonTCSBookCount' => $NonTCSBookingCount, 'allBookingCount' => $allBookingCount, 'activeTBAPendCount' => $activeTBAPendCount, 'activeTBAUpdatedCount' => $activeTBAUpdatedCount, 'activeNonTCSBookingCount' => $activeNonTCSBookingCount, 'activeallBookingCount' => $activeallBookingCount,'activeTCSBookingCount'=>$activeTCSBookingCount);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $query);

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function acceptTaxivaxiHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings WHERE id = '$booking_id' and status_auth_taxivaxi in (1,3)");

            if (mysqli_num_rows($sql) > 0) {

                $response = array('success' => "0", 'error' => "Hotel Booking # $booking_id is already accepted.");

                $this->response($this->json($response), 200);

            }

            $sql = mysqli_query($this->db, "SELECT ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings

            left join admins `a` on a.id = hotel_bookings.admin_id

            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

            WHERE hotel_bookings.id = '$booking_id'");

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sms_sender_id = $booking_details['sms_sender_id'];

            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

            $is_sms_sent = $booking_details['is_sms_sent'];

            $status = '';

            if ($sms_sender_id == 'TXIVXI'){

                $status = 'Accepted By TaxiVaxi';

            }else if ($sms_sender_id == 'COTRAV'){

                $status = 'Accepted By Vendor';

            }

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='$status', assigned_to='$auth_id' where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "INSERT INTO hotel_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Accept!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectTaxivaxiHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $reason = $this->_request['reason_cancel'];

        $cancelled_by = $this->_request['cancelled_by'];

        $cancellation_rate = $this->_request['cancellation_rate'];

        $cancellation_charge = $this->_request['cancellation_charge'];

        $tax_rate = $this->_request['tax_rate'];

        $tax = $this->_request['tax'];

        $taxivaxi_charge = $this->_request['taxivaxi_charge'];

        $taxivaxi_tax_rate = $this->_request['taxivaxi_tax_rate'];

        $taxivaxi_tax_charge = $this->_request['taxivaxi_tax_charge'];

        $sub_total = $this->_request['sub_total'];

        $sms_nodes = array();

        $image_url = $this->_request['image'];

        $cancellation_paid_by_taxivaxi = $this->_request['cancellation_paid_by_taxivaxi'];

        $is_billable = $this->_request['is_billable'];

        if (!$cancelled_by) {

            $cancelled_by = 'TaxiVaxi';

        }

        try {

            $sql = mysqli_query($this->db, "SELECT ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings

            left join admins `a` on a.id = hotel_bookings.admin_id

            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

            WHERE hotel_bookings.id = '$booking_id'");

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sms_sender_id = $booking_details['sms_sender_id'];

            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

            $is_sms_sent = $booking_details['is_sms_sent'];

            $status = '';

            if ($sms_sender_id == 'TXIVXI'){

                $status = 'Rejected By TaxiVaxi';

            }else if ($sms_sender_id == 'COTRAV'){

                $status = 'Rejected By Vendor';

            }

            if ($cancelled_by) {

                switch ($cancelled_by) {

                    case 'Spoc':{

                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set

							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'

							where id = '$booking_id'");

                            break;

                        }

                    case 'Approver 1':{

                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set

							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'

							where id = '$booking_id'");

                            break;

                        }

                    case 'Approver 2':{

                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set

							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'

							where id = '$booking_id'");

                            break;

                        }

                    case 'TaxiVaxi':{

                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '2' , taxivaxi_reject_time = now(), taxivaxi_reject_reason = '$reason',cancelled_email='$image_url',status='$status' where id = '$booking_id'");

                            break;

                        }

                }

            }

            if ($query) {

                mysqli_query($this->db, "INSERT INTO hotel_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                mysqli_query($this->db, "UPDATE hotel_bookings set is_cancelled=1,last_rejected_by = '$auth_id',last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.id = '$booking_id'");

                $is_assign = 0;

                $admin_id = 0;

                $is_invoice = 0;

                $invoice_id = 0;

                $checkin_date = "";

                $sms_spoc = '';

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $is_assign = $booking_details['is_assign'];

                    $admin_id = $booking_details['admin_id'];

                    $is_invoice = $booking_details['is_invoice'];

                    $invoice_id = $booking_details['invoice_id'];

                    $reference_no = $booking_details['reference_no'];

                    $checkin_date = date('d M Y', strtotime($booking_details['arrival_datetime']));

                    $oes = [];

                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                        $oes[] = $rlt2;

                    }

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Rejected");

                    $this->response($this->json($response), 200);

                }

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $ref_no = $booking_details['reference_no'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                if ($is_assign == 0) {

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');

                        sendEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,'Vendor', 'spoc',$booking_details['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                    //Email to Employees

                    foreach ($oes as $oe) 

                    {

                            if ($sms_sender_id == 'TXIVXI'){

                                $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);

                                if($oe['people_email'] != $booking_details['email'])

                                    sendEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id);

                                $mail_body = cthotelBookingRejected($booking_details, $oes,'Vendor',  'oe', $oe["people_name"],$email_content_details);

                                if(empty($email_content_details['cc_emails'])){

                                    if($oe['people_email'] != $booking_details['email'])

                                        sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                                }else{

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                                }

                            }

                    }

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $regards = $email_content_details['regards'];

                    $support_number = $email_content_details['hotel_support_number'];

                    $action_by = $email_content_details['action_by'];

                    if ($sms_sender_id == 'TXIVXI'){

                        //SMS to SPOC

                        $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: $checkin_date\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                        sendESMS($booking_details['user_contact'], $sms_spoc);

                    }else if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_cotrav"; 

                        $placeholders = [

                            'name' => $booking_details['user_name'],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details['user_contact'],

                            'placeholders' => $placeholders

                        ];

                        $user_name = $booking_details['user_name'];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                        $dynamicData = [$user_name,$refno,'Hotel',$action_by,$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);

                        }

                    } 

                    foreach ($oes as $oe) {

                        if ($sms_sender_id == 'COTRAV'){

                            $template_name = "booking_rejected_by_cotrav"; 

                            $placeholders = [

                                'name' => $oe['people_name'],

                                'reference_no' => $booking_details['reference_no'],

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $oe['people_contact'],

                                'placeholders' => $placeholders

                            ];

                            $user_name = $oe['people_name'];

                            $refno = $booking_details['reference_no'];

                            // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];

                            $dynamicData = [$user_name,$refno,'Hotel',$action_by,$support_number,$regards];

                            if($is_whatsapp_sent){

                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);

                            }

                        }

                    }

                }

                  if ($is_invoice == 1) {

                    mysqli_query($this->db, "UPDATE hotel_bookings SET status = 'Invoice Cancelled' where id = '$booking_id' ");

                    if($is_billable == 1){

                        mysqli_query($this->db, "UPDATE hotel_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='1',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi',paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");

                    }else{

                        mysqli_query($this->db, "UPDATE hotel_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi',paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");

                    }

                    }else{

                        mysqli_query($this->db, "UPDATE hotel_bookings SET status = '$status' where id = '$booking_id' ");

                    }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Id '.$reference_no.' has been cancelled successfully.', 'SMS SPOC' => $sms_spoc);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Reject!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

   private function assignHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $assigned_hotel = mysqli_escape_string($this->db, $this->_request['assigned_hotel']);

        $assigned_room_type = $this->_request['assigned_room_type'];

        $assigned_hotel_address = mysqli_escape_string($this->db, $this->_request['assigned_hotel_address']);

        $hotel_contact = mysqli_escape_string($this->db, $this->_request['hotel_contact']);

        $hotel_email = mysqli_escape_string($this->db, $this->_request['hotel_email']);

        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);

        $daily_breakfast = $this->_request['daily_breakfast'];

        $meal_plan = $this->_request['meal_plan'];

        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

        $seller_voucher = $this->_request['seller_voucher'];

        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);

        $is_prepaid_booking = $this->_request['is_prepaid_booking'];

        $agent_id = $voucher_number;

        $service_tax_paid = $this->_request['service_tax_paid'];

        $taxivaxi_comment = $this->_request['taxivaxi_comment'];

        $is_ac_room = $this->_request['is_ac_room'];

        $room_price = $this->_request['room_price'];

        $hotel_id = $this->_request['hotel_id'];

        $is_vendor_registered = $this->_request['is_vendor_registered'];

        $vendor_gst_id = $this->_request['vendor_gst_id'];

        $vendor_bill_no = $this->_request['vendor_bill_no'];

        $vendor_bill_date = $this->_request['vendor_bill_date'];

        $sac_code = $this->_request['sac_code'];

        if ($this->_request['vendor_tax_amount']) {

            $vendor_tax_amount = $this->_request['vendor_tax_amount'];

        } else {

            $vendor_tax_amount = 0;

        }

        if ($this->_request['vendor_tax_category']) {

            $vendor_tax_category = $this->_request['vendor_tax_category'];

        } else {

            $vendor_tax_category = 'NA';

        }

        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];

        if ($this->_request['vendor_taxable_amount']) {

            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];

        } else {

            $vendor_taxable_amount = 0;

        }

        if ($this->_request['vendor_non_taxable_amount']) {

            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];

        } else {

            $vendor_non_taxable_amount = 0;

        }

        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];

        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];

        $vendor_room_nights = $this->_request['vendor_room_nights'];

        $commission_earned = $this->_request['commission_earned'];

        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];

        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];

        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;

        $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;

        $sms_nodes = array();

        if (!$booking_id) {

            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');

            $this->response($this->json($response), 200);

        }

        $hotel_comment = $this->_request['hotel_comment'];

        try 

        {

            if($auth_id != '8' && $auth_id != '6')

            {

                $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");

                if (mysqli_num_rows($sqlpaymentraised) > 0) {

                    $response = array('success' => "0", 'message' => 'Booking cannot be reassigned.','error' => 'Booking cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');

                    $this->response($this->json($response), 200);

                }

            }

            $status = 'Assigned';

            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) == 0) {

                $status = "TBA Assigned";

            }

            $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status

                    from hotel_invoice

                    where  booking_id = '$booking_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $invoice_status =   $result['invoice_status'];

                if($invoice_status != null && $invoice_status != 0){

                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 6 && $invoice_status != 7){

                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');

                        $this->response($this->json($response), 200);

                    }

                }

            }

            // $response = array('success' => "0", 'message' => $invoice_status);

            // $this->response($this->json($response), 200);

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 

            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 

            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 

            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 

            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 

            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment' 

            WHERE id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,

                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 

                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 

                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 

                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,

                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 

                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 

                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 

                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,

                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent

                    from hotel_bookings `b`

                    left join hotel_invoice `i` on b.invoice_id = i.id

                    left join users `u` on b.user_id = u.id

                    left join people_hotel_bookings `pb` on pb.booking_id = b.id

                    left join people `p` on pb.people_id = p.id

                    left join room_types `rt` on b.assigned_room_type = rt.name

                    left join admins `a` on b.admin_id = a.id

                    left join hotels `h` on b.hotel_id = h.id

                    left join hotel_billing_entities `hbe` on h.id = hbe.hotel_id

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.id = '$booking_id' LIMIT 1");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $booking_details['hotel_comment'] = $hotel_comment;

                if(empty($resultb['beneficiary_name'])){ 

                    $resultb['beneficiary_name'] = 'NA';

                } else { 

                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];

                }

                if(empty($resultb['beneficiary_account_no'])){ 

                    $resultb['beneficiary_account_no'] = 'NA';

                } else { 

                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];

                }

                if(empty($resultb['bank_name'])){ 

                    $resultb['bank_name'] = 'NA';

                } else { 

                    $resultb['bank_name'] = $resultb['bank_name'];

                }

                if(empty($resultb['ifsc_code'])){ 

                    $resultb['ifsc_code'] = 'NA';

                } else { 

                    $resultb['ifsc_code'] = $resultb['ifsc_code'];

                }

                if(empty($resultb['upi_id'])){ 

                    $resultb['upi_id'] = 'NA';

                } else { 

                    $resultb['upi_id'] = $resultb['upi_id'];

                }

                $booking_details = $resultb;

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                if ($admin_id != '1') {

                    $booking_details['room_type_name'] = $assigned_room_type;

                }

                if ($booking_details['is_ac_room'] == '0') {

                    $booking_details['is_ac_room'] = "No";

                } else {

                    $booking_details['is_ac_room'] = "Yes";

                }

                /* if($booking_details['daily_breakfast'] == '0')

                {

                $booking_details['daily_breakfast'] = "No";

                }

                else

                {

                $booking_details['daily_breakfast'] = "Yes";

                } */

                $booking_details['voucher_number'] = $voucher_number;

                $days = $booking_details['days'];

                $billing_state_id = $booking_details['billing_state_id'];

                /* To put in right Invoice bucket */

                $has_billing_spoc_auth_level = $booking_details['has_billing_spoc_auth_level'];

                $has_billing_admin_auth_level = $booking_details['has_billing_admin_auth_level'];

                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {

                    $invoice_status = 1;

                } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {

                    $invoice_status = 2;

                } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {

                    $invoice_status = 6;

                }

                /* End - To put in right Invoice bucket */

                $arrival_date = $resultb['arrival_datetime'];

                $departure_date = $resultb['dep_datetime'];

                $auth_accept_time = $resultb['auth_accept_time'];

                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);

                $current_time_diff = 0; // Difference in hours

                //if($admin_id == '46')  //In case of Huawei

                //{

                //    $send_email = 0;

                //    $send_sms = 1;

                //}

                if (time() > (strtotime($arrival_date) + 86400)) {

                    $current_time_diff = 1;

                    $send_email = 0;

                    $send_sms = 0;

                }

                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);

                $this->response($this->json($response),200); */

                $hotel_mgmt_fee = 0;

                if ($days > 14) {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];

                } elseif ($days > 7) {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];

                } else {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];

                }

                $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];

                $reference_no = $resultb['reference_no'];

                $location = $resultb['city'];

                $no_of_seats = $resultb['no_of_seats'];

                $days = $resultb['days'];

                $checkin_date = date('d M Y', strtotime($resultb['arrival_datetime']));

                $invoice_id = $resultb['invoice_id'];

                $is_billed = $resultb['is_billed'];

                //Create Invoice

                $bucket_price = 0;

                if ($no_of_seats == '1') {

                    $bucket_price = $resultb['price_1'];

                } elseif ($no_of_seats == '2') {

                    $bucket_price = $resultb['price_2'];

                }

                if($admin_id == '1' && $assigned_room_type != 'Bucket 5')

                    $room_price = $bucket_price * $days;

                $per_day_price = $room_price / $days;

                $room_igst = 0;

                $room_cgst = 0;

                $room_sgst = 0;

                $room_igst_rate = 0;

                $room_cgst_rate = 0;

                $room_sgst_rate = 0;

                /*if ($per_day_price >= 1000 && $per_day_price < 7500) {

                    if ($billing_state_id == '35') {

                        $room_cgst_rate = 6;

                        $room_sgst_rate = 6;

                    } else {

                        $room_igst_rate = 12;

                    }

                } elseif ($per_day_price >= 7500) {

                    if ($billing_state_id == '35') {

                        $room_cgst_rate = 9;

                        $room_sgst_rate = 9;

                    } else {

                        $room_igst_rate = 18;

                    }

                }*/

                /* elseif($per_day_price >= 7500)

                {

                if($billing_state_id == '35')

                {

                $room_cgst_rate = 14;

                $room_sgst_rate = 14;

                }

                else

                {

                $room_igst_rate = 28;

                }

                } */

                /*if ($admin_id == '46' || $admin_id == '56') { //Huawei or Kama

                    $room_cgst_rate = 9;

                    $room_sgst_rate = 9;

                    $room_igst_rate = 0;

                }*/

                if($admin_id != '1')

                    $room_igst_rate = 18;

                $total_ex_tax = $room_price;

                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;

                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;

                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;

                $tax_on_room = $room_cgst + $room_igst + $room_sgst;

                $total = $total_ex_tax + $tax_on_room;

                $management_fee = $hotel_mgmt_fee * $days;

                if($is_hotel_mgmt_fee_per_booking)

                    $management_fee = $hotel_mgmt_fee;

                if($admin_id == '56') //If Kama, apply 2% management fee

                {

                    $management_fee = 0.02 * $total;

                }

                $mgmt_fee_igst = 0;

                $mgmt_fee_cgst = 0;

                $mgmt_fee_sgst = 0;

                $mgmt_fee_igst_rate = 0;

                $mgmt_fee_cgst_rate = 0;

                $mgmt_fee_sgst_rate = 0;

                if ($billing_state_id == '35') {

                    $mgmt_fee_cgst_rate = 9;

                    $mgmt_fee_sgst_rate = 9;

                } else {

                    $mgmt_fee_igst_rate = 18;

                }

                $taxivaxi_tax_rate = 18;

                $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;

                $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;

                $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;

                //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;

                $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;

                $sub_total = $total + $management_fee + $taxivaxi_tax_charge;

                $oes = array();

                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");

                if (mysqli_num_rows($sqlp) > 0) {

                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                        $oes[] = $rltp;

                    }

                }

                /* else

                {

                $response = array('success' => "0", 'error' => "Passengers Not Found");

                $this->response($this->json($response),200);

                } */

                $booking_details['People'] = $oes;

                $voucher = '';

                if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher

                    if ($sms_sender_id == 'TXIVXI'){

                        $voucher_html = $this->createVoucherHTML($booking_details);

                        $file_path = $this->createPDF($booking_details, $voucher_html);

                    }else if ($sms_sender_id == 'COTRAV'){

                        $voucher_html = $this->createCotravVoucherHTML($booking_details);

                        $file_path = $this->createCotravPDF($booking_details, $voucher_html);

                    }

                    $voucher = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';

                }

                // $response = array('success' => "0", 'error' => $voucher);

                // $this->response($this->json($response),200);

                $booking_details['costing_including_gst']=$total;

                if (!$invoice_id) {

                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"

                            . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "

                            . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "

                            . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "

                            . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"

                            . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "

                            . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "

                            . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "

                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "

                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"

                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "

                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "

                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "

                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"

                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"

                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "

                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "

                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"

                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");

                    $invoice_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }

                } else {

                    if (!$is_billed) {

                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'

							WHERE  id = '$invoice_id'");

                    }

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }

                }

                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,

                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',

                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");

                mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");

                if ($current_time_diff == 0) { // If fresh booking, send email

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);

                    }

                    if ($send_email == 1) {

                        if ($status == 'Assigned') 

                        {

                            if ($sms_sender_id == 'TXIVXI'){

                                sendSwiftMail_New($booking_details['user_email'],  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                if ($admin_id == '56') // Kama Ayurveda

                                {

                                    sendSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }

                                if ($admin_id == '138') // Pragati

                                {

                                    sendSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id);

                                if(empty($email_content_details['cc_emails']))

                                    sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                if ($admin_id == '56') // Kama Ayurveda

                                {

                                    sendCustomizeCotravSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                }

                                if ($admin_id == '138') // Pragati

                                {

                                    sendCustomizeCotravSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                }

                            }

                        } 

                        else {

                            if ($sms_sender_id == 'TXIVXI'){

                                sendSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                            }else if ($sms_sender_id == 'COTRAV'){

                                if(empty($email_content_details['cc_emails']))

                                    sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                            }

                        }

                    }

                    //Email to employee

                    foreach ($oes as $oe) {

                        if ($send_email == 1) {

                                $people_name = $oe["people_name"];

                                if ($sms_sender_id == 'TXIVXI'){

                                    $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);

                                    if($oe['people_email'] != $booking_details['user_email'])

                                        sendSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }else if ($sms_sender_id == 'COTRAV'){

                                    $email_content_details = $this->getEmailContentData($admin_id);

                                    $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);

                                    if(empty($email_content_details['cc_emails'])){

                                        if($oe['people_email'] != $booking_details['user_email'])

                                            sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                    }else{

                                        sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                    }

                                }

                        }

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $regards = $email_content_details['regards'];

                        $support_number = $email_content_details['hotel_support_number'];

                        if ($send_sms == 1) {

                            if ($sms_sender_id == 'TXIVXI'){

                                $template_name = "Hotel Booking Assigned"; 

                                $placeholders = [

                                    'name' => $people_name,

                                    'reference_no' => $reference_no,

                                    'hotel' => substr($assigned_hotel, 0, 29),

                                    'hotel_address' => substr($assigned_hotel_address, 0, 29),

                                    'hotel_contact' => $hotel_contact,

                                    'voucher_no' => $voucher_number,

                                    'room_type' => $assigned_room_type,

                                    'checkedin_date' => $checkin_date,

                                    'number' => $taxivaxi_support_numbers

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }else if ($sms_sender_id == 'COTRAV'){

                                $template_name = "booking_assigned"; 

                                $placeholders = [

                                    'name' => $people_name,

                                    'reference_no' => $reference_no,

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }

                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";

                            // sendSMS($oe['people_contact'], $msg);

                            //Send WhatsApp Message

                            $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];

                            if ($sms_sender_id == 'TXIVXI'){

                                sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);

                            }else if($sms_sender_id == 'COTRAV'){

                                if($is_whatsapp_sent){

                                    if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){

                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];

                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);

                                    }else{

                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];

                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);

                                    }

                                }

                            }

                            // sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);

                            //$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);

                        }

                    }

                }

                $currentDateTime = new DateTime(); 

                $arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body1 = bookingAssignedToHotel($booking_details, $oes);

                    if ($arrivalDateTime > $currentDateTime) {

                    //sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "Taxivaxi Corporate<hotel@taxivaxi.com>");

                    }

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);

                    if ($arrivalDateTime > $currentDateTime) {

                    //sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);

                    }

                    if ($sms_sender_id == 'COTRAV'){

                        $refno = $booking_details['reference_no'];

                        $number =TAXIVAXI_HOTEL_NUMBER;

                        $dynamicData = [$refno,$number];

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);

                    }

                }

                if($is_sms_sent){

                     newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully', 'invoice_id' => $invoice_id);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Assign!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function editVendorBilling()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $booking_id = $this->_request['booking_id'];

        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

        $is_vendor_registered = $this->_request['is_vendor_registered'];

        $vendor_gst_id = $this->_request['vendor_gst_id'];

        $vendor_bill_no = $this->_request['vendor_bill_no'];

        $vendor_bill_date = $this->_request['vendor_bill_date'];

        $sac_code = $this->_request['sac_code'];

        $vendor_tax_amount = $this->_request['vendor_tax_amount'];

        $vendor_tax_category = $this->_request['vendor_tax_category'];

        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];

        $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];

        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];

        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];

        $vendor_room_nights = $this->_request['vendor_room_nights'];

        $commission_earned = $this->_request['commission_earned'];

        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];

        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;

        $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;

        //Do Not Allow Reassign if the booking has been assigned

        if($auth_id != '8' && $auth_id != '6')

        {

            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");

            if (mysqli_num_rows($sqlpaymentraised) > 0) {

                $response = array('success' => "0", 'message' => 'Vendor Details cannot be changed.','error' => 'Vendor Details cannot be changed. Kindly contact your administrator for further assistance in making any changes.');

                $this->response($this->json($response), 200);

            }

        }

        try {

            if ($invoice_id) {

                mysqli_query($this->db, "UPDATE hotel_invoice set paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '1', vendor_gst_id ='' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount', vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_amount_paid_to = '$vendor_amount_paid_to', vendor_tax_paid_to = '$vendor_tax_paid_to', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned'

						WHERE  id = '$invoice_id'");

                if (mysqli_error($this->db)) {

                    $response = array('success' => "0", 'error' => mysqli_error($this->db));

                    $this->response($this->json($response), 200);

                }

                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");

            } else {

                $response = array('success' => "0", 'error' => 'Invoice ID Not Supplied');

                $this->response($this->json($response), 200);

            }

            $result = array('message' => 'Vendor Billing Edited Successfully', 'invoice_id' => $invoice_id);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addHotelBookingEmployees()

    {

        $token_id = $this->_request['access_token'];

        $spoc_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        $no_of_seats = $this->_request['no_of_seats'];

        if ($no_of_seats == '1') {

            $room_occupancy = 'Single';

        } else {

            $room_occupancy = 'Double';

        }

        $arrival_datetime = '0000-00-00';

        $dep_datetime = '0000-00-00';

        $sqlp = mysqli_query($this->db, "select arrival_datetime, dep_datetime FROM hotel_bookings WHERE id = '$booking_id'");

        if (mysqli_num_rows($sqlp) > 0) {

            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

            $arrival_datetime = $rltp['arrival_datetime'];

            $dep_datetime = $rltp['dep_datetime'];

        } else {

            $response = array('success' => "0", 'error' => 'Booking Not Found');

            $this->response($this->json($response), 200);

        }

        mysqli_query($this->db, "DELETE FROM people_hotel_bookings WHERE booking_id = '$booking_id'");

        for ($i = 1; $i <= (int) $no_of_seats; $i++) {

            $people_id = $this->_request['employee_id_' . $i];

            //Insert into people_bookings

            /*$q = "SELECT b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id 

            WHERE (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 

            AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) OR ('$dep_datetime' 

            BETWEEN b.arrival_datetime AND b.dep_datetime)) AND pb.people_id = '$people_id'";*/

            $q = "SELECT b.id, b.reference_no, b.admin_id from hotel_bookings `b` "

            . "INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id "

            . "WHERE b.admin_id = 1 AND (b.is_early_checkout = 1 AND b.early_checkout_datetime < '$arrival_datetime') "

            . "AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND "

            . "b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) "

            . "AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) "

            . "OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND "

            . "pb.people_id = '$people_id' LIMIT 1";

            //$response = array('success' => "0", 'error' => $q);

            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $q);

            if (mysqli_num_rows($sql) > 0) 

            {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $admin_id = $rlt['admin_id'];

                if($admin_id == '1')

                {

                    $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');

                    $this->response($this->json($response), 200);

                }

            }

        }

        for ($i = 1; $i <= (int) $no_of_seats; $i++) {

            $people_id = $this->_request['employee_id_' . $i];

            //$this->sendErrorResponse("$people_id");

            mysqli_query($this->db, "INSERT INTO people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");

        }

        $passenger_name_contact_no = '';

        $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");

        if(mysqli_num_rows($sql) > 0)

        {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

            {

                $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";

            }

            $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

        }

        mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy', tba_update_date = NOW(), passenger_details = '$passenger_name_contact_no' WHERE id = '$booking_id'");

        $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,

					u.user_name, u.email `user_email`, u.user_contact,u.user_cid,ssi.sender_id `sms_sender_id`, rt.name `room_type_name`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join users `u` on b.user_id = u.id

					left join room_types `rt` on b.assigned_room_type = rt.name

					left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where  b.id = '$booking_id' LIMIT 1");

        $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

        $booking_details = $resultb;

        $sms_sender_id = $booking_details['sms_sender_id'];

        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

        $is_sms_sent = $booking_details['is_sms_sent'];

        if ($booking_details['status_auth_taxivaxi'] == '3') { //If assigned, create voucher

            $oes = array();

            $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");

            if (mysqli_num_rows($sqlp) > 0) {

                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                    $oes[] = $rltp;

                }

            }

            $booking_details['People'] = $oes;

            if ($sms_sender_id == 'TXIVXI'){

                $voucher_html = $this->createVoucherHTML($booking_details);

                $file_path = $this->createPDF($booking_details, $voucher_html);

            }else if ($sms_sender_id == 'COTRAV'){

                $voucher_html = $this->createCotravVoucherHTML($booking_details);

                $file_path = $this->createCotravPDF($booking_details, $voucher_html);

            }

            $voucher = $this->get_image_url() . "hotel_vouchers/" . $booking_details['reference_no'] . '.pdf';

            foreach ($oes as $oe) {

                if ($oe['people_email'] != '') {

                    $people_name = $oe["people_name"];

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);

                        sendSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);

                        sendCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'bookings@cotrav.co', '', '', $file_path);

                    }

                }

            }

        }

        $result = array('access_token' => $token_id, 'Message' => 'Employee Added Successfully for selected booking ID');

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }

    private function getRoomPrice()

    {

        $token_id = $this->_request['access_token'];

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        //$admin_id = $this->_request['admin_id'];

        $room_type = $this->_request['room_type'];

        $days = $this->_request['days'];

        $query = "SELECT price_1 `room_price` FROM room_types where name = '$room_type'";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $room_price = $rlt['room_price'];

            $rlt1['per_day_room_price'] = $room_price;

            $rlt1['room_price'] = $room_price * $days;

            $this->sendSuccessResponse("result", array('RoomPrice' => $rlt1), "", $token_id);

        } else {

            $this->sendErrorResponse("Price Not Found");

        }

    }

    private function getAllHotelInvoices()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $user_type = $this->_request['user_type'];

        switch ($user_type) {

            case 'taxivaxi': //TaxiVaxi User

                $auth_id = $this->checkTaxivaxiAdmin($token_id);

                break;

            case 'cadmin': //Corporate Admin

                $admin = $this->checkAdmin($token_id);

                $auth_id = $admin['admin_id'];

                break;

            case 'approver1': //Approver 1

                $auth_id = $this->checkAuthone($token_id);

                break;

            case 'approver2':

                $auth_id = $this->checkAuthtwo($token_id);

                break;

            case 'spoc':

                $auth_id = $this->checkEmployee($token_id);

                break;

        }

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            if($type == '100') 

            {

                 $query = "SELECT

                                b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

                                i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,

                                u.user_cid, u.user_name, u.user_contact,

                                a.corporate_code, a.corporate_name

                                from hotel_bookings `b`

                                left join room_types `rt` on b.room_type = rt.id

                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                left join users `u` on b.user_id = u.id

                                left join subgroups `sg` on b.subgroup_id = sg.id

                                left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

                                left join `groups` `g` on b.group_id = g.id

                                left join group_authenticater `ga` on g.authenticater_id = ga.id

                                left join hotel_invoice `i` on b.invoice_id = i.id

                                left join bills `bl` on i.bill_id = bl.id

                                left join admins `a` on b.admin_id=a.id

                                where b.is_invoice = 1 and i.status IN (1,2,3,6,7) AND b.booking_date > '2023-04-01'";

            }

            elseif ($type != '3') { //This can be 3 or 7

                $query = "SELECT

                            b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,

                            u.user_cid, u.user_name, u.user_contact,

                            a.corporate_code, a.corporate_name

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join subgroups `sg` on b.subgroup_id = sg.id

                            left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

                            left join `groups` `g` on b.group_id = g.id

                            left join group_authenticater `ga` on g.authenticater_id = ga.id

                            left join hotel_invoice `i` on b.invoice_id = i.id

                            left join bills `bl` on i.bill_id = bl.id

                            left join admins `a` on b.admin_id=a.id

                            where b.is_invoice = 1 and i.status = '$type'";

            } 

            else {

                $query = "SELECT

                            b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,

                            u.user_cid, u.user_name, u.user_contact,

                            a.corporate_code, a.corporate_name

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join subgroups `sg` on b.subgroup_id = sg.id

                            left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

                            left join `groups` `g` on b.group_id = g.id

                            left join group_authenticater `ga` on g.authenticater_id = ga.id

                            left join hotel_invoice `i` on b.invoice_id = i.id

                            left join admins `a` on b.admin_id=a.id

                            left join bills `bl` on i.bill_id = bl.id

                            where b.is_invoice = 1 and (i.status =3 or i.status=7)";

            }

            switch ($user_type) {

                case 'cadmin': //Corporate Admin

                    $query .= " and b.admin_id = '$auth_id'";

                    break;

                case 'approver1': //Approver 1

                    $query .= " and sga.id = '$auth_id'";

                    break;

                case 'approver2':

                    $query .= " and ga.id = '$auth_id'";

                    break;

                case 'spoc':

                    $query .= " and b.user_id = '$auth_id'";

                    break;

            }

            $query .= " order by b.id desc";

            /* $response = array('success' => "0", 'error' => $query);

            $this->response($this->json($response),200); */

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    // ************* Payments Start ************* //

    private function initiatePaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $request_type = $this->_request['request_type'];

        $booking_id = $this->_request['booking_id'];

        $hotel_id = $this->_request['hotel_id'];

        $booking_refno = $this->_request['booking_refno'];

        $taxivaxi_user_id = $this->_request['taxivaxi_user_id'];

        $taxivaxi_username = $this->_request['taxivaxi_username'];

        if (!$this->_request['requested_date_of_payment']) {

            $requested_date_of_payment = date('Y-m-d', time());

        } else {

            $requested_date_of_payment = $this->_request['requested_date_of_payment'];

        }

        $requested_amount = $this->_request['requested_amount'];

        $requested_account_no = mysqli_escape_string($this->db, $this->_request['requested_account_no']);

        $bank_name = $this->_request['bank_name'];

        $ifsc_code = $this->_request['ifsc_code'];

        $beneficiary_name = $this->_request['beneficiary_name'];

        $request_comment = mysqli_escape_string($this->db, $this->_request['request_comment']);

        $upi_qr_code = $this->_request['upi_qr_code'];

        if (!$booking_id) {

            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            //Insert

            $sql = mysqli_query($this->db, "SELECT b.*, hi.vendor_taxable_amount, hi.vendor_tax_amount, "

                    . "hi.vendor_gst_id, hi.vendor_amount_paid_to, hi.vendor_tax_paid_to, hi.seller_voucher, "

                    . "hi.hotel_voucher, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1, "

                    . "hi.vendor_room_nights, hi.is_vendor_gst_applicable "

                    . "from hotel_bookings `b` "

                    . "left join hotel_invoice `hi` on hi.booking_id=b.id "

                    . "left join room_types `rt3` on b.assigned_room_type = rt3.name "

                    . "where b.id='$booking_id' ");

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $admin_id = $booking_details['admin_id'];

            $checkout_date = $booking_details['dep_datetime'];

            $hourdiff = floor((time() - strtotime($checkout_date)) / 3600);

            if($hourdiff >= 240 && $auth_id != '8')

            {

                $response = array('success' => "0", 'error' => 'Checkout date has been passed by more than 10 days. Payment cannot be raised. Please contact your Site Administrator.');

                $this->response($this->json($response), 200);

            }

            $assigned_room_type = $booking_details['assigned_room_type'];

            $reference_no = $booking_details['reference_no'];

            $hotel_name = $booking_details['assigned_hotel'];

            $city = $booking_details['city'];

            $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];

            $paid_by_taxivaxi = $booking_details['paid_by_taxivaxi'];

            $vendor_nights = $booking_details['vendor_room_nights'];

            $per_night_price = $paid_by_taxivaxi / $vendor_nights;

            $client_total = $booking_details['client_total'];

            $per_night_price_ex_tax = $per_night_price;

            $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi;

            if($is_vendor_gst_applicable == '1')

            {

                $per_night_price_ex_tax = $per_night_price/1.12;

                $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.12;

                if($per_night_price >= 8850)

                {

                    $per_night_price_ex_tax = $per_night_price/1.18;

                    $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.18;

                }

            }

            if($admin_id == '1')

            {

                switch($assigned_room_type)

                {

                    case 'Bucket 1':

                    {

                        if($per_night_price_ex_tax <= 1000)

                            $payment_status = 4;

                        else

                            $payment_status = 2;

                        break;

                    }

                    case 'Bucket 2':

                    {

                        if($per_night_price_ex_tax <= 1200)

                            $payment_status = 4;

                        else

                            $payment_status = 2;

                        break;

                    }

                    case 'Bucket 3':

                    {

                        /*if($per_night_price_ex_tax <= 1400)

                            $payment_status = 4;

                        else*/

                            $payment_status = 2;

                        break;

                    }

                    case 'Bucket 4':

                    {

                        /*if($per_night_price_ex_tax <= 1800)

                            $payment_status = 4;

                        else*/

                            $payment_status = 2;

                        break;

                    }

                    default:

                    {

                        if ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=25) //If margin is greater than equal to 25%, then budget is approved

                             $payment_status = 4;

                        else

                            $payment_status = 2;

                    }

                }

            }

            elseif ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=15) //If margin is greater than equal to 15%, then budget is approved

                $payment_status = 4;

             else 

                $payment_status = 2;

            mysqli_query($this->db, "INSERT INTO hotel_payment_requests(request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, requested_account_no,requested_beneficiary_name,requested_bank_name,requested_ifsc_code, request_comment, hotel_id, upi_qr_code, payment_status, request_type)

        VALUES ('$auth_id', '$booking_id',now(),'$requested_amount','$requested_account_no','$beneficiary_name','$bank_name','$ifsc_code','$request_comment','$hotel_id','$upi_qr_code', $payment_status, '$request_type')");

            $p_r_id = (string) mysqli_insert_id($this->db);

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$p_r_id','Payment Request Raised',NOW(),'Initial Payment Request','$auth_id')");

            mysqli_query($this->db, "UPDATE hotel_bookings set request_payment_status = 1 WHERE id = '$booking_id'");

            $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");

            $payment_records = array();

            if (mysqli_num_rows($sql) > 0) {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $payment_records[] = $rlt;

                }

            }

            $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");

            $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);

            //sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    private function processPaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $payment_req_id = $this->_request['payment_req_id'];

        $amount_paid = $this->_request['amount_paid'];

        $payment_date = $this->_request['payment_date'];

        $response_comment = $this->_request['response_comment'];

        $comment_count = $this->_request['comment_count'];

        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

        if (!$payment_req_id) {

            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            // Update

            if ($response_comment) {

                if ($comment_count == '1') {

                    $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

                } else if ($comment_count == '2') {

                    $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

                } else if ($comment_count == '3') {

                    $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

                } else if ($comment_count == '4') {

                    $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

                } else if ($comment_count == '5') {

                    $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

                }

            } else {

                $query = "UPDATE hotel_payment_requests set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";

            }
            
            

            mysqli_query($this->db, $query);

            $sql = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid` FROM hotel_payment_requests WHERE booking_id='$booking_id'");

            $payment_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_req_id','Payment Paid',NOW(),'$response_comment','$auth_id')");

            if (floatval($payment_details['amount_paid']) >= floatval($paid_by_taxivaxi)) {

                $query1 = "UPDATE hotel_bookings set is_payment_complete = 1 WHERE id='$booking_id'";

                mysqli_query($this->db, $query1);

            }

            $sql = mysqli_query($this->db, "SELECT b.*,a.is_whatsapp_sent,hpr.voucher as request_voucher,hpr.amount_paid,hpr.payment_date,ta.username,ta.contact_no as user_contact,ta.email as user_email,h.hotel_email as hotelemail,h.hotel_contact as hotelcontact,a.sms_sender_id,hi.vendor_room_nights,hi.is_vendor_gst_applicable,hi.paid_by_taxivaxi 

            from hotel_payment_requests `hpr` 

            left join hotel_bookings `b` on hpr.booking_id = b.id 

            left join hotel_invoice `hi` on hi.booking_id = b.id 

            left join hotels `h` on hpr.hotel_id = h.id 

            left join taxivaxi_admins `ta` on ta.id = hpr.response_taxivaxi_user_id 

            left join admins `a` on a.id = b.admin_id 

            where hpr.id = '$payment_req_id'");

            if (mysqli_num_rows($sql) > 0) {

                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $reference_no = $booking_details['reference_no'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $hotel_email = $booking_details['hotelemail'];

                $hotel_contact = $booking_details['hotelcontact'];

                $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];

                $voucher = $booking_details['request_voucher'];

                $booking_id = $booking_details['id'];
                
                $payment_raised_email = $booking_details['user_email'];
                
                $payment_raised_name = $booking_details['username'];
                
                $payment_raised_contact = $booking_details['user_contact'];

                $sqlpeople = mysqli_query($this->db, "SELECT p.* from people p 

                left join people_hotel_bookings phb on phb.people_id = p.id

                where phb.booking_id = '$booking_id'");

                $oes = [];

                if (mysqli_num_rows($sqlpeople) > 0) {

                    while($rltpeople = mysqli_fetch_array($sqlpeople, MYSQLI_ASSOC)){

                        array_push($oes,$rltpeople);

                    }

                }

                $is_gst='';

                if($is_vendor_gst_applicable){

                    $is_gst = 'Yes';

                }else{

                    $is_gst = 'No';

                }
                
                
                if($sms_sender_id == '1'){

                    $mail_body = paymentConfirmation($booking_details);

                    // sendEmail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, 'TaxiVaxi Corporate<hotel@taxivaxi.com>', '');

                    sendSwiftMail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '','',$voucher);

                }else if($sms_sender_id == '5'){

                    $mail_body = ctpaymentConfirmation($booking_details);

                    // sendCotravEmail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '', '');

                    sendCotravSwiftMail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '','',$voucher);

                }
                
                

                foreach($oes as $oe){

                    if($sms_sender_id == '1'){

                        $mail_body = paymentConfirmationEmployee($booking_details,$oe['people_name']);

                        sendEmail($oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body, 'TaxiVaxi Corporate<hotel@taxivaxi.com>', '');

                    }else if($sms_sender_id == '5'){

                        $mail_body = ctpaymentConfirmationEmployee($booking_details,$oe['people_name']);

                        sendCotravEmail($oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body, '', '');

                    }

                }
                
                $vendor_room_nights =$booking_details['vendor_room_nights'];

                $paid_by_taxivaxi =$booking_details['paid_by_taxivaxi'];

                $amount_paid =$booking_details['amount_paid'];

                $payment_date =$booking_details['payment_date'];

                $payment_date = date("d F Y", strtotime($payment_date));

                $username =$booking_details['username'];

                $contact_no =$booking_details['contact_no'];

                if($sms_sender_id == '1'){

                    $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];

                    // sendWhatsappMessageTaxivaxi('payment_confirmation_hotel_vendors', $dynamicData, $hotel_contact);

                    sendWhatsappMessage('payment_confirmation_hotel_vendors', $dynamicData, $voucher, '91'.$hotel_contact,$reference_no);

                }else if($sms_sender_id == '5'){

                    $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];

                    // sendCheerioWhatsTXIVXIappMessageWithoutHeader($hotel_contact,'payment_confirmation_hotel_vendor', $dynamicData);

                    sendCheerioWhatsTXIVXIappMessage($hotel_contact,'payment_confirmation_hotel_vendor', $dynamicData,$voucher,$reference_no);

                }

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                if($is_whatsapp_sent){

                    foreach($oes as $oe){

                        $contact = $oe['people_contact'];

                        $name = $oe['people_name'];

                        if($sms_sender_id == '1'){

                            $dynamicData = ["$name","$reference_no"];

                            sendWhatsappMessageTaxivaxi('hotel_payment_confirmation', $dynamicData, '91'.$contact);

                        }else if($sms_sender_id == '5'){

                            $dynamicData = ["$name","$reference_no"];

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact,'payment_confirmation_hotel', $dynamicData);

                        }

                    }

                }
                
                $dynamicData = ["$payment_raised_name","$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date"];

                sendCheerioWhatsTXIVXIappMessage($payment_raised_contact,'payment_request_completed_rm', $dynamicData,$voucher,$reference_no);

            }

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');

            $success = array('success' => "1", "error" => '', "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function sharePaymentDetails()

    {

        $booking_id = $this->_request['booking_id'];

        $amount_paid = $this->_request['total_amount_paid'];

        $payment_date = $this->_request['last_payment_date'];

        try {

            $sql = mysqli_query($this->db, "SELECT b.*,hpr.voucher,ta.username,ta.contact_no,h.hotel_email,h.hotel_contact,a.sms_sender_id,hi.vendor_room_nights,hi.is_vendor_gst_applicable,hi.paid_by_taxivaxi 

            from hotel_payment_requests `hpr` 

            left join hotel_bookings `b` on hpr.booking_id = b.id 

            left join hotel_invoice `hi` on hi.booking_id = b.id 

            left join hotels `h` on hpr.hotel_id = h.id 

            left join taxivaxi_admins `ta` on ta.id = hpr.response_taxivaxi_user_id 

            left join admins `a` on a.id = b.admin_id  

            where b.id = '$booking_id' and hpr.payment_status = 5 group by b.id");

            if (mysqli_num_rows($sql) > 0) {

                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $booking_details['amount_paid'] = $amount_paid;

                $booking_details['payment_date'] = $payment_date;

                $reference_no = $booking_details['reference_no'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $hotel_email = $booking_details['hotel_email'];

                $hotel_contact = $booking_details['hotel_contact'];

                $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];

                $voucher = $booking_details['voucher'];

                $is_gst='';

                if($is_vendor_gst_applicable){

                    $is_gst = 'Yes';

                }else{

                    $is_gst = 'No';

                }

                if($sms_sender_id == '1'){

                    $mail_body = paymentConfirmation($booking_details);

                    // sendEmail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, 'TaxiVaxi Corporate<hotel@taxivaxi.com>','');

                    sendSwiftMail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '','',$voucher);

                }else if($sms_sender_id == '5'){

                    $mail_body = ctpaymentConfirmation($booking_details);

                    // sendCotravEmail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '', '');

                    sendCotravSwiftMail($hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body, '','',$voucher);

                }

                $vendor_room_nights =$booking_details['vendor_room_nights'];

                $paid_by_taxivaxi =$booking_details['paid_by_taxivaxi'];

                $amount_paid =$booking_details['amount_paid'];

                $payment_date =$booking_details['payment_date'];

                $payment_date = date("d F Y", strtotime($payment_date));

                $username =$booking_details['username'];

                $contact_no =$booking_details['contact_no'];

                if($sms_sender_id == '1'){

                    $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];

                    // sendWhatsappMessageTaxivaxi('payment_confirmation_hotel_vendors', $dynamicData, $hotel_contact);

                    sendWhatsappMessage('payment_confirmation_hotel_vendors', $dynamicData, $voucher, '91'.$hotel_contact,$reference_no);

                }else if($sms_sender_id == '5'){

                    $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];

                    // sendCheerioWhatsTXIVXIappMessageWithoutHeader($hotel_contact,'payment_confirmation_hotel_vendor', $dynamicData);

                    sendCheerioWhatsTXIVXIappMessage($hotel_contact,'payment_confirmation_hotel_vendor', $dynamicData,$voucher,$reference_no);

                }

            }else{

                $result = array('booking_id' => $booking_id, 'message' => 'Payment not done yet.');

                $success = array('success' => "0", "error" => '', "response" => $result);

                $this->response($this->json($success), 200);

            }

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');

            $success = array('success' => "1", "error" => '', "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function deletePaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_req_id = $this->_request['payment_req_id'];

        if (!$payment_req_id) {

            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            mysqli_query($this->db, "DELETE from hotel_payment_requests where id = '$payment_req_id' AND payment_status IN (1,2)");

            if (mysqli_affected_rows($this->db) == 0) 

            { 

                $response = array('success' => "0", 'error' => 'Payment Request Cannot be deleted');

                $this->response($this->json($response), 200);

            }

            else

            {

                $result = array('message' => 'Request Deleted Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addResponseCommentPaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_req_id = $this->_request['payment_req_id'];

        $response_comment = $this->_request['response_comment'];

        $comment_count = $this->_request['comment_count'];

        if (!$payment_req_id) {

            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            // Update

            if ($comment_count == '1') {

                $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment' where id = '$payment_req_id'";

            } else if ($comment_count == '2') {

                $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment' where id = '$payment_req_id'";

            } else if ($comment_count == '3') {

                $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment' where id = '$payment_req_id'";

            } else if ($comment_count == '4') {

                $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment' where id = '$payment_req_id'";

            } else if ($comment_count == '5') {

                $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment' where id = '$payment_req_id'";

            }

            mysqli_query($this->db, $query);

            $result = array('response_comment' => $response_comment, 'message' => 'Payment request updated Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function reminderPaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_req_id = $this->_request['payment_req_id'];

        $booking_id = $this->_request['booking_id'];

        if (!$payment_req_id) {

            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            $sql = mysqli_query($this->db, "SELECT b.*, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id='$booking_id' ");

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $reference_no = $booking_details['reference_no'];

            $sms_sender_id = $booking_details['sms_sender_id'];

            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

            $is_sms_sent = $booking_details['is_sms_sent'];

            $hotel_name = $booking_details['assigned_hotel'];

            $city = $booking_details['city'];

            $admin_id = $booking_details['admin_id'];

            $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");

            $payment_records = array();

            if (mysqli_num_rows($sql) > 0) {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $payment_records[] = $rlt;

                }

            }

            $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$payment_req_id' ");

            $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            if ($sms_sender_id == 'TXIVXI'){

                $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);

                sendEmail("vinod@taxivaxi.com", "Payment Request Reminder | $hotel_name | $city | $reference_no", $mail_body, 'TaxiVaxi Corporate<hotel@taxivaxi.com>', array('vinod@cotrav.co'));

            }

            else if ($sms_sender_id == 'COTRAV'){

                $email_content_details = $this->getEmailContentData($admin_id);

                $mail_body = ctpaymentRequest($booking_details, $payment_records, $current_payment_record,$email_content_details);

                sendCotravEmail("vinod@taxivaxi.com", "Payment Request Reminder | $hotel_name | $city | $reference_no", $mail_body,'', array('vinod@cotrav.co'));

            }

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function bookingPaymentRequests()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $query = "SELECT h.*, u.username, ht.hotel_name, hte.upi_qr_code `hotel_qr_code` 

            FROM hotel_payment_requests `h` 

            left join taxivaxi_admins `u` on h.request_taxivaxi_user_id=u.id LEFT JOIN 

            hotels `ht` on ht.id=h.hotel_id LEFT JOIN 

            hotel_billing_entities `hte` on ht.id=hte.hotel_id WHERE h.booking_id='$booking_id'";

            $sql = mysqli_query($this->db, $query);

            $result = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

            {

                if($rlt['upi_qr_code'] == '')

                    $rlt['upi_qr_code'] = $rlt['hotel_qr_code'];

                $result[] = $rlt;

            }

            $result = array('access_token' => $token_id, 'Payments' => $result);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function allPaymentBookings()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            if ($type == '0') { // Payments No Action

                $query = "SELECT hb.*, hi.paid_by_taxivaxi

          FROM hotel_bookings `hb`

          left join hotel_invoice `hi` on hb.id=hi.booking_id

          WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '0') OR

          (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and

           ( SELECT COUNT(*) FROM hotel_payment_requests where booking_id = hb.id ) = 0

          ))

          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";

            } else if ($type == '1') { // Payments Pending/Partial

                $query = "SELECT hb.*, hi.paid_by_taxivaxi

          FROM hotel_bookings `hb`

          left join hotel_invoice `hi` on hb.id=hi.booking_id

          WHERE

          (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and

           ( SELECT COUNT(*) FROM hotel_payment_requests where booking_id = hb.id ) != 0

          )

          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";

            } else { // Payments Done

                $query = "SELECT hb.*, hi.paid_by_taxivaxi

          FROM hotel_bookings `hb`

          left join hotel_invoice `hi` on hb.id=hi.booking_id

          WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '1') OR (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '1'))

          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    $booking_id = $rlt['id'];

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid` FROM hotel_payment_requests WHERE booking_id='$booking_id'");

                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        if ($payment_details['amount_paid']) {

                            $rlt['amount_paid'] = $payment_details['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, pr.requested_date_of_payment,pr.requested_account_no FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' order by pr.requested_date_of_payment desc LIMIT 1");

                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];

                        $rlt['requested_by'] = $payment_details['requested_by'];

                        $rlt['requested_account_no'] = $payment_details['requested_account_no'];

                    }

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function markHotelPrepaidPaymentComplete()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        if (!$booking_id) {

            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');

            $this->response($this->json($response), 200);

        }

        try {

            // Update

            $query = "UPDATE hotel_bookings set is_prepaid_payment_verified='1' where id = '$booking_id'";

            mysqli_query($this->db, $query);

            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    // ************* Payments End ************* //

    private function bookingsSellerInvoicePending()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            if ($type == '1') { // Invoices Pending

                $query = "SELECT hb.*, hi.paid_by_taxivaxi, hi.id `invoice_id`

          FROM hotel_bookings `hb`

          left join hotel_invoice `hi` on hb.id=hi.booking_id

          WHERE hi.seller_voucher='' and hb.status_auth_taxivaxi = 3 order by hb.id desc";

            } else { // Invoices Done

                $query = "SELECT hb.*, hi.paid_by_taxivaxi, hi.id `invoice_id`

          FROM hotel_bookings `hb`

          left join hotel_invoice `hi` on hb.id=hi.booking_id

          WHERE hi.seller_voucher IS NOT NULL and hb.status_auth_taxivaxi = 3 order by hb.id desc";

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function viewHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

          $sql = mysqli_query($this->db, "SELECT b.*,ta.username `created_by`, a.send_checkout_mail,a.corporate_name,a.is_self_payment,

                    rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, 

                    rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,

                    u.user_name, u.email `user_email`, u.user_contact, hbe.upi_qr_code,

                    i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,

                    i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,

                    i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, 

                    i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, 

                    i.is_vendor_registered, i.vendor_gst_id, i.voucher,i.hotel_voucher, i.vendor_bill_no, 

                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 

                    i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, 

                    i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,  

                    i.is_vendor_gst_applicable, i.cancellation_fee_igst,

                    i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.cancellation_paid_by_taxivaxi,

                    i.commission_earned, hbe.beneficiary_name, hbe.beneficiary_account_no, hbe.bank_name, hbe.ifsc_code,

                    h.hotel_name,h.hotel_email `assign_hotel_email`,h.hotel_google_address,h.hotel_address,h.hotel_contact `assign_hotel_contact`,h.reception_number `assign_reception_number`,

                    sga.contact_no `approver1_contact`,sga.name `approver1_name`,  

					sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`,s.name as state_name,c.tbo_city_code,c.name as city_name

                    from hotel_bookings `b`

                    left join hotels `h` on b.hotel_id = h.id

                    left join users `u` on b.user_id = u.id

                    left join hotel_invoice `i` on b.invoice_id = i.id

                    left join room_types `rt` on b.room_type = rt.id

                    left join room_types `rt2` on b.room_type_2 = rt2.id

                    left join room_types `rt3` on b.assigned_room_type = rt3.name

                    left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id

                    left join admins `a` on b.admin_id = a.id

                    left join bills on i.bill_id = bills.id

                    left join hotel_billing_entities `hbe` ON h.id=hbe.hotel_id

                    left join `groups` `g` on b.group_id = g.id

    				left join group_authenticater `ga` on ga.id = g.authenticater_id

    				left join subgroups `sg` on b.subgroup_id = sg.id

    				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

    				left join cities `c` ON c.id = b.city_id

                    left join states `s` ON s.id = c.state_id

    				where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result['invoice_status_str'] = '';

                $invoice_status = $result['invoice_status'];

                switch ($invoice_status) {

                    case '1':

                        $result['invoice_status_str'] = 'Pending SPOC Approval';

                        break;

                    case '2':

                        $result['invoice_status_str'] = 'Pending Admin Approval';

                        break;

                    case '3':

                        $result['invoice_status_str'] = 'Comment By Client';

                        break;

                    case '4':

                        $result['invoice_status_str'] = 'Billed';

                        break;

                    case '5':

                        $result['invoice_status_str'] = 'Paid';

                        break;

                    case '6':

                        $result['invoice_status_str'] = 'Cleared for Billing';

                        break;

                    case '7':

                        $result['invoice_status_str'] = 'Invoice Rejected By Client';

                        break;

                    case '8':

                        $result['invoice_status_str'] = 'Not to be Billed';

                        break;

                    case '9':

                        $result['invoice_status_str'] = 'Pending for Billing Approval';

                        break;

                    case '10':

                        $result['invoice_status_str'] = 'Proforma Invoice Generated';

                        break;

                }

                //Booking Category

                $status_auth_taxivaxi = $result['status_auth_taxivaxi'];

                $status_taxivaxi = $result['status_auth_taxivaxi'];

                $status_spoc = $result['status_spoc'];

                $status_employee = $result['status_employee'];

                $status_taxivaxi_color = 'blue';

                $booking_category = '';

                $status_auth1 = $result['status_auth1'];

                $status_auth2 = $result['status_auth2'];

                $status_company = '';

                $status_company_color = 'blue';

                $result['booking_type'] = '';

                $result['booking_category'] = $booking_category;

                if ($status_spoc == '2') {

                    $status_company = 'Cancelled | SPOC';

                    $status_company_color = 'red';

                    $booking_category = "Cancelled Booking";

                }elseif ($status_employee == '2') {

                    $status_company = 'Cancelled | Employee';

                    $status_company_color = 'red';

                    $booking_category = "Cancelled Booking";

                } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                    $status_company = 'Pending | Approver';

                    $status_company_color = 'orange';

                } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                    $status_company = 'Rejected | Approver';

                    $status_company_color = 'red';

                    $booking_category = "Cancelled Booking";

                } else {

                    $status_company = 'Approved';

                    $status_company_color = 'green';

                }

                switch ($status_taxivaxi) {

                    case '0':{

                            $status_taxivaxi = 'Pending';

                            $status_taxivaxi_color = 'orange';

                            break;

                        }

                    case '1':{

                            $status_taxivaxi = 'Accepted';

                            $status_taxivaxi_color = 'blue';

                            break;

                        }

                    case '2':{

                            $status_taxivaxi = 'Rejected';

                            $status_taxivaxi_color = 'red';

                            break;

                        }

                    case '3':{

                            $status_taxivaxi = 'Assigned';

                            $status_taxivaxi_color = 'green';

                            break;

                        }

                    case '4':{

                        $status_taxivaxi = 'Higher Bucket Requested';

                        $status_taxivaxi_color = 'red';

                        break;

                    }

                }

                $checkin_datetime = $result['arrival_datetime'];

                if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                    $result['booking_type'] = 'rejected';

                    $booking_category = "Cancelled Booking";

                } elseif ($result['is_invoice'] == '1') {

                    switch ($result['invoice_status']) {

                        case '1':

                            $booking_category = "Unbilled Invoices";

                            break;

                        case '2':

                            $booking_category = "Cleared By SPOC";

                            break;

                        case '3':

                            $booking_category = "Correction Needed";

                            break;

                        case '4':

                            $booking_category = "Billed Invoices";

                            break;

                        case '5':

                            $booking_category = "Paid Invoices";

                            break;

                        case '6':

                            $booking_category = "Cleared for Billing";

                            break;

                        case '7':

                            $booking_category = "Correction Needed";

                            break;

                    }

                } elseif (time() < (strtotime($checkin_datetime) + 86400)) {

                    if ($status_taxivaxi == 'Assigned') {

                        $booking_category = "Active Assigned";

                    } else {

                        $booking_category = "Active Unassigned";

                    }

                } else {

                    $booking_category = "Archived Unassigned";

                    if ($status_auth_taxivaxi == '4') {

                        $booking_category = "Active Unassigned";

                    }

                }

                $result['status_company'] = $status_company;

                $result['status_company_color'] = $status_company_color;

                $result['status_taxivaxi'] = $status_taxivaxi;

                $result['status_taxivaxi_color'] = $status_taxivaxi_color;

                $result['booking_category'] = $booking_category;

                $no_of_seats = $result['no_of_seats'];

                if ($result['is_invoice'] == '1') {

                    $days = $result['days'];

                    $total_ex_tax = $result['total_ex_tax'];

                    $result['bucket_price'] = number_format(round($total_ex_tax / $days, 2), 2, '.', '');

                } else {

                    if ($no_of_seats == '1') {

                        $result['bucket_price'] = $result['price_1'];

                    }

                    if ($no_of_seats == '2') {

                        $result['bucket_price'] = $result['price_2'];

                    }

                }

                $sqlfeedback = mysqli_query($this->db, "SELECT *

					from feedback_types

					where  service_id = 0 OR service_id = 18");

				$resultfeedback = array();

				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {

                    array_push($resultfeedback, $rltfeedabck);

                }

				$result['Feedback_type'] = $resultfeedback;

                $sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,

            		CASE

                        WHEN tsf.user_type = 'employee' THEN p.people_name

                            ELSE u.user_name

                        END AS user_name,

                        (SELECT AVG(rating) FROM hotel_services_feedback WHERE booking_id = '$booking_id') AS average_rating

                    from hotel_services_feedback `tsf`

					left join feedback_types `ft` on ft.id = tsf.issue_type

                    left join feedback_details `fd` on fd.id = tsf.issue_detail

                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'

                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'

                    where booking_id = '$booking_id'");

				$resultfeedbackd = array();

				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {

                    array_push($resultfeedbackd, $rltfeedabckd);

                }

				$result['Feedback_details'] = $resultfeedbackd;

                $result2 = array();

                $sql2 = mysqli_query($this->db, "SELECT p.id,

							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email,

							d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`

							from people `p`

							left join people_hotel_bookings `pb` on pb.people_id = p.id

							LEFT JOIN designations d ON d.id = p.designation

							LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id

							where pb.booking_id = '$booking_id'

							group by p.id");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    $meal = $rlt2['hotel_meal_plan'];

                        $meal_values = explode(',', $meal);

                        $meal_names = array();

                        foreach ($meal_values as $meal_value) {

                            switch (trim($meal_value)) {

                                case '1':

                                    $meal_names[] = "Breakfast";

                                    break;

                                case '2':

                                    $meal_names[] = "Lunch";

                                    break;

                                case '3':

                                    $meal_names[] = "Dinner";

                                    break;

                                case '4':

                                    $meal_names[] = "Snacks";

                                    break;

                                default:

                                    $meal_names[] = "No Limit"; 

                                    break;

                            }

                        }

                        $rlt2['hotel_eligibility_meal'] = implode(', ', $meal_names);

                        $tier = $rlt2['hotel_tier'];

                            switch ($tier) {

                                case '1':

                                    $tier_name = "Tier 1";

                                    break;

                                case '2':

                                    $tier_name = "Tier 2";

                                    break;

                                case '3':

                                    $tier_name = "Tier 3";

                                    break;

                            }

                        $rlt2['hotel_eligibility_tier'] = $tier_name;

                    array_push($result2, $rlt2);

                }

                $result['People'] = $result2;

                $taxivaxi_comment = '';

                $result['assigned_by'] = 'NA';

                $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by`, hal.assign_date from

							hotel_assign_log `hal`

							left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id

							where hal.booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    if ($rlt2['comment'] == '') {

                        $rlt2['comment'] = 'NA';

                    }

                    $taxivaxi_comment .= $rlt2['comment_by'] . ": " . $rlt2['comment'] . "<br>";

                    $result['assigned_by'] = $rlt2['comment_by'];

                    $result['assign_date'] = $rlt2['assign_date'];

                }

                $result['taxivaxi_comment'] = $taxivaxi_comment;

                $taxivaxi_external_comment = '';

                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from

							hotel_comments_for_admin `hc`

							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id

							where hc.booking_id = '$booking_id' and hc.comment != ''");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    $taxivaxi_external_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";

                }

                $result['taxivaxi_external_comments'] = $taxivaxi_external_comment;

                $taxivaxi_internal_comment = '';

                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from

							taxivaxi_hotel_booking_comments `hc`

							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id

							where hc.booking_id = '$booking_id' and hc.comment != ''");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    $taxivaxi_internal_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";

                }

                $result['taxivaxi_internal_comments'] = $taxivaxi_internal_comment;

                $checkout_mail_log = array();

                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from

							hotel_checkout_mail_logs `hcl`

							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id

							where hcl.booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    $checkout_mail_log[] = $rlt2;

                }

                $result['checkout_mail_log'] = $checkout_mail_log;

                $payment_confirmation_log = array();

                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from

							hotel_payment_confirmation_logs `hcl`

							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id

							where hcl.booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    $payment_confirmation_log[] = $rlt2;

                }

                $result['payment_confirmation_log'] = $payment_confirmation_log;

                $result = array('access_token' => $token_id, 'BookingDetail' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function sendHotelCheckoutMail()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT b.*, ta.username `created_by`,

					rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,

					u.user_name, u.email `user_email`, u.user_contact,

					i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,

					i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.commission_earned, h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					left join hotels `h` on b.hotel_id = h.id

					left join users `u` on b.user_id = u.id

					left join hotel_invoice `i` on b.invoice_id = i.id

					left join room_types `rt` on b.room_type = rt.id

					left join room_types `rt2` on b.room_type_2 = rt2.id

					left join room_types `rt3` on b.assigned_room_type = rt3.name

					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id

					left join bills on i.bill_id = bills.id

                    left join admins `a` on b.admin_id = a.id

			        left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where  b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $checkin_datetime = $result['arrival_datetime'];

                $sms_sender_id = $result['sms_sender_id'];

                $is_whatsapp_sent = $result['is_whatsapp_sent'];

                $is_sms_sent = $result['is_sms_sent'];

                $admin_id = $result['admin_id'];

                $result2 = array();

                $sql2 = mysqli_query($this->db, "SELECT

							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email

							from people `p`

							left join people_hotel_bookings `pb` on pb.people_id = p.id

							where pb.booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2)) {

                    array_push($result2, $rlt2);

                }

                $result['People'] = $result2;

                //sendEmail($result['People'][0]['people_email'],"Hotel Check-out | ".$result['tr_no']." | ".$result['city']." | ".$result['reference_no'],$mail_body,"TaxiVaxi Corporate<corporate@taxivaxi.com>",array('vinod@taxivaxi.com','huawei@taxivaxi.in','travelhelpdesk.huawei@manpoweronline.in','sahil.bhasin@oyorooms.com','seema.singh@oyorooms.com'));

                 if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = hotelCheckoutMail($result);

                    sendEmail($result['People'][0]['people_email'], "Hotel Check-out | " . $result['tr_no'] . " | " . $result['city'] . " | " . $result['reference_no'], $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>", array('vinod@taxivaxi.com', 'huawei@taxivaxi.in'));

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = cthotelCheckoutMail($result,$email_content_details);

                    $cc = 'vinod@taxivaxi.com';

                    $cc .= ' huawei@taxivaxi.in';

                    $cc .= $email_content_details['cc_emails'];

                    sendCotravCustomizeEmail($result['People'][0]['people_email'], "Hotel Check-out | " . $result['tr_no'] . " | " . $result['city'] . " | " . $result['reference_no'], $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc);

                }

                $email_sent_to = $result['People'][0]['people_email'] . ", vinod@taxivaxi.com, huawei@taxivaxi.in";

                mysqli_query($this->db, "INSERT INTO hotel_checkout_mail_logs (booking_id, taxivaxi_user_id, email_sent_to) VALUES ('$booking_id', '$auth_id','$email_sent_to')");

                $result = array('access_token' => $token_id, 'BookingDetail' => $result, 'message' => 'Checkout Mail Sent Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function sendHotelPaymentConfirmationMail()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.city, b.arrival_datetime, b.dep_datetime, b.assigned_hotel `hotel_name`, p.people_name, p.people_contact, p.people_email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON pb.booking_id = b.id INNER JOIN people `p` ON pb.people_id = p.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $reference_no = $result['reference_no'];

                $city = $result['city'];

                $sms_sender_id = $result['sms_sender_id'];

                $sqlpeople = mysqli_query($this->db, "SELECT p.* from people p 

                left join people_hotel_bookings phb on phb.people_id = p.id

                where phb.booking_id = '$booking_id'");

                $oes = [];

                if (mysqli_num_rows($sqlpeople) > 0) {

                    while($rltpeople = mysqli_fetch_array($sqlpeople, MYSQLI_ASSOC)){

                        array_push($oes,$rltpeople);

                    }

                }

                $booking_details['reference_no'] = $result['reference_no'];

                foreach($oes as $oe){

                    if($sms_sender_id == 'TXIVXI'){

                        $mail_body = paymentConfirmationEmployee($booking_details,$oe['people_name']);

                        sendEmail($oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body, 'TaxiVaxi Corporate<hotel@taxivaxi.com>', '');

                    }else if($sms_sender_id == 'COTRAV'){

                        $mail_body = ctpaymentConfirmationEmployee($booking_details,$oe['people_name']);

                        sendCotravEmail($oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body, '', '');

                    }

                }

                $is_whatsapp_sent = $result['is_whatsapp_sent'];

                $is_sms_sent = $result['is_sms_sent'];

                if($is_whatsapp_sent){

                    foreach($oes as $oe){

                        $contact = $oe['people_contact'];

                        $name = $oe['people_name'];

                        if($sms_sender_id == 'TXIVXI'){

                            $dynamicData = ["$name","$reference_no"];

                            sendWhatsappMessageTaxivaxi('hotel_payment_confirmation', $dynamicData, '91'.$contact);

                        }else if($sms_sender_id == 'COTRAV'){

                            $dynamicData = ["$name","$reference_no"];

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact,'payment_confirmation_hotel', $dynamicData);

                        }

                    }

                }

                mysqli_query($this->db, "INSERT INTO hotel_payment_confirmation_logs (booking_id, taxivaxi_user_id, sms_sent_to) VALUES ('$booking_id', '$auth_id','$people_contact')");

                $result = array('access_token' => $token_id, 'BookingDetail' => $result, 'message' => 'Payment Confirmation Sent Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    /* Add Hotel Voucher */

    private function addHotelVoucher()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $invoice_id = $this->_request['invoice_id'];

        $seller_voucher = $this->_request['hotel_voucher'];

        try {

            $query = "update hotel_invoice set hotel_voucher = '$seller_voucher' where id = '$invoice_id'";

            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $seller_voucher);

            $result = array('access_token' => $token_id, 'invoice' => $result);

            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addOTAVoucher()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $invoice_id = $this->_request['invoice_id'];

        $seller_voucher = $this->_request['seller_voucher'];

        try {

            $query = "update hotel_invoice set seller_voucher = '$seller_voucher' where id = '$invoice_id'";

            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $seller_voucher);

            $result = array('access_token' => $token_id, 'invoice' => $result);

            $success = array('success' => "1", 'message' => "OTA Voucher Added Successfully!!!", 'error' => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addHotelPaymentVoucher()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $payment_req_id = $this->_request['payment_req_id'];

        $voucher = $this->_request['voucher'];

        try {

            $query = "update hotel_payment_requests set voucher = '$voucher' where id = '$payment_req_id'";

            mysqli_query($this->db, $query);

            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "");

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function spocCommentHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $admin_id = $this->checkEmployee($token_id);

        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=3,

				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    private function spocClearHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $admin_id = $this->checkEmployee($token_id);

        $accepted_by = $this->_request['accepted_by'];

        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from hotel_invoice `i` left join hotel_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");

        $has_billing_spoc_auth_level = 0;

        $has_billing_admin_auth_level = 0;

        if (mysqli_num_rows($sql) > 0) {

            $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];

            $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];

        }

        if ($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {

            $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=2,

				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");

        } else {

            $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status,

				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");

        }

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    //-----------------------------------------Utility-----------------------------------//

    private function getAllCities()

    {

        $token_id = $this->_request['access_token'];

        // $employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        try {

            $sql = mysqli_query($this->db, "select * from cities");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Cities' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllHotels()

    {

        $token_id = $this->_request['access_token'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $query = "SELECT h.*,hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name, hbe.ifsc_code,hbe.pan_no,hbe.upi_qr_code,hbe.upi_id,hbe.is_service_tax_applicable,hbe.service_tax_number,hbe.gst_id,hbe.gst_billing_address,hbe.gst_entity_name, c.name `city_name` from hotels `h` INNER JOIN cities `c` on h.city_id = c.id LEFT JOIN hotel_billing_entities `hbe` ON h.id=hbe.hotel_id WHERE h.is_deleted = 0";

            if ($booking_id) {

                $query = "SELECT h.*,hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name, hbe.ifsc_code,hbe.pan_no,hbe.upi_qr_code,hbe.upi_id,hbe.is_service_tax_applicable,hbe.service_tax_number,hbe.gst_id,hbe.gst_billing_address,hbe.gst_entity_name, c.name `city_name` from hotels `h` INNER JOIN cities `c` on h.city_id = c.id INNER JOIN hotel_bookings `b` on b.city_id = c.id LEFT JOIN hotel_billing_entities `hbe` ON h.id=hbe.hotel_id WHERE b.id = '$booking_id' AND h.is_deleted = 0";

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $hotel_id = $rlt['id'];

                    /*$sql_r = mysqli_query($this->db, "SELECT * from hotel_rates WHERE hotel_id = '$hotel_id'");

                    $room_price = array();

                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {

                        $room_price[] = $rlt_r;

                    }

                    $rlt['RoomPrice'] = $room_price;*/

                    $sql_r = mysqli_query($this->db, "SELECT hrd.*,hrc.category from hotel_room_pricing_details `hrd` left JOIN hotel_room_category `hrc` ON hrc.id=hrd.category_id WHERE hrd.hotel_id = '$hotel_id'");

                    $room_details = array();

                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {

                        $room_details[] = $rlt_r;

                    }

                    $rlt['roomDetails'] = $room_details;

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Hotels' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllHotelsWithCity()

    {

        $token_id = $this->_request['access_token'];

        try {

            $query = "SELECT h.id,h.hotel_name ,c.name `city_name` from hotels `h` left JOIN cities `c` on h.city_id = c.id WHERE h.is_deleted = 0";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Hotels' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addHotel()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_details = $this->_request['hotel_details'];

        $contacts = $hotel_details['contacts'];

        $room_pricings = $hotel_details['room_pricings'];

        $single_room_price = $hotel_details['single_room_price'];

        $double_room_price = $hotel_details['double_room_price'];

        $hotel_details['hotel_name'] = mysqli_escape_string($this->db, $hotel_details['hotel_name']);

        $hotel_details['hotel_contact'] = mysqli_escape_string($this->db, $hotel_details['hotel_contact']);

        $hotel_details['hotel_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_address']);

        $hotel_details['hotel_google_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_google_address']);

        $hotel_details['contact_name'] = mysqli_escape_string($this->db, $hotel_details['contact_name']);

        $hotel_details['contact_no'] = mysqli_escape_string($this->db, $hotel_details['contact_no']);

        $hotel_details['upi_qr_code'] = $hotel_details['upi_qr_code'];

        try {

            $query = "INSERT INTO hotels (taxivaxi_user_id, hotel_name, hotel_email, hotel_contact, hotel_address,website,contact_name,contact_email,contact_no,city_id,reception_number,hotel_google_address,no_of_rooms,is_conference_room,seating_capacity) VALUES ($auth_id, '" . $hotel_details['hotel_name'] . "','" . $hotel_details['hotel_email'] . "','" . $hotel_details['hotel_contact'] . "','" . $hotel_details['hotel_address'] . "','" . $hotel_details['website'] . "','" . $hotel_details['contact_name'] . "','" . $hotel_details['contact_email'] . "','" . $hotel_details['contact_no'] . "','" . $hotel_details['city_id'] . "','" . $hotel_details['reception_number'] . "','" . $hotel_details['hotel_google_address'] . "','" . $hotel_details['no_of_rooms'] . "','" . $hotel_details['is_conference_room'] . "','" . $hotel_details['seating_capacity'] . "')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $hotel_id = mysqli_insert_id($this->db);

                $query = "INSERT INTO hotel_billing_entities (hotel_id, beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,pan_no,pan_copy,upi_qr_code,upi_id,cancelled_cheque,is_service_tax_applicable,service_tax_number,gst_id, gst_billing_address,gst_entity_name,gst_certificate_copy,is_gst_tds,taxivaxi_user_id,is_default,bank_email) VALUES ($hotel_id, '" . $hotel_details['beneficiary_name'] . "','" . $hotel_details['beneficiary_account_no'] . "','" . $hotel_details['bank_name'] . "','" . $hotel_details['ifsc_code'] . "','" . $hotel_details['pan_no'] . "','" . $hotel_details['pan_copy'] . "','" . $hotel_details['upi_qr_code'] . "','" . $hotel_details['upi_id'] . "','" . $hotel_details['cancelled_cheque'] . "','" . $hotel_details['is_service_tax_applicable'] . "','" . $hotel_details['service_tax_number'] . "','" . $hotel_details['gst_id'] . "','" . $hotel_details['gst_billing_address'] . "','" . $hotel_details['gst_entity_name'] . "','" . $hotel_details['gst_certificate_copy'] . "','" . $hotel_details['is_gst_tds'] . "',$auth_id,1,'" . $hotel_details['bank_email'] . "')";

                mysqli_query($this->db, $query);

                if (mysqli_error($this->db)){

                    $response = array('success' => "0", 'error' => mysqli_error($this->db));

                    $this->response($this->json($response), 200);

                }

                for ($i = 0; $i < count($contacts); $i++) {

                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {

                        $contacts[$i]['name'] = mysqli_escape_string($this->db, $contacts[$i]['name']);

                        $query = "INSERT INTO hotel_contacts (hotel_id, name, email, phone) VALUES ('$hotel_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";

                        mysqli_query($this->db, $query);

                    }

                }

                for ($i = 0; $i < count($room_pricings); $i++) {

                    if ($room_pricings[$i]['pricing_type']) {

                        $categoryId=$this->getRoomCategoryId($room_pricings[$i]['room_type']);

                        $query = "INSERT INTO hotel_room_pricing_details (hotel_id, pricing_type, category_id, capacity,no_of_rooms,price,effective_from,effective_till,added_by) VALUES 

                        ('$hotel_id','" . $room_pricings[$i]['pricing_type'] . "','$categoryId','" . $room_pricings[$i]['capacity'] . "',

                        '" . $room_pricings[$i]['no_of_rooms'] . "','" . $room_pricings[$i]['price'] . "','" . $room_pricings[$i]['effective_from'] . "'

                        ,'" . $room_pricings[$i]['effective_till'] . "','" . $room_pricings[$i]['auth_id'] . "')";

                        mysqli_query($this->db, $query);

                    }

                }

                $result = array('access_token' => $token_id, 'message' => 'Hotel Added Successfully!', 'Hotel' => $hotel_details);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function editHotel()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_id = $this->_request['hotel_id'];

        $hotel_details = $this->_request['hotel_details'];

        $contacts = $hotel_details['contacts'];

        $single_room_price = $hotel_details['single_room_price'];

        $double_room_price = $hotel_details['double_room_price'];

        $hotel_details['hotel_name'] = mysqli_escape_string($this->db, $hotel_details['hotel_name']);

        $hotel_details['hotel_contact'] = mysqli_escape_string($this->db, $hotel_details['hotel_contact']);

        $hotel_details['hotel_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_address']);

        try {

            $query = "UPDATE hotels set hotel_name = '" . $hotel_details['hotel_name'] . "', hotel_email = '" . $hotel_details['hotel_email'] . "', hotel_contact = '" . $hotel_details['hotel_contact'] . "',hotel_address = '" . $hotel_details['hotel_address'] . "',website = '" . $hotel_details['website'] . "',city_id = '" . $hotel_details['city_id'] . "',contact_name = '" . $hotel_details['contact_name'] . "',contact_email = '" . $hotel_details['contact_email'] . "',contact_no = '" . $hotel_details['contact_no'] . "',reception_number = '" . $hotel_details['reception_number'] . "',hotel_google_address = '" . $hotel_details['hotel_google_address'] . "',no_of_rooms = '" . $hotel_details['no_of_rooms'] . "',is_conference_room = '" . $hotel_details['is_conference_room'] . "'

            ,seating_capacity = '" . $hotel_details['seating_capacity'] . "',pricing_type = '" . $hotel_details['pricing_type'] . "' where id = '$hotel_id'";

            mysqli_query($this->db, $query);

            $query = "UPDATE hotel_billing_entities set beneficiary_name = '" . $hotel_details['beneficiary_name'] . "',

            beneficiary_account_no = '" . $hotel_details['beneficiary_account_no'] . "',bank_name = '" . $hotel_details['bank_name'] . "',

            ifsc_code = '" . $hotel_details['ifsc_code'] . "',

            gst_id = '" . $hotel_details['gst_id'] . "',upi_qr_code = '" . $hotel_details['upi_qr_code'] . "',

            pan_no='" . $hotel_details['pan_no'] . "',pan_copy='" . $hotel_details['pan_copy'] . "', upi_id='" . $hotel_details['upi_id'] . "', 

            cancelled_cheque='" . $hotel_details['cancelled_cheque'] . "', gst_id='" . $hotel_details['gst_id'] . "', gst_billing_address='" . $hotel_details['gst_billing_address'] . "',

            gst_entity_name='" . $hotel_details['gst_entity_name'] . "', gst_certificate_copy='" . $hotel_details['gst_certificate_copy'] . "', is_gst_tds='" . $hotel_details['is_gst_tds'] . "',

            bank_email='" . $hotel_details['bank_email'] . "' where hotel_id = '$hotel_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                for ($i = 0; $i < count($contacts); $i++) {

                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {

                        $name = $contacts[$i]['name'];

                        $email = $contacts[$i]['email'];

                        $phone = $contacts[$i]['phone'];

                        $query = "INSERT INTO hotel_contacts (hotel_id, name, email, phone) VALUES ('$hotel_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";

                        mysqli_query($this->db, $query);

                    }

                }

                mysqli_query($this->db, "UPDATE hotel_rates set per_night_price = '$single_room_price' where hotel_id = '$hotel_id' and room_occupancy = 'Single'");

                mysqli_query($this->db, "UPDATE hotel_rates set per_night_price = '$double_room_price' where hotel_id = '$hotel_id' and room_occupancy = 'Double'");

                $result = array('access_token' => $token_id, 'message' => 'Hotel Edited Successfully!!!', 'Hotel' => $hotel_details);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function deleteHotel()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_id = $this->_request['hotel_id'];

        try {

            $query = "UPDATE hotels set is_deleted = 1 where id = '$hotel_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $result = array('access_token' => $token_id, 'message' => 'Hotel Deleted Successfully!!!');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllRoomTypes()

    {

        $token_id = $this->_request['access_token'];

        //$employee_id = $this->checkEmployee($token_id);

        try {

            $sql = mysqli_query($this->db, "select * from room_types");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'RoomTypes' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function viewHotel()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_id = $this->_request['hotel_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT h.*,hbe.gst_id,hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.pan_no,hbe.pan_copy,hbe.upi_qr_code,hbe.upi_id,hbe.cancelled_cheque,hbe.is_service_tax_applicable,hbe.service_tax_number,hbe.gst_billing_address,hbe.gst_entity_name,hbe.gst_certificate_copy,hbe.is_gst_tds,hbe.bank_email from hotels `h` LEFT JOIN hotel_billing_entities `hbe` ON h.id=hbe.hotel_id where h.id = '$hotel_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result2 = array();

                $sql2 = mysqli_query($this->db, "SELECT name,email,phone from hotel_contacts where hotel_id = '$hotel_id'");

                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                    array_push($result2, $rlt2);

                }

                $result['Contacts'] = $result2;

                // need to comment

                $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price from hotel_rates where hotel_id = '$hotel_id'");

                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                    $room_occupancy = $rlt2['room_occupancy'];

                    if ($room_occupancy == 'Single') {

                        $result['single_room_price'] = $rlt2['per_night_price'];

                    } else {

                        $result['double_room_price'] = $rlt2['per_night_price'];

                    }

                }

                $result3 = array();

                $sql3 = mysqli_query($this->db, "SELECT h.*,hc.category `category_name` from hotel_room_pricing_details `h` INNER JOIN hotel_room_category `hc` ON hc.id=h.category_id where h.hotel_id = '$hotel_id'");

                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                    array_push($result3, $rlt3);

                }

                $result['hotel_room_pricing_details'] = $result3;

                $result = array('access_token' => $token_id, 'Hotel' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAllPortals()

    {

        $token_id = $this->_request['access_token'];

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            $sql = mysqli_query($this->db, "SELECT * from hotel_booking_portals");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Portals' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getAdminHotelBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $is_invoice = $this->_request['is_invoice'];

        $invoice_status = $this->_request['invoice_status'];

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $spoc_id = $this->_request['spoc_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        if ($to_date) {

            $to_date = $to_date . " 23:59:59";

        }

        $date_type = $this->_request['date_type'];

        $ass_code = $this->_request['ass_code'];

        try {

            $query = "SELECT b.id, b.billing_entity, b.tr_no, b.zone_name,

					b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city, b.tba_update_date,

					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time, b.auth_reject_reason, b.taxivaxi_reject_reason, b.is_tba_booking, b.is_offline, b.daily_breakfast, b.is_ac_room,

					rt.name `room_type_name`, rt2.name `room_type_name2`,

					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.hotel_contact, b.room_occupancy,g.group_name,ga.name `approver2_name`,

					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, i.taxivaxi_tax_rate, i.created `invoice_created`, i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst,i.is_cancelled, i.cancellation_charge,

					bill.bill_reference_no

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join room_types `rt2` on b.room_type_2 = rt2.id

					left join users `u` on u.id = b.user_id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

					left join hotel_invoice i on i.booking_id = b.id

					left join bills `bill` on i.bill_id = bill.id

					where b.admin_id = '$admin_id'";

            if ($from_date && $to_date) {

                if ($date_type == "booking_date") {

                    $query .= " and b.booking_date between '$from_date' and '$to_date'";

                } else {

                    $query .= " and b.arrival_datetime between '$from_date' and '$to_date'";

                }

            } elseif ($from_date) {

                if ($date_type == "booking_date") {

                    $query .= " and b.booking_date between '$from_date' and now()";

                } else {

                    $query .= " and b.arrival_datetime between '$from_date' and now()";

                }

            }

            if ($ass_code) {

                $query .= " and b.ass_code = '$ass_code'";

            }

            if ($is_invoice == '1') {

                if ($invoice_status == '3' || $invoice_status == '7') {

                    $query .= " and b.is_invoice = 1 and i.status IN (3,7)";

                } else {

                    $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";

                }

            }

            $query .= " order by b.id asc";

            //echo $query; die;

            //$response = array('success' => "0", 'error' => $query);

            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    /* if($rlt['taxivaxi_tax_rate'] == '15' || (strtotime($rlt['invoice_created']) < strtotime('2017-07-01')))

                    $room_tax_rate =  $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];

                    else

                    $room_tax_rate =  $rlt['room_igst_rate'] + $rlt['room_cgst_rate'] + $rlt['room_sgst_rate'];

                    $str_room_tax = "Service Tax (@".$room_tax_rate."%)"; */

                    $rlt2 = array();

                    $rlt2['Booking ID'] = '';

                    $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);

                    $rlt2['Travel request Code'] = mysqli_escape_string($rlt['tr_no']);

                    $rlt2['Assessment Code'] = '';

                    $rlt2['Assessment City'] = '';

                    $rlt2['Zone'] = '';

                    $rlt2['Group Name'] = '';

                    $rlt2['Subgroup Name'] = '';

                    $rlt2['From City'] = '';

                    $rlt2['To City'] = '';

                    $rlt2['SPOC Name'] = '';

                    $rlt2['Booking Date'] = '';

                    $rlt2['Booking Time'] = '';

                    //$rlt2['SPOC Status'] = '';

                    $rlt2['Approver Name'] = '';

                    $rlt2['Approved Date'] = '';

                    $rlt2['Approved Time'] = '';

                    //$rlt2['Approver Status'] = '';

                    $rlt2['TBA Update Date'] = '';

                    $rlt2['TBA Update Time'] = '';

                    /* $rlt2['Higher Bucket Requested'] = '';

                    $rlt2['Reason for Higher Bucket'] = '';

                    $rlt2['Bucket Request Date'] = '';

                    $rlt2['Bucket Request Time'] = '';

                    $rlt2['Bucket Approved Date'] = '';

                    $rlt2['Bucket Approved Time'] = ''; */

                    $rlt2['Preferred Hotel'] = '';

                    $rlt2['Assigned Hotel'] = '';

                    $rlt2['Assigned Hotel Address'] = '';

                    $rlt2['Hotel Contact'] = '';

                    $rlt2['Assign Date'] = '';

                    $rlt2['Assign Time'] = '';

                    //$rlt2['TaxiVaxi Status'] = '';

                    $rlt2['Employees Name'] = '';

                    $rlt2['No. of Persons'] = '';

                    $rlt2['Check IN Date'] = '';

                    $rlt2['Check IN Time'] = '';

                    $rlt2['Check OUT Date'] = '';

                    $rlt2['Check OUT Time'] = '';

                    $rlt2['Booking Reason'] = '';

                    $rlt2['Rejected By'] = '';

                    $rlt2['Reject Reason'] = '';

                    $rlt2['Reject Date'] = '';

                    $rlt2['Reject Time'] = '';

                    $rlt2['Current Booking Status'] = '';

                    $rlt2['No. of Nights'] = '';

                    $rlt2['Room Type'] = '';

                    $rlt2['Room Occupancy'] = '';

                    $rlt2['Per Night Price'] = '';

                    $rlt2['Total Room Price'] = '';

                    //$rlt2['Tax % On Room'] = '';

                    $rlt2['Tax On Room'] = '';

                    $rlt2['Cancellation Charge'] = '';

                    $rlt2['Management Fee'] = '';

                    $rlt2['Service Tax (On Mgmt. Fee)'] = '';

                    $rlt2['Sub Total'] = '';

                    $rlt2['Is Auto Approved'] = '';

                    $rlt2['Bill ID'] = '';

                    $rlt2['Is TBA Booking'] = '';

                    $rlt2['Is Offline Booking'] = '';

                    $rlt2['Daily Breakfast'] = mysqli_escape_string($this->db, $rlt['daily_breakfast']);

                    $rlt2['Is Room AC'] = 'No';

                    if ($rlt['is_ac_room'] == '1') {

                        $rlt2['Is Room AC'] = 'Yes';

                    }

                    $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['booking_id']);

                    $rlt2['Assessment Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);

                    $rlt2['From City'] = mysqli_escape_string($this->db, $rlt['from_city']);

                    $rlt2['Assessment City'] = mysqli_escape_string($this->db, $rlt['assessment_city']);

                    $rlt2['To City'] = mysqli_escape_string($this->db, $rlt['city']);

                    $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);

                    $rlt2['Booking Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[1]);

                    $rlt2['Check IN Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[0]);

                    $rlt2['Check IN Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[1]);

                    $rlt2['Check OUT Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[0]);

                    $rlt2['Check OUT Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[1]);

                    $rlt2['TBA Update Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[0]);

                    $rlt2['TBA Update Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[1]);

                    $rlt2['No. of Nights'] = mysqli_escape_string($this->db, $rlt['days']);

                    $rlt2['Current Booking Status'] = mysqli_escape_string($this->db, $rlt['booking_status']);

                    /* switch ($rlt['status_spoc']) {

                    case '1': {

                    $rlt2['SPOC Status'] = 'Active';

                    break;

                    }

                    case '2': {

                    $rlt2['SPOC Status'] = 'Cancelled';

                    break;

                    }

                    } */

                    /* switch ($rlt['status_auth_taxivaxi']) {

                    case '0': {

                    $rlt2['TaxiVaxi Status'] = 'No Action';

                    break;

                    }

                    case '1': {

                    $rlt2['TaxiVaxi Status'] = 'Accepted';

                    break;

                    }

                    case '2': {

                    $rlt2['TaxiVaxi Status'] = 'Cancelled';

                    break;

                    }

                    case '3': {

                    $rlt2['TaxiVaxi Status'] = 'Assigned';

                    break;

                    }

                    case '4': {

                    $rlt2['TaxiVaxi Status'] = 'Higher Bucket Requested';

                    break;

                    }

                    } */

                    /* if(strtotime($rlt['invoice_created']) < strtotime('2017-07-01'))

                    {

                    $rlt2['Tax % On Room'] = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];

                    }

                    else

                    {

                    $rlt2['Tax % On Room'] = $rlt['room_igst_rate'] + $rlt['room_sgst_rate'] + $rlt['room_cgst_rate'];

                    } */

                    if ($rlt['is_tba_booking'] == '1') {

                        $rlt2['Is TBA Booking'] = 'Yes';

                    } else {

                        $rlt2['Is TBA Booking'] = 'No';

                    }

                    if ($rlt['is_offline'] == '1') {

                        $rlt2['Is Offline Booking'] = 'Yes';

                    } else {

                        $rlt2['Is Offline Booking'] = 'No';

                    }

                    if ($rlt['room_occupancy'] == 'Single') {

                        $rlt2['No. of Persons'] = '1';

                    } else {

                        $rlt2['No. of Persons'] = '2';

                    }

                    $booking_id = $rlt['id'];

                    $passenger_names = '';

                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";

                    }

                    $passenger_names = rtrim($passenger_names, ", ");

                    $rlt2['Employees Name'] = mysqli_escape_string($this->db, $passenger_names);

                    $rlt2['Approved Date'] = "";

                    $rlt2['Approved Time'] = "";

                    $rlt2['Reject Date'] = "";

                    $rlt2['Reject Time'] = "";

                    if ($rlt['auth_accept_time']) {

                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];

                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];

                    }

                    if ($rlt['auth_reject_time']) {

                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];

                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];

                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {

                        if ($rlt['status_auth1'] == '2') {

                            $rlt2['Rejected By'] = $rlt['approver1_name'];

                        } else {

                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        }

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];

                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {

                        $rlt2['Rejected By'] = "TaxiVaxi";

                        $rlt2['Reject Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[0]);

                        $rlt2['Reject Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[1]);

                        $rlt2['Reject Reason'] = mysqli_escape_string($this->db, $rlt['taxivaxi_reject_reason']);

                    }

                    /* if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {

                    $rlt2['Approver Status'] = 'No Action';

                    } elseif ($rlt['status_auth1'] == '4' || $rlt['status_auth2'] == '4') {

                    $rlt2['Approver Status'] = 'Pending Bucket Approval';

                    } */

                    if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {

                        //$rlt2['Approver Status'] = 'Approved';

                        if ($rlt['status_auth1'] == '1') {

                            $rlt2['Approver Name'] = $rlt['approver1_name'];

                        } else {

                            $rlt2['Approver Name'] = $rlt['approver2_name'];

                        }

                    }

                    /* if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {

                    $rlt2['Approver Status'] = 'Cancelled';

                    } */

                    $rlt2['Assign Date'] = "";

                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {

                        $rlt2['Assign Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[0]);

                        $rlt2['Assign Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[1]);

                    }

                    $rlt2['Zone'] = mysqli_escape_string($this->db, $rlt['zone_name']);

                    $rlt2['Group Name'] = mysqli_escape_string($this->db, $rlt['group_name']);

                    $rlt2['Subgroup Name'] = mysqli_escape_string($this->db, $rlt['subgroup_name']);

                    $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);

                    //$rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name']."/".$rlt['room_type_name2'];

                    $rlt2['Booking Reason'] = mysqli_escape_string($this->db, $rlt['reason_booking']);

                    /* $rlt2['Higher Bucket Requested'] = $rlt['new_bucket_requested'];

                    $rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];

                    $rlt2['Bucket Request Date'] = "";

                    $rlt2['Bucket Request Time'] = "";

                    if($rlt['request_bucket_time'])

                    {

                    $rlt2['Bucket Request Date'] = explode(' ',$rlt['request_bucket_time'])[0];

                    $rlt2['Bucket Request Time'] = explode(' ',$rlt['request_bucket_time'])[1];

                    }

                    $rlt2['Bucket Approved Date'] = "";

                    $rlt2['Bucket Approved Time'] = "";

                    if($rlt['bucket_approved_time'])

                    {

                    $rlt2['Bucket Approved Date'] = explode(' ',$rlt['bucket_approved_time'])[0];

                    $rlt2['Bucket Approved Time'] = explode(' ',$rlt['bucket_approved_time'])[1];

                    } */

                    //$rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];

                    $rlt2['Room Type'] = mysqli_escape_string($this->db, $rlt['assigned_room_type']);

                    $rlt2['Room Occupancy'] = mysqli_escape_string($this->db, $rlt['room_occupancy']);

                    $rlt2['Preferred Hotel'] = mysqli_escape_string($this->db, $rlt['preferred_hotel']);

                    $rlt2['Assigned Hotel'] = mysqli_escape_string($this->db, $rlt['assigned_hotel']);

                    $rlt2['Assigned Hotel Address'] = mysqli_escape_string($this->db, $rlt['assigned_hotel_address']);

                    $rlt2['Hotel Contact'] = mysqli_escape_string($this->db, $rlt['hotel_contact']);

                    $rlt2['Per Night Price'] = $rlt['total_ex_tax'] / $rlt['days'];

                    $rlt2['Total Room Price'] = $rlt['total_ex_tax'];

                    $rlt2['Tax On Room'] = $rlt['tax_on_room'];

                    $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];

                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];

                    $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];

                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    $rlt2['Is Auto Approved'] = 'NA';

                    if ($rlt['is_auto_cleared_by_spoc'] == '1') {

                        $rlt2['Is Auto Approved'] = 'Yes';

                    } elseif ($rlt['is_auto_cleared_by_spoc'] == '0') {

                        $rlt2['Is Auto Approved'] = 'No';

                    }

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];

                    array_push($result, $rlt2);

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getVendorInvoiceReport()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'] . " 23:59:59";

        $hotel_id = $this->_request['hotel_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        $admin_id = $this->_request['admin_id'];

        $date_type = $this->_request['date_type'];

        if ($to_date) {

            $to_date = $to_date . " 23:59:59";

        }

        /* if(strtotime($from_date) < strtotime('2017-10-01'))

        {

        $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');

        $this->response($this->json($response),200);

        } */

        $query = "SELECT b.id,taa.username `assigned_by`,b.hotel_type, b.booking_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "

            . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "

            . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "

            . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "

            . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "

            . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, i.created `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "

            . "bills.bill_reference_no, bills.created_at `bill_date`, b.billing_entity, a.corporate_name, "

            . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "

            . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking,b.last_reject_date as reject_time,b.last_reject_reason as reject_reason  "

            . "FROM hotel_bookings `b` "

            . "INNER JOIN admins `a` ON b.admin_id = a.id "

            . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "

            . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "

            . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "

            . "INNER JOIN users `u` on b.user_id = u.id "

            . "LEFT JOIN bills on bills.id = i.bill_id "

            . "WHERE b.status_auth_taxivaxi != 2 AND i.status != 8";

        if ($date_type == 'booking_date') {

            $query .= " AND b.booking_date between '$from_date' and '$to_date'";

        } elseif ($date_type == 'checkin_date') {

            $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";

        } else {

            $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";

        }

        if ($hotel_id != 'all') {

            $query .= " AND b.hotel_id = '$hotel_id'";

        }

        if ($admin_id != 'all') {

            $query .= " AND b.admin_id = '$admin_id'";

        }

        $query .= " ORDER BY b.id";

        //$response = array('success' => "0", 'error' => $query);

        //$this->response($this->json($response), 200);

        $sql = mysqli_query($this->db, $query);

        $result = array();

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            $booking_id = $rlt['id'];

            $rlt2['Booking ID'] = $rlt['reference_no'];

            $rlt2['Client Name'] = $rlt['corporate_name'];

            $rlt2['Billing Entity'] = $rlt['billing_entity'];

            $rlt2['Booking Status'] = $rlt['booking_status'];

            if($rlt['is_cancelled'] == '1')

                $rlt2['Booking Status'] = 'Invoice Cancelled';

            if($rlt['created_by'])

                $rlt2['Created By'] = $rlt['created_by'];

            else

                $rlt2['Created By'] = 'SPOC';

            if($rlt['assigned_by'])

                $rlt2['Assigned By'] = $rlt['assigned_by'];

            else

                $rlt2['Assigned By'] = '';

            //$rlt2['TaxiVaxi SPOC'] = $rlt['assigned_by'];

            $rlt2['Booking Date'] = explode(' ', $rlt['auth_accept_time'])[0];

            $rlt2['Booking Time'] = explode(' ', $rlt['auth_accept_time'])[1];

            $rlt2['TBA Update Date'] = explode(' ', $rlt['tba_update_date'])[0];

            $rlt2['TBA Update  Time'] = explode(' ', $rlt['tba_update_date'])[1];

            $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];

            $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];

            $rlt2['Project Code'] = $rlt['ass_code'];

            $rlt2['BTA Code'] = $rlt['tr_no'];

            $rlt2['Booking Email'] = $rlt['booking_email'];

            $rlt2['Checkout Acknowledge Email'] = $rlt['checkout_acknowledge_mail'];

            $rlt2['City'] = $rlt['city'];

            $rlt2['SPOC Name'] = $rlt['user_name'];

            $rlt2['Passenger IDs'] = '';

            $rlt2['Passenger Names'] = '';

            $rlt2['Passenger Emails'] = '';

            $rlt2['Passenger Contacts'] = '';

            $rlt2['Hotel Name'] = $rlt['assigned_hotel'];

            $rlt2['Hotel Contact'] = " ".$rlt['hotel_contact'];

            $rlt2['Hotel Address'] = $rlt['assigned_hotel_address'];

            $rlt2['Hotel Type'] = $rlt['hotel_type'];

            $rlt2['Room Type'] = $rlt['assigned_room_type'];

            $rlt2['Room Occupancy'] = $rlt['room_occupancy'];

            $rlt2['Daily Breakfast'] = $rlt['daily_breakfast'];

            $rlt2['Is AC Room'] = 'No';

            if ($rlt['is_ac_room'] == '1') {

                $rlt2['Is AC Room'] = 'Yes';

            }

            $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];

            $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];

            $rlt2['Check-Out Date'] = explode(' ', $rlt['dep_datetime'])[0];

            $rlt2['Check-Out Time'] = explode(' ', $rlt['dep_datetime'])[1];

            $rlt2['Nights'] = $rlt['days'];

            $rlt2['Portal Used'] = $rlt['portal_used'];

            $rlt2['Voucher No.'] = $rlt['voucher_number'];

            $rlt2['Agent Booking ID'] = $rlt['agent_id'];

            $rlt2['Cancellation Date'] = $rlt['reject_time'];

            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];

            $rlt2['Per Night Price'] = round($rlt['total_ex_tax'] / $rlt['days'], 2);

            $rlt2['Room Price'] = $rlt['total_ex_tax'];

            $rlt2['Tax On Room Price'] = $rlt['tax_on_room'];

            $rlt2['Total Room Price'] = $rlt['total'];

            $rlt2['Cancellation Charge'] = '';

            if ($rlt['is_cancelled'] == '1') {

                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];

            }

            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];

            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];

            $rlt2['Total Client Price'] = $rlt['sub_total'];

            $rlt2['Vendor Per Night Price'] = round($rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'], 2);

            $rlt2['Vendor Room Nights'] = $rlt['vendor_room_nights'];

            $rlt2['Total Vendor Amount'] = $rlt['paid_by_taxivaxi'];

            $rlt2['Total Amount Paid'] = '0';

            $rlt2['Balance Amount'] = $rlt['paid_by_taxivaxi'];

            $rlt2['Is Prepaid'] = $rlt['is_prepaid_booking'] ? 'Yes': 'No';

            /*$rlt2['Vendor Taxable Amount'] = '';

            $rlt2['Vendor Non Taxable Amount'] = ''; //From 19-02-2018 15:00

            $rlt2['Vendor GST Amount'] = '';*/

            $rlt2['Is Vendor GST Applicable'] = 'No';

            if ($rlt['is_vendor_gst_applicable'] == '1') {

                $rlt2['Is Vendor GST Applicable'] = 'Yes';

            }

            $rlt2['Taxable Amount'] = '0.00';

            $rlt2['GST Amount'] = '0.00';

            if ($rlt['is_vendor_gst_applicable'] == '1') 

            {

                $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

                if($rlt2['Vendor Per Night Price'] >= 8850)

                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

                $rlt2['Taxable Amount'] = $taxable_amount;  

                $rlt2['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

            }

            else

            {

                $rlt2['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

                $rlt2['GST Amount'] = '0.00';

            }

            $rlt2['Commission Earned'] = $rlt['commission_earned'];

            $amount_paid = '';

            $payment_date = '';

            $payment_receipt = '';

            $total_amount_paid = 0;

            $query_p = "SELECT amount_paid, payment_date, voucher from hotel_payment_requests WHERE booking_id = '$booking_id'";     

            $sql_p = mysqli_query($this->db, $query_p);

            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                $amount_paid .= $rlt_p['amount_paid'] . ", ";

                $total_amount_paid += $rlt_p['amount_paid'];

                $payment_date .= $rlt_p['payment_date'] . ", ";

                $payment_receipt .= $rlt_p['voucher']. ", ";

            }

            $rlt2['Total Amount Paid'] = round($total_amount_paid,2);

            $rlt2['Balance Amount'] = round($rlt['paid_by_taxivaxi'] - $total_amount_paid,2);

            if($rlt['is_prepaid_booking'] == '1')

            {

                $rlt2['Total Amount Paid'] = number_format($rlt['paid_by_taxivaxi'],2);

                $rlt2['Balance Amount'] = number_format(0,2);

            }

            $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");

            $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");

            $rlt2['Payment Receipts'] = rtrim($payment_receipt,", ");

            /*$rlt2['Vendor Amount Paid To'] = $rlt['vendor_amount_paid_to'];

            $rlt2['Vendor GST Paid To'] = $rlt['vendor_tax_paid_to'];

            $rlt2['Vendor Bill Date'] = date('d-m-Y', strtotime($rlt['vendor_bill_date']));

            $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];

            $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];

            $rlt2['HSN/SAC Code'] = $rlt['sac_code'];*/

            $rlt2['Invoice Created'] = $rlt['invoice_created'];

            $rlt2['Bill ID'] = $rlt['bill_reference_no'];

            $rlt2['Bill Date'] = date('d-m-Y', strtotime($rlt['bill_date']));

            $sql_p = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");

            if (mysqli_num_rows($sql_p) > 0) 

            {

                while($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))

                {

                    $rlt2['Passenger IDs'] .= $rlt_p['people_cid'].", ";

                    $rlt2['Passenger Names'] .= $rlt_p['people_name'].", ";

                    $rlt2['Passenger Emails'] .= $rlt_p['people_email'].", ";

                    $rlt2['Passenger Contacts'] .= $rlt_p['people_contact'].", ";

                }

            }

            $rlt2['Passenger IDs'] = rtrim($rlt2['Passenger IDs'], ', ');

            $rlt2['Passenger Names'] = rtrim($rlt2['Passenger Names'], ', ');

            $rlt2['Passenger Emails'] = rtrim($rlt2['Passenger Emails'], ', ');

            $rlt2['Passenger Contacts'] = rtrim($rlt2['Passenger Contacts'], ', ');

            array_push($result, $rlt2);

        }

        try {

            if (count($result) > 0) {

                $result = array('access_token' => $token_id, 'BillData' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getSpocHotelBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $spoc_id = $this->checkEmployee($token_id);

        $is_invoice = $this->_request['is_invoice'];

        $invoice_status = $this->_request['invoice_status'];

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        if ($to_date) {

            $to_date = $to_date . " 23:59:59";

        }

        $date_type = $this->_request['date_type'];

        try {

            $query = "SELECT b.id,

					b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city,

					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,

					rt.name `room_type_name`, rt2.name `room_type_name2`,

					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,g.zone_name,ga.name `approver2_name`,

					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no

					from hotel_bookings `b`

					left join room_types `rt` on b.room_type = rt.id

					left join room_types `rt2` on b.room_type_2 = rt2.id

					left join users `u` on u.id = b.user_id

					left join `groups` `g` on b.group_id = g.id

					left join group_authenticater `ga` on ga.id = g.authenticater_id

					left join subgroups `sg` on b.subgroup_id = sg.id

					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

					left join hotel_invoice i on i.booking_id = b.id

					left join bills `bill` on i.bill_id = bill.id

					where b.user_id = '$spoc_id'";

            if ($from_date) {

                if ($date_type == "booking_date") {

                    $query .= " and b.booking_date between '$from_date' and now()";

                } else {

                    $query .= " and b.arrival_datetime between '$from_date' and now()";

                }

            }

            if ($from_date && $to_date) {

                if ($date_type == "booking_date") {

                    $query .= " and b.booking_date between '$from_date' and '$to_date'";

                } else {

                    $query .= " and b.arrival_datetime between '$from_date' and '$to_date'";

                }

            }

            if ($is_invoice) {

                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";

            }

            $query .= " order by b.id asc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();

                    $rlt2['Booking ID'] = $rlt['booking_id'];

                    $rlt2['Assessment Code'] = $rlt['assessment_code'];

                    $rlt2['Assessment City'] = $rlt['assessment_city'];

                    $rlt2['Booking Remarks'] = $rlt['reason_booking'];

                    $rlt2['From City'] = $rlt['from_city'];

                    $rlt2['Booking City/Area'] = $rlt['city'];

                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];

                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];

                    $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];

                    $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];

                    $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];

                    $rlt2['Check OUT Time'] = explode(' ', $rlt['dep_datetime'])[1];

                    $rlt2['No. of Nights'] = $rlt['days'];

                    $rlt2['Booking Status'] = $rlt['booking_status'];

                    $rlt2['SPOC Cancel Date'] = "";

                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {

                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];

                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];

                    }

                    $rlt2['Employee Cancel Date'] = "";

                    $rlt2['Employee Cancel Time'] = "";

                    if ($rlt['employee_cancel_date']) {

                        $rlt2['Employee Cancel Date'] = explode(' ', $rlt['employee_cancel_date'])[0];

                        $rlt2['Employee Cancel Time'] = explode(' ', $rlt['employee_cancel_date'])[1];

                    }

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    $rlt2['Approved Date'] = "";

                    $rlt2['Approved Time'] = "";

                    $rlt2['Reject Date'] = "";

                    $rlt2['Reject Time'] = "";

                    if ($rlt['auth_accept_time']) {

                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];

                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];

                    }

                    if ($rlt['auth_reject_time']) {

                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];

                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];

                    }

                    $rlt2['Assign Date'] = "";

                    $rlt2['Assign Time'] = "";

                    if ($rlt['taxivaxi_assign_time']) {

                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];

                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];

                    }

                    $rlt2['Zone'] = $rlt['zone_name'];

                    $rlt2['Group Name'] = $rlt['group_name'];

                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];

                    $rlt2['SPOC Name'] = $rlt['user_name'];

                    $booking_id = $rlt['id'];

                    $passenger_names = '';

                    $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                        $passenger_names .= $rlt3['people_name'] . ", ";

                    }

                    $passenger_names = rtrim($passenger_names, ", ");

                    $rlt2['Passengers'] = $passenger_names;

                    $rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name'] . "/" . $rlt['room_type_name2'];

                    $rlt2['Higher Bucket Requested (By TaxiVaxi)'] = $rlt['new_bucket_requested'];

                    $rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];

                    $rlt2['SPOC Comment'] = $rlt['reason_booking'];

                    $rlt2['Bucket Request Date'] = "";

                    $rlt2['Bucket Request Time'] = "";

                    if ($rlt['request_bucket_time']) {

                        $rlt2['Bucket Request Date'] = explode(' ', $rlt['request_bucket_time'])[0];

                        $rlt2['Bucket Request Time'] = explode(' ', $rlt['request_bucket_time'])[1];

                    }

                    $rlt2['Bucket Approved Date'] = "";

                    $rlt2['Bucket Approved Time'] = "";

                    if ($rlt['bucket_approved_time']) {

                        $rlt2['Bucket Approved Date'] = explode(' ', $rlt['bucket_approved_time'])[0];

                        $rlt2['Bucket Approved Time'] = explode(' ', $rlt['bucket_approved_time'])[1];

                    }

                    //$rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];

                    $rlt2['Room Type Allocated'] = $rlt['assigned_room_type'];

                    $rlt2['Room Occupancy'] = $rlt['room_occupancy'];

                    $rlt2['Preferred Hotel'] = $rlt['preferred_hotel'];

                    $rlt2['Assigned Hotel'] = $rlt['assigned_hotel'];

                    $rlt2['Assigned Hotel Address'] = $rlt['assigned_hotel_address'];

                    array_push($result, $rlt2);

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function adminClearHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $accepted_by = $this->_request['accepted_by'];

        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status,

				status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    private function adminCommentHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=7,

				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    public function createBillHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");

        $invoice_count = count(explode(',', $invoice_ids));

        $booking_ids = rtrim($this->_request['booking_ids'], ",");

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $query2 = "SELECT b.reference_no, b.admin_id, a.corporate_code, b.billing_entity,i.* FROM hotel_invoice `i` 

        INNER JOIN hotel_bookings `b` on b.invoice_id = i.id 

        INNER JOIN admins `a` ON b.admin_id = a.id

        WHERE i.id IN ($invoice_ids)";

        $sql = mysqli_query($this->db, $query2);

        $basic_value = 0;

        $basic_service_tax = 0;

        $service_tax = 0;

        $service_tax_mgmt_fee = 0;

        $total_tax = 0;

        $sub_total = 0;

        $tax = 0;

        $tds = 0;

        $gst = 0;

        $taxivaxi_charge = 0;

        $taxable_amount = 0;

        $billing_entity = '';

        $admin_id = 0;

        $corporate_code = ''; 

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            if ($rlt['bill_id']) {

                $response = array('success' => "0", 'error' => 'One of the invoice is already Billed');

                $this->response($this->json($response), 200);

            }

            if($corporate_code == '')

            {

                $admin_id = $rlt['admin_id'];

                $corporate_code = $rlt['corporate_code'];

            }

            $taxivaxi_charge += $rlt['taxivaxi_charge'];

            $taxable_amount = $rlt['total_ex_tax'];

            $basic_price = $taxable_amount; // + $rlt['extras'];

            $basic_value += $basic_price;

            $gst += $rlt['tax_on_room'] + $rlt['taxivaxi_tax_charge'];

            $total_tax = $gst;

            $sub_total += $rlt['sub_total'];

            $billing_entity = $rlt['billing_entity'];

        }

        $tds = 0.02 * ($basic_value + $taxivaxi_charge);

        $payable_amount = $sub_total - $tds;

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count, 

        payable_amount, tds, outstanding_amount, billing_entity, total_tax, is_tax_invoice) 

        VALUES ('$invoice_ids', '$booking_ids', '$sub_total', 5, '$admin_id','$invoice_count', '$payable_amount', '$tds', 

        '$payable_amount', '$billing_entity', '$total_tax', 0)");

        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE hotel_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";

        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);

        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;

        $query = mysqli_query($this->db, $sql_query);

        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);

        $this->response($this->json($success), 200);

    }

    public function saveBillPDF()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $bill_id = $this->_request['bill_id'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no,b.city,b.days,b.booking_date,b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.assigned_room_type, p.people_name, p.people_contact, u.user_name, u.user_contact, b.checkout_acknowledge_mail,

					i.total_ex_tax, i. tax_on_room, i.total, i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst,i.cancellation_charge,

					bills.bill_reference_no, bills.created_at `bill_date`, bills.bill_amount, bills.bill_type,

					a.billing_name, a.billing_address_line1,a.billing_address_line2, a.billing_address_line3,a.contact_name, a.contact_no,bills.billing_entity,

					be.entity_name, be.gst_id `entity_gst_id`, be.address_1, be.address_2, be.address_3, be.contact_name, be.contact_no, a.billing_state_id, a.gst_id, b.admin_id,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from hotel_bookings `b`

					inner join people_hotel_bookings `pb` on pb.booking_id = b.id

					inner join people `p` on pb.people_id = p.id

					inner join users `u` on b.user_id = u.id

					inner join admins `a` on a.id = b.admin_id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					inner join hotel_invoice `i` on i.booking_id = b.id

					inner join bills on i.bill_id = bills.id

					left join billing_entities `be` on be.admin_id = a.id and bills.billing_entity = be.entity_name

					where b.is_invoice = 1 and i.bill_id = '$bill_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $days = $rlt['days'];

                $sms_sender_id = $rlt['sms_sender_id'];

                $is_whatsapp_sent = $rlt['is_whatsapp_sent'];

                $is_sms_sent = $rlt['is_sms_sent'];

                $per_day_price = round($rlt['total_ex_tax'] / $days, 2);

                $rlt['per_night_price'] = number_format($per_day_price, 2, '.', ',');

                $gst_id = '';

                if (!$rlt['entity_gst_id']) {

                    $gst_id = $rlt['gst_id'];

                } else {

                    $gst_id = $rlt['entity_gst_id'];

                }

                $gst_code = substr($gst_id, 0, 2);

                $rlt['gst_id'] = $gst_id;

                $room_igst = 0;

                $room_cgst = 0;

                $room_sgst = 0;

                $room_igst_rate = 0;

                $room_cgst_rate = 9;

                $room_sgst_rate = 9;

                /* if($per_day_price >= 1000 && $per_day_price < 2500)

                {

                if($gst_code == '07')

                {

                $room_cgst_rate = 6;

                $room_sgst_rate = 6;

                }

                else

                {

                $room_igst_rate = 12;

                }

                }

                elseif($per_day_price >= 2500 && $per_day_price < 7500)

                {

                if($gst_code == '07')

                {

                $room_cgst_rate = 9;

                $room_sgst_rate = 9;

                }

                else

                {

                $room_igst_rate = 18;

                }

                }

                elseif($per_day_price >= 7500)

                {

                if($gst_code == '07')

                {

                $room_cgst_rate = 14;

                $room_sgst_rate = 14;

                }

                else

                {

                $room_igst_rate = 28;

                }

                } */

                $tax = floatval($rlt['tax_on_room']);

                $taxivaxi_charge = floatval($rlt['taxivaxi_charge']);

                $taxivaxi_tax_charge = floatval($rlt['taxivaxi_tax_charge']);

                $rlt['is_room_price_taxable'] = 1;

                if ($tax == 0) {

                    $rlt['is_room_price_taxable'] = 0;

                }

                if ($gst_code == '07') { //Delhi

                    $cgst = number_format($tax / 2, 2, '.', ',');

                    $sgst = number_format($tax / 2, 2, '.', ',');

                    $room_cgst_rate = number_format($room_cgst_rate, 2, '.', ',');

                    $room_sgst_rate = number_format($room_sgst_rate, 2, '.', ',');

                    if ($tax > 0) {

                        $rlt['gst_html'] = '<tr><th align="left">CGST [' . $room_cgst_rate . '%]</th><td>' . $cgst . '</td></tr><tr><th align="left">SGST [' . $room_sgst_rate . '%]</th><td>' . $sgst . '</td></tr><tr>

							<th align="left">IGST</th><td>NA</td></tr>';

                    }

                    if ($taxivaxi_charge > 0) {

                        $taxivaxi_charge = number_format($taxivaxi_charge, 2, '.', ',');

                        $mgmt_fee_cgst = number_format($taxivaxi_tax_charge / 2, 2, '.', ',');

                        $mgmt_fee_sgst = number_format($taxivaxi_tax_charge / 2, 2, '.', ',');

                        $rlt['gst_html'] .= '<tr><th>Booking Fee: </th><td>' . $taxivaxi_charge . '</td></tr><tr><th align="left">CGST [9.00%]</th><td>' . $mgmt_fee_cgst . '</td></tr><tr><th align="left">SGST [9.00%]</th><td>' . $mgmt_fee_sgst . '</td></tr><tr>

								<th align="left">IGST</th><td>NA</td></tr>';

                    }

                } else {

                    $igst = number_format($tax, 2, '.', ',');

                    $room_igst_rate = number_format($room_igst_rate, 2, '.', ',');

                    if ($tax > 0) {

                        $rlt['gst_html'] = '<tr><th align="left">CGST</th><td>NA</td></tr><tr><th align="left">SGST</th><td>NA</td></tr><tr><th align="left">IGST [' . $room_igst_rate . '%]</th><td>' . $igst . '</td></tr>';

                    }

                }

                $rlt['mgmt_fee_html'] = '';

                if ($taxivaxi_charge > 0) {

                    $rlt['mgmt_fee_html'] = '<tr><th align="left">Management Fee</th><td>' . number_format($taxivaxi_charge, 2) . ' (Taxable)</td></tr><tr>

							<th align="left">IGST [18%]</th><td>' . number_format($taxivaxi_tax_charge, 2) . '</td></tr>';

                }

                //Billing Address

                $billing_address = '';

                if ($rlt['address_1']) {

                    $billing_address = $rlt['address_1'] . "<br>" . $rlt['address_2'] . "<br>" . $rlt['address_3'];

                } else {

                    $billing_address = $rlt['billing_address_line1'] . "<br>" . $rlt['billing_address_line2'] . "<br>" . $rlt['billing_address_line3'];

                }

                $rlt['billing_address'] = $billing_address;

                if (!$rlt['billing_entity']) {

                    $rlt['billing_entity'] = $rlt['billing_name'];

                }

                $ref_no = $rlt['bill_reference_no'];

                /*if ($cancellation_charge != 0) {

                    $rlt['total'] = $cancellation_charge;

                }*/

                if ($sms_sender_id == 'COTRAV'){

                    $html = $this->createCotravBillHTML($rlt);

                }else{

                    $html = $this->createBillHTML($rlt);

                }

                $filename = $this->createBillPDF($rlt, $html);

                sleep(2); //Wait for 2 seconds to save the file.

                $result = array('access_token' => $token_id, 'bill_file' => $filename, 'bill_reference_no' => $ref_no);

                $success = array('success' => "1", 'message' => "", 'error' => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Problem in Generating Hotel Bill PDF');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getCityId($city_name)

    {

        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");

        if (mysqli_num_rows($sql) > 0) {

            $res = mysqli_fetch_array($sql);

            $city_id = $res['id'];

            return $city_id;

        }

        return 0;

    }

    public function checkAdmin($token_id)

    {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {

            $response = array('success' => "0", 'error' => "Method Not Acceptable");

            $this->response($this->json($response), 406);

        }

        if (empty($token_id)) {

            $response = array('success' => "0", 'error' => "Access Token Empty");

            $this->response($this->json($response), 200);

        } else {

            $sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");

            if (mysqli_num_rows($sql) > 0) {

                $admin = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $admin_id = $admin['admin_id'];

                //return $admin_id;

                return $admin;

            } else {

                $response = array('success' => "0", 'error' => "Access Token Invalid");

                $this->response($this->json($response), 200);

            }

        }

    }

    public function checkEmployee($token_id)

    {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {

            $response = array('success' => "0", 'error' => "Method Not Acceptable");

            $this->response($this->json($response), 406);

        }

        if (empty($token_id)) {

            $response = array('success' => "0", 'error' => "Access Token Empty");

            $this->response($this->json($response), 200);

        } else {

            $sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");

            if (mysqli_num_rows($sql) > 0) {

                $user = mysqli_fetch_array($sql);

                $user_id = $user['user_id'];

                return $user_id;

            } else {

                $response = array('success' => "0", 'error' => "Access Token Invalid");

                $this->response($this->json($response), 200);

            }

        }

    }

    public function checkAuthone($token_id)

    {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {

            $response = array('success' => "0", 'error' => "Method Not Acceptable");

            $this->response($this->json($response), 406);

        }

        if (empty($token_id)) {

            $response = array('success' => "0", 'error' => "Access Token Empty");

            $this->response($this->json($response), 200);

        } else {

            $sql = mysqli_query($this->db, "SELECT

					subgroup_authenticater_id from subgroup_authenticater_acess_tokens

 					where access_token = '$token_id'");

            if (mysqli_num_rows($sql) > 0) {

                $user = mysqli_fetch_array($sql);

                $user_id = $user['subgroup_authenticater_id'];

                return $user_id;

            } else {

                $response = array('success' => "0", 'error' => "Access Token Invalid");

                $this->response($this->json($response), 200);

            }

        }

    }

    public function checkAuthtwo($token_id)

    {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {

            $response = array('success' => "0", 'error' => "Method Not Acceptable");

            $this->response($this->json($response), 406);

        }

        if (empty($token_id)) {

            $response = array('success' => "0", 'error' => "Access Token Empty");

            $this->response($this->json($response), 200);

        } else {

            $sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens

 where access_token = '$token_id'");

            if (mysqli_num_rows($sql) > 0) {

                $user = mysqli_fetch_array($sql);

                $user_id = $user['group_authenticater_id'];

                return $user_id;

            } else {

                $response = array('success' => "0", 'error' => "Access Token Invalid");

                $this->response($this->json($response), 200);

            }

        }

    }

    public function checkTaxivaxiAdmin($token_id)

    {

        // Cross validation if the request method is POST else it will return "Not Acceptable" status

        if ($this->get_request_method() != "POST") {

            $response = array('success' => "0", 'error' => "Method Not Acceptable");

            $this->response($this->json($response), 406);

        }

        if (empty($token_id)) {

            $response = array('success' => "0", 'error' => "Access Token Empty");

            $this->response($this->json($response), 200);

        } else {

            $sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");

            if (mysqli_num_rows($sql) > 0) {

                $user = mysqli_fetch_array($sql);

                $user_id = $user['taxivaxi_admin_id'];

                return $user_id;

            } else {

                $response = array('success' => "0", 'error' => "Access Token Invalid");

                $this->response($this->json($response), 200);

            }

        }

    }

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = null)

    {

        $output_path = getcwd();

        $pos = strrpos($output_path, "/api");

        $output_path = substr($output_path, 0, $pos + 1);

        if ($image_name) {

            $img_name = $image_name . "." . $image_ext;

        } else {

            $img_name = time() . "." . $image_ext;

        }

        $output_path = "/home/taxivaxiin/public_html/business/images/" . $folder_name . "/" . $img_name;

        //$output_path .= "images/".$folder_name."/".$img_name;

        $output = base64_to_image($base64_string, $output_path);

        return $img_name; //return image name to save in database

    }

    private function getAllCodes()

    {

        $token_id = $this->_request['access_token'];

        //$employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        try {

            $sql = mysqli_query($this->db, "select id,code,name from assessment_codes where admin_id='$admin_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt['name'] = clean($rlt['name']);

                    array_push($result, $rlt);

                }

                $result2 = array('access_token' => $token_id, 'AssCodes' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result2);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function taxivaxiAdminCommentHotelInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=1, comment_taxivaxi='$comment' WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    private function addInternalComment()

    { //Comment for TaxiVaxi Users

        $access_token = $this->_request['access_token'];

        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $booking_id = $this->_request['booking_id'];

        $comment = mysqli_escape_string($this->db, $this->_request['comment']);

        mysqli_query($this->db, "INSERT INTO taxivaxi_hotel_booking_comments (taxivaxi_user_id,booking_id,comment) VALUES ('$taxivaxi_user_id','$booking_id','$comment')");

        $comment_id = mysqli_insert_id($this->db);

        if (!$comment_id) {

            $this->sendErrorResponse(mysqli_error($this->db));

        } else {

            $this->sendSuccessResponse('response', array(), "Comment Added Successfully", $access_token);

        }

    }

    private function addExternalComment()

    { //Comment for Corporate Admin

        $access_token = $this->_request['access_token'];

        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $booking_id = $this->_request['booking_id'];

        $comment = mysqli_escape_string($this->db, $this->_request['comment']);

        mysqli_query($this->db, "INSERT INTO hotel_comments_for_admin (taxivaxi_user_id,booking_id,comment) VALUES ('$taxivaxi_user_id','$booking_id','$comment')");

        $comment_id = mysqli_insert_id($this->db);

        if (!$comment_id) {

            $this->sendErrorResponse(mysqli_error($this->db));

        } else {

            $this->sendSuccessResponse('response', array(), "Comment Added Successfully", $access_token);

        }

    }

    private function downloadHotelBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_type = $this->_request['booking_type'];

        $filter_by = $this->_request['filter_by'];

        $download_from_date = $this->_request['download_from_date'];

        $download_to_date = $this->_request['download_to_date'];

        $booking_company_id = $this->_request['booking_company_id'];

        $booking_status = $this->_request['booking_status'];

        $invoice_id = $this->_request['invoice_id'];

        $assessment_code = $this->_request['assessment_code'];

        $download_from_date = $download_from_date . " 00:00";

        $download_to_date = $download_to_date . " 23:59";

        if (empty($booking_type)) {

            $booking_type = "1";

        }

        if (empty($invoice_id)) {

            switch ($booking_type) {

                case '1': //Active (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.ass_code != 'UPPOCONRCT270119' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '10': //Active (Unassigned) - UP Police

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.ass_code = 'UPPOCONRCT270119' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '4': //Archived Assigned

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 ";

                        break;

                    }

                case '3': //Archived Unassigned

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  ";

                        break;

                    }

                case '5': //Cancelled /Rejected

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 ";

                        break;

                    }

                case '2': //Active (Assigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1  and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.dep_datetime > NOW() ";

                        break;

                    }

                case '6': // Today's Check-ins

                    {

                        $cur_date = date('Y-m-d');

                        $next_date = date('Y-m-d', strtotime(' +1 day'));

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id

            where b.arrival_datetime>='$cur_date' and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2) ";

                        break;

                    }

                case '7': // Today's Check-outs

                    {

                        $cur_date = date('Y-m-d');

                        $next_date = date('Y-m-d', strtotime(' +1 day'));

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id

            where b.dep_datetime>='$cur_date' and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";

                        break;

                    }

                case '8': //TBA (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.no_of_seats = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '9': //TBA (Assigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

						u.user_name `spoc_name`,u.user_contact `spoc_contact`

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join `groups` `g` on b.group_id = g.id

						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.no_of_seats = 0 ";

                        break;

                    }

                case '1-0': //Active TBA Pending (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join `groups` `g` on b.group_id = g.id

                            left join admins `a` on g.admin_id = a.id 

                            LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.is_tba_booking=1 and b.no_of_seats= 0 and b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '1-1': //Active TBA Updated(Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                from hotel_bookings `b`

                                left join room_types `rt` on b.room_type = rt.id

                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                left join users `u` on b.user_id = u.id

                                left join `groups` `g` on b.group_id = g.id

                                left join admins `a` on g.admin_id = a.id 

                                LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '1-2': //Active NON TCS (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                    from hotel_bookings `b`

                                    left join room_types `rt` on b.room_type = rt.id

                                    left join room_types `rt2` on b.room_type_2 = rt2.id

                                    left join users `u` on b.user_id = u.id

                                    left join `groups` `g` on b.group_id = g.id

                                    left join admins `a` on g.admin_id = a.id

                                    LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.admin_id!=1 AND b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '1-3': //Active ALL Bookings(Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                        u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                        from hotel_bookings `b`

                                        left join room_types `rt` on b.room_type = rt.id

                                        left join room_types `rt2` on b.room_type_2 = rt2.id

                                        left join users `u` on b.user_id = u.id

                                        left join `groups` `g` on b.group_id = g.id

                                        left join admins `a` on g.admin_id = a.id

                                        LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '1-4': //Active TCS Non TBA (Unassigned)

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`

                                    from hotel_bookings `b`

                                    left join room_types `rt` on b.room_type = rt.id

                                    left join room_types `rt2` on b.room_type_2 = rt2.id

                                    left join users `u` on b.user_id = u.id

                                    left join `groups` `g` on b.group_id = g.id

                                    left join admins `a` on g.admin_id = a.id

                                    LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.admin_id=1 AND b.no_of_seats > 0 AND b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";

                        break;

                    }

                case '3-0': //TBA Pendin

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                            u.user_name `spoc_name`,u.user_contact `spoc_contact`

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join `groups` `g` on b.group_id = g.id

                            left join admins `a` on g.admin_id = a.id where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and b.ass_code != 'Tango April 2023' and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  ";

                        break;

                    }

                case '3-1': //TBA Updated

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                u.user_name `spoc_name`,u.user_contact `spoc_contact`

                                from hotel_bookings `b`

                                left join room_types `rt` on b.room_type = rt.id

                                left join room_types `rt2` on b.room_type_2 = rt2.id

                                left join users `u` on b.user_id = u.id

                                left join `groups` `g` on b.group_id = g.id

                                left join admins `a` on g.admin_id = a.id where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  ";

                        break;

                    }

                case '3-2': //Non TCS

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`

                                    from hotel_bookings `b`

                                    left join room_types `rt` on b.room_type = rt.id

                                    left join room_types `rt2` on b.room_type_2 = rt2.id

                                    left join users `u` on b.user_id = u.id

                                    left join `groups` `g` on b.group_id = g.id

                                    left join admins `a` on g.admin_id = a.id where b.admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' AND b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  ";

                        break;

                    }

                case '3-3': //All Bookings

                    {

                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,

                            u.user_name `spoc_name`,u.user_contact `spoc_contact`

                            from hotel_bookings `b`

                            left join room_types `rt` on b.room_type = rt.id

                            left join room_types `rt2` on b.room_type_2 = rt2.id

                            left join users `u` on b.user_id = u.id

                            left join `groups` `g` on b.group_id = g.id

                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id

                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id

                            left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime";

                        break;

                    }

            }

        } else {

            if ($booking_type != '3' || $booking_type != '3-0' || $booking_type != '3-1' || $booking_type != '3-2' || $booking_type != '3-3') { //This can be 3 or 7

                $query = "SELECT

						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.created_at `bill_date`,

						u.user_cid, u.user_name `spoc_name`, u.user_contact,

						a.corporate_code, a.corporate_name

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

						left join `groups` `g` on b.group_id = g.id

						left join group_authenticater `ga` on g.authenticater_id = ga.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join bills `bl` on i.bill_id = bl.id

						left join admins `a` on b.admin_id=a.id

						where b.is_invoice = 1 and i.status = '$booking_type'";

            } else {

                $query = "SELECT

						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.created_at `bill_date`,

						u.user_cid, u.user_name `spoc_name`, u.user_contact,

						a.corporate_code, a.corporate_name

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

						left join `groups` `g` on b.group_id = g.id

						left join group_authenticater `ga` on g.authenticater_id = ga.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join admins `a` on b.admin_id=a.id

						left join bills `bl` on i.bill_id = bl.id

						where b.is_invoice = 1 and (i.status =3 or i.status=7)";

            }

        }

        if ($booking_status == '') {

            $query = "SELECT

						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,

						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.total, i.tax_on_room, i.taxivaxi_charge, i.taxivaxi_tax_charge,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.bill_reference_no, bl.created_at `bill_date`,

						u.user_cid, u.user_name `spoc_name`, u.user_contact,

						a.corporate_code, a.corporate_name

						from hotel_bookings `b`

						left join room_types `rt` on b.room_type = rt.id

						left join room_types `rt2` on b.room_type_2 = rt2.id

						left join users `u` on b.user_id = u.id

						left join subgroups `sg` on b.subgroup_id = sg.id

						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

						left join `groups` `g` on b.group_id = g.id

						left join group_authenticater `ga` on g.authenticater_id = ga.id

						left join hotel_invoice `i` on b.invoice_id = i.id

						left join bills `bl` on i.bill_id = bl.id

						left join admins `a` on b.admin_id=a.id

						where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,3,4) ";

        }

        // if service type = 0 means Booking Date else Service date

        if ($filter_by == '') {

            $query .= "";

        } elseif ($filter_by == '0') {

            if ($download_from_date == $download_to_date) {

            } else {

                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";

            }

        } elseif ($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4') {

            if ($download_from_date == $download_to_date) {

            } else {

                $query .= " AND b.arrival_datetime between '$download_from_date' and '$download_to_date'";

            }

        } else {

            if ($download_from_date == $download_to_date) {

            } else {

                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";

            }

        }

        if (!empty($booking_company_id)) {

            $query .= " AND b.admin_id = '$booking_company_id'";

        }

        if ($assessment_code != "") {

            $query .= " AND b.ass_code LIKE '%$assessment_code%'";

        }

        $query .= " GROUP BY b.id order by b.arrival_datetime asc";

        $sql = mysqli_query($this->db, $query);

        try {

            $result = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $rlt2 = array();

                $booking_id = $rlt['id'];

                $rlt2['Booking ID'] = $rlt['reference_no'];

                $rlt2['Booking Date'] = explode(' ', $rlt['booking_date'])[0];

                $rlt2['Booking Time'] = explode(' ', $rlt['booking_date'])[1];

                 if ($rlt['auth_accept_time']) {

                    $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];

                    $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];

                }

                $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];

                $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];

                $rlt2['TBA Update Date'] = explode(' ', $rlt['tba_update_date'])[0];

                $rlt2['TBA Update Time'] = explode(' ', $rlt['tba_update_date'])[0];

                $rlt2['Project Code'] = $rlt['ass_code'];

                $rlt2['BTA Code'] = $rlt['tr_no'];

                $rlt2['Booking Email'] = $rlt['booking_email'];

                $rlt2['Checkout Acknowledge Email'] = $rlt['checkout_acknowledge_mail'];

                $rlt2['City'] = $rlt['city'];

                $rlt2['Nearby Location'] = $rlt['nearby_location'];

                $rlt2['SPOC Name'] = $rlt['spoc_name'];

                $rlt2['Passenger ID'] = '';

                $rlt2['Passenger Name'] = '';

                $rlt2['Passenger Email'] = '';

                $rlt2['Passenger Contact'] = '';

                $rlt2['Hotel Name'] = $rlt['assigned_hotel'];

                $rlt2['Hotel Contact'] = $rlt['hotel_contact'];

                $rlt2['Hotel Address'] = $rlt['assigned_hotel_address'];

                $rlt2['Room Type'] = $rlt['assigned_room_type'];

                $rlt2['Room Occupancy'] = $rlt['room_occupancy'];

                $rlt2['Daily Breakfast'] = $rlt['daily_breakfast'];

                $rlt2['Is AC Room'] = 'No';

                if ($rlt['is_ac_room'] == '1') {

                    $rlt2['Is AC Room'] = 'Yes';

                }

                if (empty($rlt['arrival_datetime'])) {

                    $rlt2['Check IN Date'] = "";

                } else {

                    $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];

                }

                if (empty($rlt['arrival_datetime'])) {

                    $rlt2['Check IN Time'] = "";

                } else {

                    $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];

                }

                if (empty($rlt['dep_datetime'])) {

                    $rlt2['Check-Out Date'] = "";

                    $rlt2['Check-Out Time'] = ""; // Set 'Check-Out Time' to empty

                } else {

                    $rlt2['Check-Out Date'] = explode(' ', $rlt['dep_datetime'])[0];

                    $rlt2['Check-Out Time'] = explode(' ', $rlt['dep_datetime'])[1];

                }

                 if($rlt['auth_accept_time'] != NULL && $rlt['auth_accept_time'] != '0000-00-00 00:00:00')

                    {

                        if($rlt['tba_update_date'] != NULL && ($rlt['auth_accept_time'] > $rlt['tba_update_date']))

                        {

                            $start = new DateTime($rlt['auth_accept_time']);

                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);

                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction

                            $rlt2['TAT'] = $hours;

                        }

                        elseif($rlt['tba_update_date'] == NULL)

                        {

                            $start = new DateTime($rlt['auth_accept_time']);

                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);

                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction

                            $rlt2['TAT'] = $hours;

                        }

                        elseif($rlt['tba_update_date'] > $rlt['auth_accept_time'])

                        {

                            $start = new DateTime($rlt['tba_update_date']);

                            $end = new DateTime($rlt['arrival_datetime']);

                            $interval = $start->diff($end);

                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction

                            $rlt2['TAT'] = $hours;

                        }

                }

                $rlt2['Nights'] = $rlt['days'];

                $rlt2['Portal Used'] = $rlt['portal_used'];

                $rlt2['Voucher No.'] = $rlt['voucher_number'];

                $rlt2['Agent Booking ID'] = $rlt['agent_id'];

                $rlt2['Room Price'] = $rlt['total'];

                $rlt2['Tax On Room Price'] = $rlt['tax_on_room'];

                $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];

                $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];

                $rlt2['Total Client Price'] = $rlt['bill_amount'];

                $rlt2['Vendor Room Nights'] = $rlt['vendor_room_nights'];

                $rlt2['Vendor Taxable Amount'] = $rlt['vendor_taxable_amount'];

                $rlt2['Vendor Non Taxable Amount'] = $rlt['vendor_non_taxable_amount']; //From 19-02-2018 15:00

                $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];

                $rlt2['Total Paid By TaxiVaxi'] = $rlt['paid_by_taxivaxi'];

                $rlt2['Commission Earned'] = $rlt['commission_earned'];

                $amount_paid = '';

                $payment_date = '';

                $sql_p = mysqli_query($this->db, "SELECT amount_paid, payment_date from hotel_payment_requests WHERE booking_id = '$booking_id'");

                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                    $amount_paid .= $rlt_p['amount_paid'] . ", ";

                    $payment_date .= $rlt_p['payment_date'] . ", ";

                }

                $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");

                $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");

                $rlt2['Vendor Amount Paid To'] = $rlt['vendor_amount_paid_to'];

                $rlt2['Vendor GST Paid To'] = $rlt['vendor_tax_paid_to'];

                if (empty($rlt['vendor_bill_date'])) {

                    $rlt2['Vendor Bill Date'] = "";

                } else {

                    $rlt2['Vendor Bill Date'] = date('d-m-Y', strtotime($rlt['vendor_bill_date']));

                }

                $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];

                $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];

                $rlt2['HSN/SAC Code'] = $rlt['sac_code'];

                $rlt2['Invoice Created'] = $rlt['invoice_created'];

                $rlt2['Bill ID'] = $rlt['bill_reference_no'];

                $rlt2['Bill Date'] = date('d-m-Y', strtotime($rlt['bill_date']));

                if($booking_type == '1-0' || $booking_type == '1-1' || $booking_type == '1-2' || $booking_type == '1-4' || $booking_type == '1-3') {

                    $rlt2['RM Details'] = $rlt['spoc_rm'];  

                }

                $people_cids = "";

                $people_names = "";

                $people_emails = "";

                $people_contacts = "";

                $sql_p = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");

                if(mysqli_num_rows($sql_p) > 0) {

                    while( $rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))

                    {

                        $people_cids .= $rlt_p['people_cid'].", ";

                        $people_names .= $rlt_p['people_name'].", ";

                        $people_emails .= $rlt_p['people_email'].", ";

                        $people_contacts .= $rlt_p['people_contact'].", ";

                    } 

                }

                $rlt2['Passenger ID'] = rtrim($people_cids,", ");

                $rlt2['Passenger Name'] = rtrim($people_names,", ");

                $rlt2['Passenger Email'] = rtrim($people_emails,", ");

                $rlt2['Passenger Contact'] = rtrim($people_contacts,", ");

                array_push($result, $rlt2);

            }

            if (count($result) > 0) {

                $result = array('access_token' => $token_id, 'ReportData' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getHotelInvoicesSumAmountByType()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {

            $type = 0;

        }

        $query = "select SUM(vendor_room_nights) as 'inv_vendor_room_nights',SUM(paid_by_taxivaxi) as 'inv_total_room_price',SUM(tax_on_room) as 'inv_total_roomtax',SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' from hotel_invoice `i` where i.status ='$type'";

        if($type == '100')

        {

            $query = "select SUM(vendor_room_nights) as 'inv_vendor_room_nights',SUM(paid_by_taxivaxi) as 'inv_total_room_price',SUM(tax_on_room) as 'inv_total_roomtax',SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' from hotel_invoice `i` where i.status IN (1,2,3,6,7)";

        }

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'sum_amount' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addHotelBookingTrackingStatus()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $status_booking_id = $this->_request['status_booking_id'];

        $booking_status = $this->_request['booking_status'];

        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");

        $booking_status_id = mysqli_insert_id($this->db);

        if (!$booking_status_id) {

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db),

            );

            $this->response($this->json($response), 200);

        } else {

            $response = array(

                'success' => "1",

                'error' => 'Status Added Successfully',

            );

            $this->response($this->json($response), 200);

        }

    }

    private function addHotelBookingAssignTo()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $booking_status = $this->_request['booking_status'];

        $agent_id = $this->_request['agent_id'];

        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by,assigned_to,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");

        $booking_status_id = mysqli_insert_id($this->db);

        if ($agent_id) {

            mysqli_query($this->db, "UPDATE hotel_bookings set assigned_by = '$admin_id', assigned_to = '$agent_id'where id = '$booking_id'");

        }

        if (!$booking_status_id) {

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db),

            );

            $this->response($this->json($response), 200);

        } else {

            $response = array(

                'success' => "1",

                'error' => 'Status Added Successfully',

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getHotelBookingTrackingStatus()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {

            $type = 0;

        }

        $query = "select tbts.*,ta.username from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array(

                    'access_token' => $token_id,

                    'Trackings' => $result,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'No Result Found',

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getHotelBookingTrackingStatusByID()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $booking_id = $this->_request['booking_id'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {

            $type = 0;

        }

        $query = "select tbts.*,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id

        left join taxivaxi_admins `tb` ON tbts.assigned_by = tb.id

        left join taxivaxi_admins `tc` ON tbts.assigned_to = tc.id

        where tbts.booking_id = '$booking_id'";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array(

                    'access_token' => $token_id,

                    'Trackings' => $result,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => $query,

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function editHotelBookingPaymentRequest()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $id = $this->_request['id'];

        $requested_amount = $this->_request['requested_amount'];

        $requested_account_no = $this->_request['requested_account_no'];

        $requested_date_of_payment = $this->_request['requested_date_of_payment'];

        $agent_id = $this->_request['agent_id'];

        $amount_paid = $this->_request['amount_paid'];

        $payment_date = $this->_request['payment_date'];

        $response_comment = $this->_request['response_comment'];

        $request_comment = $this->_request['request_comment'];

        try {

            mysqli_query($this->db, "UPDATE hotel_payment_requests set requested_amount = '" . $requested_amount . "', requested_account_no = '" . $requested_account_no . "', requested_date_of_payment='" . $requested_date_of_payment . "', request_taxivaxi_user_id='" . $agent_id . "', amount_paid='" . $amount_paid . "', payment_date='" . $payment_date . "',response_comment='" . $response_comment . "', request_comment='" . $request_comment . "' where id = '$id'");

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Edit Request',NOW(),'Edit Payment Request','$admin_id')");

            if (mysqli_error($this->db)) {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

            $response = array('success' => "1", 'error' => '', 'Data' => 'Request Updated Success');

            $this->response($this->json($response), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function updatePaymentVoucherSlip()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $payment_voucher_id = $this->_request['payment_voucher_id'];

        $document = $this->_request['document'];

        try {

            $query = "UPDATE hotel_payment_requests SET voucher='" . $document . "' WHERE id='" . $payment_voucher_id . "'";

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_voucher_id','Voucher Update',NOW(),'Payment Voucher Update','$auth_id')");

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $operator_id = mysqli_insert_id($this->db);

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Voucher Updated Successfully!',

                    'Matrix_id' => $operator_id,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db),

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function spocExtenHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        $arrival_datetime = $this->_request['arrival_datetime'];

        $dep_datetime = $this->_request['dep_datetime'];

        $admin_id = $this->_request['admin_id'];

        $send_email = '1';

        $send_sms = '1';

        $sms_nodes = array();

        try {

            $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);

            if ($days > 15 && $admin_id == '1') {

                $response = array('success' => "0", 'error' => 'You cannot raise request for more than 15 Nights.');

                $this->response($this->json($response), 200);

            }

            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");

            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

            $has_auth_level = $rlt_auth_check['has_auth_level'];

            $booking_ststus = 1;

            if ($has_auth_level == '1') {

                $booking_ststus = 0;

            }

            $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no, b.admin_id from hotel_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $corporate_code = $rlt['corporate_code'];

            $reference_no = $rlt['reference_no'];

            $admin_id = $rlt['admin_id'];

            $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

            $reason_booking = "Extension of $reference_no";

            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,

                            booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name, is_extension)

                            SELECT room_type, room_type_2,from_city,city,city_id,

                            booking_date,'$arrival_datetime', '$dep_datetime', arrival_details, preferred_hotel,preferred_hotel_address, '$days', tr_no, contact_1, daily_breakfast,now(), now(),user_id,admin_id,group_id, subgroup_id, '$reason_booking', no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,'Booking Requested',$booking_ststus, 0,now(),assessment_city, billing_entity, is_tba_booking, 0, '$taxivaxi_admin_id', booking_email, zone_name, 1 FROM hotel_bookings WHERE id = '$booking_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $new_booking_id = mysqli_insert_id($this->db);

                $reference_no = "TV" . $corporate_code . "HTL" . $new_booking_id;

                $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";

                mysqli_query($this->db, $query);

                $query = "SELECT people_id from people_hotel_bookings WHERE booking_id = '$booking_id'";

                $sql_p = mysqli_query($this->db, $query);

                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {

                    $people_id = $rlt_p['people_id'];

                    mysqli_query($this->db, "INSERT INTO people_hotel_bookings(booking_id, people_id) VALUES ('$new_booking_id', '$people_id')");

                }

                $passenger_name_contact_no = '';

                $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");

                if(mysqli_num_rows($sql) > 0)

                {

                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                    {

                        $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";

                    }

                    $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

                    mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$new_booking_id'");

                }

                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from hotel_bookings `b`

				left join room_types `rt` on b.room_type = rt.id

				left join users `u` on b.user_id = u.id

				left join `groups` `g` on b.group_id = g.id

				left join group_authenticater `ga` on ga.id = g.authenticater_id

				left join subgroups `sg` on b.subgroup_id = sg.id

				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                left join admins `a` on a.id = b.admin_id

                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where b.id = '$booking_id'");

                $booking_details = array();

                if (mysqli_num_rows($sql) > 0) {

                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $oes = array();

                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                        $oes[] = $rlt2;

                    }

                } else {

                    $response = array('success' => "0", 'error' => "Booking Not Added");

                    $this->response($this->json($response), 200);

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);

                $ref_no = $booking_details['reference_no'];

                $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));

                //Communication to Spoc

                if ($send_email == '1') {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);

                        sendEmail($booking_details['email'], "$ref_no | New Hotel Booking", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            sendCotravCustomizeEmail($booking_details['email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                    }

                }

                //Email to Employee

                $sms_oe = '';

                foreach ($oes as $oe) {

                    if ($send_email == '1') 

                    {

                            if ($sms_sender_id == 'TXIVXI'){

                                $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);

                                if($oe['people_email'] != $booking_details['email'])

                                    sendEmail($oe['people_email'], "$ref_no | New Hotel Booking", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id);

                                $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);

                                if(empty($email_content_details['cc_emails'])){

                                    if($oe['people_email'] != $booking_details['email'])

                                        sendCotravCustomizeEmail($oe['people_email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                                }else{

                                    sendCotravCustomizeEmail($oe['people_email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                                }

                            }

                    }

                    //sms to employee

                    if ($send_sms == '1') {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Hotel Booking Created"; 

                            $placeholders = [

                                'name' => $oe['people_name'],

                                'reference_no' => $booking_details['reference_no'],

                                'area' => $booking_details['city'],

                                'checkedin_date' => $checkin_date,

                                'room_type' => $booking_details['room_type_name'],

                                'room_occupancy' => $booking_details['room_occupancy'],

                                'number' => $taxivaxi_support_numbers

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $oe['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        // else if ($sms_sender_id == 'COTRAV'){

                        //     $template_name = "booking_received"; 

                        //     $placeholders = [

                        //         'name' => $oe['people_name'],

                        //         'reference_no' => $booking_details['reference_no'],

                        //     ];

                        //     $sms_nodes[] = [

                        //         'template_name' => $template_name,

                        //         'contact_no' => $oe['people_contact'],

                        //         'placeholders' => $placeholders

                        //     ];

                        // }

                        // $sms_oe = "Dear " . $oe['people_name'] . ",\n\nYour Hotel Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $checkin_date . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                        // sendESMS($oe['people_contact'], $sms_oe);

                    }

                }

                //Communication to Approvers

                $sms_approver = '';

                if ($has_auth_level == '1') {

                    if ($send_email == '1') {

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                            sendEmail($booking_details['approver2_email'], "$ref_no | Hotel Booking Need Approval", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                            $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                            sendEmail($booking_details['approver1_email'], "$ref_no | Hotel Booking Need Approval", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id);

                            $mail_body = cthotelBookingCreatedToApprover($booking_details, $oes,$email_content_details);

                            sendCotravCustomizeEmail($booking_details['approver2_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                            if($booking_details['approver2_email'] != $booking_details['approver1_email'])

                                $mail_body = cthotelBookingCreatedToApprover($booking_details, $oes,$email_content_details);

                                sendCotravCustomizeEmail($booking_details['approver1_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                        }

                    }

                    // foreach ($oes as $oe) {

                    //     if ($sms_sender_id == 'COTRAV'){

                    //         $template_name = "booking_pending_for_approval"; 

                    //         $placeholders = [

                    //             'name' => $oe['people_name'],

                    //             'reference_no' => $booking_details['reference_no'],

                    //         ];

                    //         $sms_nodes[] = [

                    //             'template_name' => $template_name,

                    //             'contact_no' => $oe['people_contact'],

                    //             'placeholders' => $placeholders

                    //         ];

                    //     }

                    // }

                    if ($send_sms == '1') {

                        // if ($sms_sender_id == 'COTRAV'){

                        //     $template_name = "booking_pending_for_approval"; 

                        //     $placeholders = [

                        //         'name' => $booking_details['user_name'],

                        //         'reference_no' => $booking_details['reference_no'],

                        //     ];

                        //     $sms_nodes[] = [

                        //         'template_name' => $template_name,

                        //         'contact_no' => $booking_details['user_contact'],

                        //         'placeholders' => $placeholders

                        //     ];

                        // } 

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Hotel Booking For Approval"; 

                            $placeholders = [

                                'name' => $booking_details['approver2_name'],

                                'user_name' => $booking_details['user_name'],

                                'reference_no' => $ref_no,

                                'area_type' => $booking_details['city'],

                                'area_name' => '',

                                'checkedin_date' => $checkin_date,

                                'room_type' => $booking_details['room_type_name'],

                                'room_occupancy' => $booking_details['room_occupancy'],

                                'number' => $taxivaxi_support_numbers

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $booking_details['approver2_contact'],

                                'placeholders' => $placeholders

                            ];

                        }else if ($sms_sender_id == 'COTRAV'){

                            $template_name = "booking_to_be_approved"; 

                            $placeholders = [

                                'name' => $booking_details['approver2_name'],

                                'reference_no' => $ref_no,

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $booking_details['approver2_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        // $sms_approver = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have got a hotel booking from " . $booking_details['user_name'] . ". Please make the appropriate action.\n\nID: " . $ref_no . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $checkin_date . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    }

                }

                //sms to approver 2

                //sms to spoc

                if ($send_sms == '1') {

                    if ($sms_sender_id == 'TXIVXI'){

                        $template_name = "Hotel Booking Created"; 

                        $placeholders = [

                            'name' => $booking_details['user_name'],

                            'reference_no' => $booking_details['reference_no'],

                            'area' => $booking_details['city'],

                            'checkedin_date' => $checkin_date,

                            'room_type' => $booking_details['room_type_name'],

                            'room_occupancy' => $booking_details['room_occupancy'],

                            'number' => $taxivaxi_support_numbers

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details['user_contact'],

                            'placeholders' => $placeholders

                        ];

                    } 

                    // else if ($sms_sender_id == 'COTRAV'){

                    //     if ($has_auth_level == '0') {

                    //         $template_name = "booking_received"; 

                    //         $placeholders = [

                    //             'name' => $booking_details['user_name'],

                    //             'reference_no' => $booking_details['reference_no'],

                    //         ];

                    //         $sms_nodes[] = [

                    //             'template_name' => $template_name,

                    //             'contact_no' => $booking_details['user_contact'],

                    //             'placeholders' => $placeholders

                    //         ];

                    //     }

                    // }  

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $message = "Booking Extended Successfully - $reference_no";

                $result = array('access_token' => $token_id, 'message' => $message);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function allPendingPaymentBookings()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            if ($type == '1') { // 3 Days or Less than 3 days

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi,h.beneficiary_name, h.upi_qr_code, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE hb.is_payment_complete=0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and

                    hb.dep_datetime between (CURDATE() - INTERVAL 8 DAY) AND (CURDATE() + INTERVAL 4 DAY)

                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";

            } 

            else if ($type == '2') { //More than 3 Days

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi,h.beneficiary_name, h.upi_qr_code, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE hb.is_payment_complete=0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and hb.dep_datetime > (CURDATE() + INTERVAL 4 DAY)

                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime LIMIT 1000";

            } 

            else if ($type == '4') { //Payments Raised | Pending Budget Approval

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE r.payment_status IN (1,2) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_budget_approved != 3 and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            } else if ($type == '5') { //Pending Account Verification

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE r.payment_status = 3 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'

                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";

            } 

            else if ($type == '6') { //Verification Done/Pending Paymnet

                $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,r.accept_request,r.accepted_by,r.accepted_date,ta.username
                ,al.action_date AS approved_action_date,al.username AS approved_action_by

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id
                    
                    left join taxivaxi_admins `ta` on r.accepted_by = ta.id
                    
                    LEFT JOIN (
                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username
                        FROM hotel_payment_request_action_logs hpral
                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id
                        WHERE hpral.action = 'Approved Payment'
                        GROUP BY hpral.request_id
                    ) AS al ON al.request_id = r.id

                    WHERE r.payment_status IN (3,4) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'

                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            } 

            else if ($type == '7') { //Payment Partially Completed

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id
                    
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id

                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0' AND hb.is_payment_complete = '0'

                    and hb.dep_datetime between CURDATE() AND (CURDATE() + INTERVAL 7 DAY)

                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            } else if ($type == '8') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_status,

                    MAX(hpr.payment_date) AS last_payment_date

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    WHERE hi.is_vendor_gst_applicable = 1 AND (hi.is_vendor_gst_paid = 0 OR hi.is_vender_gst_verified = 2)

                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime 

                    LIMIT 1000";

            } 

            else if ($type == '9') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_status,

                    MAX(hpr.payment_date) AS last_payment_date

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1

                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime 

                    LIMIT 1000";

            } 

            else if ($type == '10') { //Payment Fully Completed

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id
                    
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id

                    WHERE hb.is_payment_complete = '1' AND hb.is_prepaid_booking = '0'

                    and hb.dep_datetime between CURDATE() AND (CURDATE() + INTERVAL 7 DAY)

                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            }

            else if ($type == '11') { //verify

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_status,

                    MAX(hpr.payment_date) AS last_payment_date

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0

                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime 

                    LIMIT 1000";

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    $booking_id = $rlt['id'];

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised` FROM hotel_payment_requests WHERE booking_id='$booking_id' AND is_budget_approved != 3");

                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        if ($payment_details['amount_paid']) {

                            $rlt['amount_paid'] = $payment_details['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        if ($payment_details['total_amount_raised']) {

                            $rlt['total_amount_raised'] = $payment_details['total_amount_raised'];

                        } else {

                            $rlt['total_amount_raised'] = 0;

                        }

                        if (!$rlt['request_type']) {

                            $rlt['request_type'] = 'Not Urgent';

                        }

                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, pr.requested_date_of_payment,pr.requested_account_no, pr.payment_status, pr.is_budget_approved, pr.payment_reject_reason FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' order by pr.requested_at desc LIMIT 1");

                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $payment_status = $payment_details['payment_status'];

                        $is_budget_approved = $payment_details['is_budget_approved'];

                        $payment_reject_reason = $payment_details['payment_reject_reason'];

                        $is_previous_payment_rejected = '0';

                        if ($payment_status == 1 or $payment_status == 2) {

                            $payment_status = 'Payments Raised | Pending Budget Approval';

                            if($is_budget_approved == '3')  //If Payment Request Was Rejected

                            {

                                $payment_status = "Payments Request Rejected ($payment_reject_reason)";

                                $is_previous_payment_rejected = '1';

                            }

                        } elseif ($payment_status == 3 or $payment_status == 4) {

                            $payment_status = 'Budget Approved | Pending Payment';

                        } elseif ($payment_status == 5) {

                            $payment_status = 'Completed';

                        } else {

                            $payment_status = 'Payment Not Raised';

                        }

                        $rlt['last_payment_status'] = $payment_status;

                        $rlt['is_previous_payment_rejected'] = $is_previous_payment_rejected;

                        $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];

                        $rlt['requested_by'] = $payment_details['requested_by'];

                        $rlt['requested_account_no'] = $payment_details['requested_account_no'];

                    }

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function verifyMultipleInvoicePayment()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $bookings = $this->_request['bookings'];

        $status = 1;

        $action = '';

        if ($type == "4" || $type == 4 || $type == "5" || $type == 5) {

            $status = 4;

            $action = 'Approved Payment';

        }

        /* else if ($type == "5" || $type == 5){

        $status = 4;

        $action = 'Bank Details Verified';

        } */

        try {

            $idsss = explode(",", $bookings);

            foreach ($idsss as $id) {

                $id = trim($id);

                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";

                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {

                    $query_paid2 = "UPDATE hotel_payment_requests SET payment_status = $status WHERE id=" . $id;

                    mysqli_query($this->db, $query_paid2);

                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'','$auth_id')");

                }

            }

            $success = array(

                'success' => "1",

                'message' => "Multiple Invoice Verified Successully",

                'error' => '',

            );

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function rejectMultipleHotelPaymentRequests()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $request_ids = $this->_request['request_ids'];

        $action = 'Payment Rejected';

        $reject_reason = $this->_request['reject_reason'];

        try {

            $idsss = explode(",", $request_ids);

            foreach ($idsss as $id) {

                $id = trim($id);

                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";

                $sql = mysqli_query($this->db, $query);

                if (mysqli_num_rows($sql) > 0) {

                    $query_paid2 = "UPDATE hotel_payment_requests SET is_budget_approved = 3, payment_reject_reason = '$reject_reason' WHERE id=" . $id;

                    mysqli_query($this->db, $query_paid2);

                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,`action`,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'$reject_reason','$auth_id')");

                }

            }

            $success = array(

                'success' => "1",

                'message' => "Multiple Invoice Rejected Successully",

                'error' => '',

            );

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function bookingPaymentRequestsById()

    {

        $token_id = $this->_request['access_token'];

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $query = "SELECT h.*, u.username, ht.hotel_name, ht.upi_qr_code FROM hotel_payment_requests `h` left join taxivaxi_admins `u` on h.request_taxivaxi_user_id=u.id LEFT JOIN hotels `ht` on ht.id=h.hotel_id WHERE h.id='$booking_id'";

            $sql = mysqli_query($this->db, $query);

            $result = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $result[] = $rlt;

            }

            $result = array('access_token' => $token_id, 'Payments' => $result);

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function addGstDetailsInvoicePayment()

    {

        $token_id = $this->_request['access_token'];

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $comment = $this->_request['vendor_gst_paid'];

        $vendor_gst_bill_voucher = $this->_request['vendor_gst_bill_voucher'];

        $gst_voucher_unique_id = $this->_request['gst_voucher_unique_id'];

        $updateFields = "is_vender_gst_verified=0, comment='$comment', is_vendor_gst_paid=1,vendor_gst_paid_date=now()";

        if (!empty($vendor_gst_bill_voucher)) {

            $updateFields .= ", vendor_gst_bill_voucher='$vendor_gst_bill_voucher'";

        }

        try {

            if($gst_voucher_unique_id){

            $sql = mysqli_query($this->db, "SELECT id from hotel_invoice where gst_details_unique_id='$gst_voucher_unique_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {   

                    $invoice_id=$rlt['id'];

                    mysqli_query($this->db,"UPDATE hotel_invoice SET $updateFields WHERE id= '$invoice_id'");

                }

            }

            }else{

            $invoice_ids = $invoice_id;

            $invoice_id_string = implode(',', $invoice_ids); 

            $invoice_id_array = explode(',', $invoice_id_string); 

            $gstUniqueId="TVGST".$invoice_id_array[0];

            foreach($invoice_id_array as $invoice_id){

                mysqli_query($this->db,"UPDATE hotel_invoice SET $updateFields WHERE id= '$invoice_id'");

                mysqli_query($this->db,"UPDATE hotel_invoice SET gst_details_unique_id='$gstUniqueId' WHERE id= '$invoice_id'");

            }

            }

            $result = array('access_token' => $token_id, 'message' => "GST Invoice Uploaded Successfully.");

            $success = array('success' => "1", "error" => $query, "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function updategstPaymentVoucherSlip()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $vendor_gst_bill_voucher = $this->_request['vendor_gst_bill_voucher'];

        try {

            $query = "UPDATE hotel_invoice SET vendor_gst_bill_voucher='$vendor_gst_bill_voucher' WHERE id='$invoice_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $operator_id = mysqli_insert_id($this->db);

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Voucher Updated Successfully!',

                    'Matrix_id' => $operator_id,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db),

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getVendorPaymentRequestActionLogs()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['payment_voucher_id'];

        $query = "SELECT bbal.*,DATE_FORMAT(bbal.created, '%d-%m-%Y %H:%i') as action_date, (SELECT ca.username FROM taxivaxi_admins ca WHERE ca.id = bbal.user_id) AS employee_name FROM hotel_payment_request_action_logs bbal WHERE bbal.request_id = '$type'";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                    // $result[] = $rlt;

                }

                $result = array(

                    'access_token' => $token_id,

                    'Logs' => $result,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'No Result Found',

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    public function assignHotel()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $hotel_id = $this->_request['hotel_id'];

        $instruction_to_hotel = $this->_request['instruction_to_hotel'];

        $sqlo = mysqli_query($this->db, "SELECT * from hotels where id = '$hotel_id'");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $name = mysqli_escape_string($this->db, $resulto['hotel_name']);

        $email = $resulto['hotel_email'];

        $contact_no = $resulto['hotel_contact'];

        //Do Not Allow Reassign if the booking has been assigned

        if($auth_id != '8' && $auth_id != '6')

        {

            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");

            if (mysqli_num_rows($sqlpaymentraised) > 0) {

                $response = array('success' => "0", 'message' => 'Hotel cannot be reassigned.','error' => 'Hotel cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');

                $this->response($this->json($response), 200);

            }

        }

        $sqlo = mysqli_query($this->db, "SELECT * from hotel_contacts where hotel_id = '$hotel_id'");

        if (mysqli_num_rows($sqlo) > 0) {

            $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

            if ($resulto['email']) {

                $email .= "," . $resulto['email'];

            }

        }

        mysqli_query($this->db, "UPDATE hotel_bookings SET hotel_id='$hotel_id', hotel_name = '$name',hotel_email = '$email',hotel_contact = '$contact_no', instruction_to_hotel = '$instruction_to_hotel' where id = '$booking_id'");

        $sqll = mysqli_query($this->db, "SELECT b.*, c.name `city`, g.group_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

			from hotel_bookings `b`

			left join `groups` `g` on b.group_id = g.id

			left join cities `c` on b.city_id = c.id

            left join admins `a` on b.admin_id = a.id

			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

			where b.id = '$booking_id'");

        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

        $r_no = $resultl['reference_no'];

        $sms_sender_id = $resultl['sms_sender_id'];

        $is_whatsapp_sent = $resultl['is_whatsapp_sent'];

        $is_sms_sent = $resultl['is_sms_sent'];

        $admin_id = $resultl['admin_id'];

        // Generete common varialble for email

        // $pickup_datetime = date();

        $city_id = $resultl['city_id'];

        $booking_ref_no = $resultl['reference_no'];

        $booking_details['booking_id'] = $resultl['reference_no'];

        $booking_details['city'] = $resultl['city'];

        $booking_details['arrival_datetime'] = date("d M Y - h:i a", strtotime($resultl['arrival_datetime']));

        $booking_details['nearby_location'] = $resultl['nearby_location'];

        $booking_details['instruction_to_hotel'] = $resultl['instruction_to_hotel'];

        // Assign Booking to reflect on Operator Portal (Will be replaced with external API)

        mysqli_query($this->db, "UPDATE hotel_bookings set hotel_id = '$hotel_id', WHERE booking_id = '$booking_id'");

        // Generate employee details for email

        $sqlt = mysqli_query($this->db, "SELECT

			p.people_cid, p.people_name, p.people_email, p.people_contact

			from people_hotel_bookings `pb`

			left join people `p` on pb.people_id = p.id

			where pb.booking_id = '$booking_id'");

        $employee_details = '';

        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

            $e_id = $resultt['people_cid'];

            $n = $resultt['people_name'];

            $c = $resultt['people_contact'];

            $e = $resultt['people_email'];

            $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

        }

        // Communication to Operator

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = bookingDetailsToOperator($booking_details, $employee_details);

            sendEmail($email, "TaxiVaxi Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>");

        }

        // else if ($sms_sender_id == 'COTRAV'){

            // $email_content_details = $this->getEmailContentData($admin_id);

        //     $mail_body = ctbookingDetailsToOperator($booking_details, $employee_details,$email_content_details);

        //     sendCotravEmail($email, "Cotrav Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]", $mail_body);

        // }

        // sms to operator

        $sqlt = mysqli_query($this->db, "SELECT

			p.people_cid, p.people_name, p.people_email, p.people_contact

			from people_hotel_bookings `pb`

			left join people `p` on pb.people_id = p.id

			where pb.booking_id = '$booking_id' LIMIT 1");

        $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

        // Send Response

        $result = array(

            'access_token' => $token_id,

            'Message' => 'Details Sent Successfully',

            "sql_result" => $resulttmp,

        );

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => $result,

        );

        $this->response($this->json($success), 200);

    }

    private function sendErrorResponse($error_msg)

    {

        $response = array('success' => "0", 'error' => $error_msg);

        $this->response($this->json($response), 200);

    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)

    {

        if ($resultArrLabel != '') {

            $result = array('access_token' => $access_token, "$resultArrLabel" => $resultArr, 'message' => $success_msg);

        } else {

            $result = array('access_token' => $access_token, 'message' => $success_msg);

        }

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }

    public function getRoomCategory()

    {

        $token_id = $this->_request['access_token'];

        try {

            $query = mysqli_query($this->db, "select * from hotel_room_category");

            while ($rlt = mysqli_fetch_array($query, MYSQLI_ASSOC)) {

                $rltt[] = $rlt;

            }

            $result = array('message' => "record Fetch Successfully", 'data' => $rltt);

            $success = array('success' => "1", "error" => 0, "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function addHotelRoomDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $pricing_type = $this->_request['pricing_type'];

        $categoryId = $this->_request['room_type_ids'];

        $hotel_id = $this->_request['hotel_id'];

        $no_of_rooms = $this->_request['no_of_rooms'];

        $capacity = $this->_request['capacity'];

        $price = $this->_request['expected_price'];

        $effective_from = $this->_request['effective_from'];

        $effective_till = $this->_request['effective_till'];

        try {

            $sql = mysqli_query($this->db, "select * from hotel_room_pricing_details where hotel_id='$hotel_id' and category_id='$categoryId'");

            if (mysqli_num_rows($sql) > 0) {

                mysqli_query($this->db, "UPDATE hotel_room_pricing_details SET pricing_type='$pricing_type',capacity='$capacity',no_of_rooms='$no_of_rooms',price='$price',effective_from='$effective_from',effective_till='$effective_till' where hotel_id='$hotel_id' and category_id='$categoryId'");

            } else {

                mysqli_query($this->db, "INSERT INTO hotel_room_pricing_details (hotel_id, pricing_type, category_id, capacity,no_of_rooms,price,effective_from,effective_till,added_by) VALUES ('$hotel_id','$pricing_type','$categoryId','$capacity','$no_of_rooms','$price', '$effective_from' ,'$effective_till','$auth_id')");

                if (mysqli_error($this->db)) {

                    $this->response($this->json(array('success' => "0", "error" => 1, "message" => mysqli_error($this->db))), 200);

                }

            }

            $success = array('success' => "1", "error" => 0, "message" => "Room Details Added Successfully");

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "1", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function editHotelRoomDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $room_id = $this->_request['room_id'];

        $pricing_type = $this->_request['pricing_type'];

        $categoryId = $this->_request['room_type_ids'];

        $hotel_id = $this->_request['hotel_id'];

        $no_of_rooms = $this->_request['no_of_rooms'];

        $capacity = $this->_request['capacity'];

        $price = $this->_request['expected_price'];

        $effective_from = $this->_request['effective_from'];

        $effective_till = $this->_request['effective_till'];

        try {

                mysqli_query($this->db, "UPDATE hotel_room_pricing_details SET pricing_type='$pricing_type',capacity='$capacity',no_of_rooms='$no_of_rooms',price='$price',effective_from='$effective_from',effective_till='$effective_till' where id=$room_id");

                if (mysqli_error($this->db)) {

                    $this->response($this->json(array('success' => "0", "error" => 1, "message" => mysqli_error($this->db))), 200);

                }

            $success = array('success' => "1", "error" => 0, "message" => "Room Details Edited Successfully");

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "1", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function getHotelAnalyticsDetails() {

        try {

            $token_id = $this->_request['access_token'];

            $city_ids = $this->_request['city_id'];

            $city_id_strings = !empty($city_ids) ? implode(',', $city_ids) : '';

            $query = "SELECT h.id, h.hotel_name, hb.days AS `total_nights`, hi.paid_by_taxivaxi AS `paid_by_taxivaxi`, hi.total_ex_tax AS `paid_by_client`, c.name AS `city_name`, hi.vendor_room_nights, hi.is_vendor_gst_applicable

                      FROM hotel_bookings `hb` 

                      INNER JOIN hotels `h` ON hb.hotel_id = h.id 

                      INNER JOIN cities `c` ON h.city_id = c.id

                      INNER JOIN hotel_invoice `hi` ON hb.id = hi.booking_id 

                      WHERE hb.booking_date >= '2023-04-01'";

            if (!empty($city_id_strings)) {

                $query .= " AND h.city_id IN ($city_id_strings)";

            }

            $sql = mysqli_query($this->db, $query);

            $hotel_data = [];

            if (mysqli_num_rows($sql) > 0) {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $hotel_name = $rlt['hotel_name'];

                    $vendor_price = $rlt['paid_by_taxivaxi'];

                    $vendor_room_nights = $rlt['vendor_room_nights'];

                    $client_room_nights = $rlt['total_nights'];

                    $client_price = $rlt['paid_by_client'];

                    $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];

                    $vendor_price_ex_tax = $this->calculateVendorPriceExTax($vendor_price, $vendor_room_nights, $is_vendor_gst_applicable);

                    if (!isset($hotel_data[$hotel_name])) {

                        $hotel_data[$hotel_name] = [

                            'total_bookings' => 0,

                            'total_nights' => 0,

                            'paid_by_taxivaxi' => 0,

                            'paid_by_client' => 0,

                            'vendor_room_nights' => 0,

                            'client_room_nights' => 0,

                            'single_room_price' => 0,

                            'double_room_price' => 0,

                            'id' => $rlt['id'],

                            'city_name' => $rlt['city_name'],

                        ];

                    }

                    // Update hotel data

                    $hotel_data[$hotel_name]['total_bookings'] += 1;

                    $hotel_data[$hotel_name]['total_nights'] += $client_room_nights;

                    $hotel_data[$hotel_name]['paid_by_taxivaxi'] += $vendor_price_ex_tax;

                    $hotel_data[$hotel_name]['paid_by_client'] += $client_price;

                    $hotel_data[$hotel_name]['vendor_room_nights'] += $vendor_room_nights;

                    $hotel_data[$hotel_name]['client_room_nights'] += $client_room_nights;

                    // Fetch room prices

                    $this->updateRoomPrices($hotel_data[$hotel_name], $rlt['id']);

                }

            }

            // final result

            $result = $this->prepareFinalResult($hotel_data);

            $success = [ 'success' => "1", 'error' => 0,  'message' => "Data fetched successfully", 'data' => $result  ];

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = ['success' => "0", 'error' => $e->getMessage()];

            $this->response($this->json($response), 200);

        }

    }

    private function calculateVendorPriceExTax($vendor_price, $vendor_room_nights, $is_vendor_gst_applicable) {

        $vendor_price_ex_tax = $vendor_price;

        if ($is_vendor_gst_applicable == '1') {

            $vendor_price_ex_tax = $vendor_price / 1.12; // 12% GST

            $vendor_per_night_price = $vendor_price / $vendor_room_nights;

            if ($vendor_per_night_price >= 8850) {

                $vendor_price_ex_tax = $vendor_price / 1.18; // 18% GST for higher prices

            }

        }

        return $vendor_price_ex_tax;

    }

    private function updateRoomPrices(&$hotel_data, $hotel_id) {

        $sqlt = mysqli_query($this->db, "SELECT MAX(CASE WHEN hr.room_occupancy = 'Single' THEN hr.per_night_price END) AS `single_room_price`, MAX(CASE WHEN hr.room_occupancy = 'Double' THEN hr.per_night_price END) AS `double_room_price` 

                                      FROM hotels `h` 

                                      LEFT JOIN hotel_rates `hr` ON h.id = hr.hotel_id 

                                      WHERE h.id = '$hotel_id'");

        if (mysqli_num_rows($sqlt) > 0) {

            $rlt1 = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

            $hotel_data['single_room_price'] = $rlt1['single_room_price'];

            $hotel_data['double_room_price'] = $rlt1['double_room_price'];

        }

    }

    private function prepareFinalResult($hotel_data) {

        $result = [];

        foreach ($hotel_data as $hotel_name => $data) {

            $data['paid_by_taxivaxi'] = number_format((float)$data['paid_by_taxivaxi'], 2, '.', '');

            $data['paid_by_client'] = number_format((float)$data['paid_by_client'], 2, '.', '');

            $data['avg_per_night_price'] = number_format(($data['paid_by_client'] / $data['total_nights']), 2, '.', '');

            $result[] = array_merge(['hotel_name' => $hotel_name], $data);

        }

        return $result;

    }

    public function downloadHotelsRepots(){

        try{

            $token_id = $this->_request['access_token'];

            $filter_by = $this->_request['filter_by']; //  0-Hotel, 1-city, 2-company

            $hotel_id = $this->_request['hotel_id'];

            $city_id = $this->_request['city_id'];

            $company_id = $this->_request['company_id'];

            $from_date = $this->_request['from_date'];

            $to_date = $this->_request['to_date'];

            $sql="SELECT h.hotel_name,hb.days `total_nights`, hi.paid_by_taxivaxi `paid_by_taxivaxi`,hi.total_ex_tax `paid_by_client`,c.name `city_name`,

            hi.vendor_room_nights, hi.is_vendor_gst_applicable from hotel_bookings `hb` 

            INNER JOIN hotels `h` ON hb.hotel_id=h.id 

            LEFT JOIN cities `c` ON h.city_id=c.id 

            INNER JOIN hotel_invoice `hi` ON hb.id=hi.booking_id where hb.booking_date >= '$from_date' AND hb.booking_date <= '$to_date'";

            if($filter_by == 0){

                if(!empty($hotel_id)){

                    $sql.=" AND hb.hotel_id=$hotel_id"; 

                }else{

                    $sql.=" AND 1=1";  

                }

            }else if($filter_by == 1){

                if(!empty($city_id)){ 

                    $sql.=" AND h.city_id=$city_id";  

                } else {

                    $sql.=" AND 1=1"; 

                }

            }else if($filter_by == 2){

                if(!empty($company_id)){ 

                    $sql.=" AND hb.admin_id=$company_id";

                } else{

                    $sql.=" AND 1=1"; 

                }

            }

            $query = mysqli_query($this->db, $sql);

            $hotel_data = [];

            if(mysqli_num_rows($query)){

                while($rlt=mysqli_fetch_array($query,MYSQLI_ASSOC)){

                    $hotel_name = $rlt['hotel_name'];

                    $vendor_price = $rlt['paid_by_taxivaxi'];

                    $vendor_room_nights = $rlt['vendor_room_nights'];

                    $client_room_nights = $rlt['total_nights']; // Using days as client room nights

                    $client_price = $rlt['paid_by_client'];

                    $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];

                    $vendor_per_night_price = $vendor_price / $vendor_room_nights;

                    $vendor_price_ex_tax = $vendor_price;

                    if ($is_vendor_gst_applicable == '1') {

                        $vendor_price_ex_tax = $vendor_price / 1.12;  // 12% GST

                        if ($vendor_per_night_price >= 8850) {

                            $vendor_price_ex_tax = $vendor_price / 1.18;  // 18% GST for higher prices

                        }

                    }

                    $margin = (($client_price - $vendor_price_ex_tax) / $client_price) * 100;

                    if (!isset($hotel_data[$hotel_name])) {

                        $hotel_data[$hotel_name] = [

                            'total_bookings' => 0,

                            'total_nights' => 0,

                            'paid_by_taxivaxi' => 0,

                            'paid_by_client' => 0,

                            'vendor_room_nights' => 0,

                            'client_room_nights' => 0,

                        ];

                    }

                    $hotel_data[$hotel_name]['total_bookings'] += 1;

                    $hotel_data[$hotel_name]['total_nights'] += $rlt['total_nights'];;

                    $hotel_data[$hotel_name]['paid_by_taxivaxi'] += $vendor_price_ex_tax;

                    $hotel_data[$hotel_name]['paid_by_client'] += $client_price;

                    // $hotel_data[$hotel_name]['vendor_room_nights'] += $vendor_room_nights;

                    // $hotel_data[$hotel_name]['client_room_nights'] += $client_room_nights;

                }

                $result = [];

                foreach ($hotel_data as $hotel_name => $data) {

                    $data['paid_by_taxivaxi'] = number_format((float)$data['paid_by_taxivaxi'], 2, '.', '');

                    $data['paid_by_client'] = number_format((float)$data['paid_by_client'], 2, '.', '');

                    $data['avg_per_night_price'] = number_format(($data['paid_by_client']/$data['total_nights']),2, '.', '');

                    $result[] = array_merge(['hotel_name' => $hotel_name], $data);

                }

            }

            $success = array('success' => "1", "error" => 0, "message" =>  $hotel_id  ,'data'=>$result);

            $this->response($this->json($success), 200);

            } catch (Exception $e) {

                $response = array('success' => "0", 'error' => $e->getMessage());

                $this->response($this->json($response), 200);

            }

    }

    public function getPricingDetails(){

        try{

            $hotel_id=$this->_request['hotel_id'];

            // $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price from hotel_rates where hotel_id = '$hotel_id'");

            $sql2 = mysqli_query($this->db, "SELECT hrd.*,hrc.category from hotel_room_pricing_details `hrd` left JOIN hotel_room_category `hrc` ON hrc.id=hrd.category_id WHERE hrd.hotel_id = '$hotel_id'");

            $result=array();

            if(mysqli_num_rows($sql2)>0){

                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                        $rlt['category'] = $rlt2['category'];

                        $rlt['price'] = $rlt2['price'];

                        $result[]=$rlt;

                }

                $result = array('access_token' => $token_id, 'hotel_price' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        }catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function assignHotelForBooking()

    {

        try{

            $token_id = $this->_request['access_token'];

            $admin = $this->checkTaxivaxiAdmin($token_id);

            $booking_id = $this->_request['booking_id'];

            $hotel_id = $this->_request['hotel_id'];

            $payment_mode = $this->_request['payment_mode'];

            $room_type = $this->_request['room_type'];

            $cc_email = $this->_request['cc_email'];

            $comment = $this->_request['comment'];

            $query = "SELECT b.reference_no,b.arrival_datetime,b.dep_datetime,b.days,ssi.sender_id `sms_sender_id` from hotel_bookings `b`

            left join admins `a` on a.id = b.admin_id

            inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";

            $query1 = "SELECT hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code 

            from  hotel_billing_entities `hbe` where hbe.hotel_id=$hotel_id";

            $sql=mysqli_query($this->db,$query);

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result['reference_no']=$rlt['reference_no'];

                $result['checkin_date']=$rlt['arrival_datetime'];

                $result['checkout_date']=$rlt['dep_datetime'];

                $result['no_of_nights']=$rlt['days'];

                $sms_sender_id=$rlt['sms_sender_id'];

                $admin_id=$rlt['admin_id'];

            }

            $sql1=mysqli_query($this->db,$query1);

            if (mysqli_num_rows($sql1) > 0) {

                $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);

                if(empty($rlt['beneficiary_name'])){ 

                    $result['beneficiary_name'] = 'NA';

                } else { 

                    $result['beneficiary_name'] = $rlt['beneficiary_name'];

                }

                if(empty($rlt['beneficiary_account_no'])){ 

                    $result['beneficiary_account_no'] = 'NA';

                } else { 

                    $result['beneficiary_account_no'] = $rlt['beneficiary_account_no'];

                }

                if(empty($rlt['bank_name'])){ 

                    $result['bank_name'] = 'NA';

                } else { 

                    $result['bank_name'] = $rlt['bank_name'];

                }

                if(empty($rlt['ifsc_code'])){ 

                    $result['ifsc_code'] = 'NA';

                } else { 

                    $result['ifsc_code'] = $rlt['ifsc_code'];

                }

                if(empty($rlt['upi_id'])){ 

                    $result['upi_id'] = 'NA';

                } else { 

                    $result['upi_id'] = $rlt['upi_id'];

                }

            }

            $result['payment_mode'] = $payment_mode;

            $result['room_type'] = $room_type;

            $result['cc_email'] = $cc_email;

            $result['comment'] = $comment;

            $cc_emails = explode(',', $cc_email);

            $query2 = mysqli_query($this->db,"SELECT hotel_contact,hotel_email,hotel_name from  hotels where id=$hotel_id");

            $rltt = mysqli_fetch_array($query2, MYSQLI_ASSOC);

            $hotel_email=$rltt['hotel_email'];

            $hotel_name=$rltt['hotel_name'];

            if ($sms_sender_id == 'TXIVXI'){

                $mail_body = assignHotelMailToHotel($result);

                //sendEmail($hotel_email, "TaxiVaxi Booking | [" . $result['reference_no'] . "]", $mail_body, "TaxiVaxi Corporate<hotel@taxivaxi.com>",$cc_emails);

            }else if ($sms_sender_id == 'COTRAV'){

                $email_content_details = $this->getEmailContentData($admin_id);

                $mail_body = cassignHotelMailToHotel($result,$email_content_details);

                //sendCotravEmail($hotel_email, "Cotrav Booking | [" . $result['reference_no'] . "]", $mail_body, "Cotrav<bookings@cotrav.co>",$cc_emails);

            }

            if ($sms_sender_id == 'COTRAV'){

                $refno =$result['reference_no'] ;

                $number =TAXIVAXI_HOTEL_NUMBER;

                $dynamicData = [$refno,$number];

                //sendCheerioWhatsTXIVXIappMessageWithoutHeader($rltt['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);

            }

            mysqli_query($this->db,"UPDATE hotel_bookings SET hotel_assign_status = 1,payment_mode='$payment_mode',hotel_comment='$comment' where id=$booking_id");

            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,

            comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$admin','$hotel_name',

            '$room_type','','','', '', '','$comment')");

            $success = array('success' => "1", "error" => 0, "message" => "Email send to hotel Successfully" ,'data'=> array());

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function getRoomCategoryId($room_type){

        $sql = mysqli_query($this->db, "select * from hotel_room_category where category='$room_type'");

        if (mysqli_num_rows($sql) > 0) {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $categoryId = $rlt['id'];

            }

        } else {

            mysqli_query($this->db, "INSERT INTO hotel_room_category(category) VALUES ('$room_type')");

            $categoryId = mysqli_insert_id($this->db);

        }

        return $categoryId;

    }

    private function json($data)

    {

        if (is_array($data)) {

            return json_encode($data);

        }

    }

    private function getEmailContentData($admin_id){

        $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 

        where admin_email_customize.admin_id = '$admin_id'");

        if (mysqli_num_rows($email_content) > 0) {

            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);

        }else{

            $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 

        where admin_email_customize.admin_id = 0");

            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);

        }

        return $email_content_details;

    }

    private function addHotelFeedbackBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $rating = $this->_request['rating'];

        $issue_type = $this->_request['issue_type'];

        $issue_detail = $this->_request['issue_detail'];

        $comment = $this->_request['comment'];

        $user_id = $this->_request['user_id'];

        $user_type = $this->_request['user_type'];

        try{

            mysqli_query($this->db, "INSERT INTO hotel_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");

            if (!mysqli_error($this->db)) {

                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");

                $this->response($this->json($success), 200);

            }else{

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function uploadhotelbookingemail()

    {

        $booking_id = $this->_request['booking_id'];

        $booking_email = $this->_request['booking_email'];

        mysqli_query($this->db, "UPDATE hotel_bookings set booking_email = '$booking_email' where id = '$booking_id'");

        if (!mysqli_error($this->db)) {

            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, booking_email) VALUES ('$booking_id','$booking_email')");

            $result = array('access_token' => $token_id, 'message' => 'Booking Eamil Upload Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

    }

    private function allHotelGstBackup()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $search_gst_date = $this->_request['search_gst_date'];

        $hotel_name = $this->_request['hotel_name'];

        $filter_by = $this->_request['filter_by'];

        list($from_date, $to_date) = explode(' - ', $search_gst_date);

        $selected_year = $this->_request['selected_year']; // e.g., "2024-2025"

        list($start_year, $end_year) = explode('-', $selected_year);

        $start_date = $start_year . '-04-01';

        $end_date = $end_year . '-03-31';

        try {

            if ($type == '8') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC ";

                }

                else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                        CASE 

                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                            ELSE 'Less than 80%'

                        END AS payment_statuss,hpr.payment_status,

                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                        FROM hotel_bookings `hb`

                        inner join users `u` ON hb.user_id = u.id

                        left join hotel_invoice `hi` on hb.id=hi.booking_id

                        left join hotels `h` on hb.hotel_id = h.id

                        left join admins `a` on hb.admin_id = a.id

                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                        WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                        and hb.status_auth_taxivaxi = 3 

                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date' ";

                        if($hotel_name){

                            $query .= " AND hb.hotel_id = '$hotel_name'";

                        }

                        $query .= " GROUP BY hb.id 

                        HAVING 

                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                            OR hb.is_prepaid_booking = 1

                        ORDER BY hb.dep_datetime DESC ";

                }

            } else if ($type == '13') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '9') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } else if ($type == '12') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '15') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '16') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '11') { //verify

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join cities `c` on c.id = h.city_id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }else if ($type == '14') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    ";

                    // AND (

                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                    //     OR 

                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                    //      AND hb.dep_datetime <= CURRENT_DATE)

                    // )

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if ($type == '17') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    ";

                    // AND (

                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                    //     OR 

                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                    //      AND hb.dep_datetime <= CURRENT_DATE)

                    // )

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING

                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if($type == '18'){

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // AND (

                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                    //     OR 

                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                    //      AND hb.dep_datetime <= CURRENT_DATE)

                    // )

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    $booking_id = $rlt['id'];

                        if ($rlt['comment'] == '') {

                            $rlt['comment'] = 'NA';

                        }

                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        if ($rlt['amount_paid']) {

                            $rlt['amount_paid'] = $rlt['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        if ($rlt['total_amount_raised']) {

                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];

                        } else {

                            $rlt['total_amount_raised'] = 0;

                        }

                        if (!$rlt['request_type']) {

                            $rlt['request_type'] = 'Not Urgent';

                        }

                        $payment_status = $rlt['payment_status'];

                        if ($payment_status == 1 or $payment_status == 2) {

                            $payment_status = 'Payments Raised | Pending Budget Approval';

                        } elseif ($payment_status == 3 or $payment_status == 4) {

                            $payment_status = 'Budget Approved | Pending Payment';

                        } elseif ($payment_status == 5) {

                            $payment_status = 'Completed';

                        } else {

                            $payment_status = 'Payment Not Raised';

                        }

                        $rlt['last_payment_status'] = $payment_status;

                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];

                        // $rlt['requested_by'] = $payment_details['requested_by'];

                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];

                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];

            			$rlt['Is Vendor GST Applicable'] = 'No';

            			if ($rlt['is_vendor_gst_applicable'] == '1') {

            				$rlt['Is Vendor GST Applicable'] = 'Yes';

            			}

            			$rlt['Taxable Amount'] = '0.00';

            			$rlt['GST Amount'] = '0.00';

            			if ($rlt['is_vendor_gst_applicable'] == '1') 

            			{

            				if($per_night_price >= 8850) 

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

            				else

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

            				$rlt['Taxable Amount'] = $taxable_amount;  

            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

            			}

            			else

            			{

            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

            				$rlt['GST Amount'] = '0.00';

            			}

                    }

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function allHotelGst()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $search_gst_date = $this->_request['search_gst_date'];

        $hotel_name = $this->_request['hotel_name'];

        list($from_date, $to_date) = explode(' - ', $search_gst_date);

        $gst_unique_id = $this->_request['gst_unique_id'];

        $is_search_by_booking_id = $this->_request['is_search_by_booking_id'];

        $search_booking_id = $this->_request['search_booking_id'];

        $selected_year = $this->_request['selected_year'];

        if (!empty($selected_year)) {

            list($start_year, $end_year) = explode('-', $selected_year);

            // Convert to proper date format

            $from_date_year = $start_year . '-04-01';

            $to_date_year = $end_year . '-03-31';

        }

        if($is_search_by_booking_id =='1'){

        $sql=mysqli_query($this->db,"SELECT hi.*,hb.status_auth_taxivaxi,hb.is_prepaid_booking,hb.dep_datetime,hpr.payment_status from hotel_invoice `hi` INNER JOIN hotel_bookings `hb` on hi.booking_id=hb.id LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id where hb.id='$search_booking_id' limit 1");

         if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $status_auth_taxivaxi=$rlt['status_auth_taxivaxi'];

            $is_vendor_gst_applicable=$rlt['is_vendor_gst_applicable'];

            $is_vender_gst_verified=$rlt['is_vender_gst_verified'];

            $dep_datetime=$rlt['dep_datetime'];

            $is_vendor_gst_paid=$rlt['is_vendor_gst_paid'];

            $entered_in_busy=$rlt['entered_in_busy'];

            $gst_input_received_status=$rlt['gst_input_received_status'];

            $payment_status=$rlt['payment_status'];

            $is_prepaid_booking=$rlt['is_prepaid_booking'];

            $startOfLastMonth = (new DateTime('first day of last month'))->format('Y-m-d');

            $startOfCurrentMonth = (new DateTime('first day of this month'))->format('Y-m-d');

            $today = (new DateTime())->format('Y-m-d');

            $currentTimestamp = (new DateTime())->format('Y-m-d H:i:s');

            $dateCondition = "( (hb.dep_datetime >= '$startOfLastMonth' AND hb.dep_datetime < '$startOfCurrentMonth')

                OR 

                (hb.dep_datetime >= '$startOfCurrentMonth' AND hb.dep_datetime <= '$today')

            )";

            if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01') ){

                $type='8';

            }else if($is_vendor_gst_applicable == '1' && $is_vender_gst_verified == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                 $type='13';

            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '0' &&$status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                 $type='9';

            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '1' && ($gst_input_received_status == '0' || $gst_input_received_status == '3') && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                 $type='12';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '1' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '15';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '16';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $is_vender_gst_verified == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '11';

            }else if($is_vendor_gst_applicable == '0'  && $entered_in_busy=='0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '14';

            }else if($is_vendor_gst_applicable == '0'  && $payment_status =='5' && $is_prepaid_booking == '0' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

                $type = '17';

            }else if($is_vender_gst_verified == '0'  && $entered_in_busy == '1' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

                $type = '18';

            }

            }

          }

        try {

            if ($type == '8') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC ";

                }

                else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                        CASE 

                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                            ELSE 'Less than 80%'

                        END AS payment_statuss,hpr.payment_status,

                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                        FROM hotel_bookings `hb`

                        inner join users `u` ON hb.user_id = u.id

                        left join hotel_invoice `hi` on hb.id=hi.booking_id

                        left join hotels `h` on hb.hotel_id = h.id

                        left join admins `a` on hb.admin_id = a.id

                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                        WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                        and hb.status_auth_taxivaxi = 3 

                          ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";

                        }

                        if($hotel_name){

                            $query .= " AND hb.hotel_id = '$hotel_name'";

                        }

                        if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                        }

                        $query .= " GROUP BY hb.id 

                        HAVING 

                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                            OR hb.is_prepaid_booking = 1

                        ORDER BY hb.dep_datetime DESC ";

                }

            } else if ($type == '13') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2 and hb.status_auth_taxivaxi = 3 ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    } 

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                     $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1 ORDER BY hb.dep_datetime DESC ";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '9') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 "; 

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    } 

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1 ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } else if ($type == '12') {

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3) and hb.status_auth_taxivaxi = 3  ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1 ORDER BY hb.dep_datetime DESC";

                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '15') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1 and hb.status_auth_taxivaxi = 3  ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1  ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }            

            else if ($type == '16') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2 and hb.status_auth_taxivaxi = 3  ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1 ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }             

            else if ($type == '11') { //verify

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join cities `c` on c.id = h.city_id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE";

                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0 and hb.status_auth_taxivaxi = 3 ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    if (!$filter_by) {

                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1 ORDER BY hb.dep_datetime DESC ";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }else if ($type == '14') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 

                    ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND (

                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                        OR 

                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                         AND hb.dep_datetime <= CURRENT_DATE)

                    )";

                        }

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if ($type == '17') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3

                    ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND (

                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                        OR 

                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                         AND hb.dep_datetime <= CURRENT_DATE)

                    )";

                        }

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING

                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if($type == '18'){

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1

                    and hb.status_auth_taxivaxi = 3 

                    ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND (

                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                        OR 

                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                         AND hb.dep_datetime <= CURRENT_DATE)

                    )";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    $booking_id = $rlt['id'];

                        if ($rlt['comment'] == '') {

                            $rlt['comment'] = 'NA';

                        }

                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        if ($rlt['amount_paid']) {

                            $rlt['amount_paid'] = $rlt['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        if ($rlt['total_amount_raised']) {

                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];

                        } else {

                            $rlt['total_amount_raised'] = 0;

                        }

                        if (!$rlt['request_type']) {

                            $rlt['request_type'] = 'Not Urgent';

                        }

                        $payment_status = $rlt['payment_status'];

                        if ($payment_status == 1 or $payment_status == 2) {

                            $payment_status = 'Payments Raised | Pending Budget Approval';

                        } elseif ($payment_status == 3 or $payment_status == 4) {

                            $payment_status = 'Budget Approved | Pending Payment';

                        } elseif ($payment_status == 5) {

                            $payment_status = 'Completed';

                        } else {

                            $payment_status = 'Payment Not Raised';

                        }

                        $rlt['last_payment_status'] = $payment_status;

                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];

                        // $rlt['requested_by'] = $payment_details['requested_by'];

                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];

                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];

            			$rlt['Is Vendor GST Applicable'] = 'No';

            			if ($rlt['is_vendor_gst_applicable'] == '1') {

            				$rlt['Is Vendor GST Applicable'] = 'Yes';

            			}

            			$rlt['Taxable Amount'] = '0.00';

            			$rlt['GST Amount'] = '0.00';

            			if ($rlt['is_vendor_gst_applicable'] == '1') 

            			{

            				if($per_night_price >= 8850) 

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

            				else

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

            				$rlt['Taxable Amount'] = $taxable_amount;  

            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

            			}

            			else

            			{

            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

            				$rlt['GST Amount'] = '0.00';

            			}

                    }

                    $result[] = $rlt;

                }

                if($is_search_by_booking_id){

                    $result = array('access_token' => $token_id, 'Bookings' => $result, 'type' => $type);

                }else{

                    $result = array('access_token' => $token_id, 'Bookings' => $result);

                }

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function allHotelGstCurrent()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $search_gst_date = $this->_request['search_gst_date'];

        $hotel_name = $this->_request['hotel_name'];

        $filter_by = $this->_request['filter_by'];

        list($from_date, $to_date) = explode(' - ', $search_gst_date);

        try {

            if ($type == '8') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC ";

                }

                else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                        CASE 

                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                            ELSE 'Less than 80%'

                        END AS payment_statuss,hpr.payment_status,

                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                        FROM hotel_bookings `hb`

                        inner join users `u` ON hb.user_id = u.id

                        left join hotel_invoice `hi` on hb.id=hi.booking_id

                        left join hotels `h` on hb.hotel_id = h.id

                        left join admins `a` on hb.admin_id = a.id

                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                        WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                        and hb.status_auth_taxivaxi = 3 

                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01' ";

                        if($hotel_name){

                            $query .= " AND hb.hotel_id = '$hotel_name'";

                        }

                        $query .= " GROUP BY hb.id 

                        HAVING 

                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                            OR hb.is_prepaid_booking = 1

                        ORDER BY hb.dep_datetime DESC ";

                }

            } else if ($type == '13') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '9') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } else if ($type == '12') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '15') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '16') {

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '11') { //verify

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights

                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                    CASE 

                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                        ELSE 'Less than 80%'

                    END AS payment_statuss,hpr.payment_status,

                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join cities `c` on c.id = h.city_id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0

                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }else if ($type == '14') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >= '2025-04-01'";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    ";

                    // AND (

                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                    //     OR 

                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                    //      AND hb.dep_datetime <= CURRENT_DATE)

                    // )

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if ($type == '17') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >= '2025-04-01'";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    ";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING

                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }

                // AND (

                //         (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                //          AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                //         OR 

                //         (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                //          AND hb.dep_datetime <= CURRENT_DATE)

                //     )

            }

            else if($type == '18'){

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1

                    and hb.status_auth_taxivaxi = 3 

                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'

                    GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    // AND (

                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                    //     OR 

                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                    //      AND hb.dep_datetime <= CURRENT_DATE)

                    // )

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    $booking_id = $rlt['id'];

                        if ($rlt['comment'] == '') {

                            $rlt['comment'] = 'NA';

                        }

                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        if ($rlt['amount_paid']) {

                            $rlt['amount_paid'] = $rlt['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        if ($rlt['total_amount_raised']) {

                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];

                        } else {

                            $rlt['total_amount_raised'] = 0;

                        }

                        if (!$rlt['request_type']) {

                            $rlt['request_type'] = 'Not Urgent';

                        }

                        $payment_status = $rlt['payment_status'];

                        if ($payment_status == 1 or $payment_status == 2) {

                            $payment_status = 'Payments Raised | Pending Budget Approval';

                        } elseif ($payment_status == 3 or $payment_status == 4) {

                            $payment_status = 'Budget Approved | Pending Payment';

                        } elseif ($payment_status == 5) {

                            $payment_status = 'Completed';

                        } else {

                            $payment_status = 'Payment Not Raised';

                        }

                        $rlt['last_payment_status'] = $payment_status;

                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];

                        // $rlt['requested_by'] = $payment_details['requested_by'];

                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];

                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];

            			$rlt['Is Vendor GST Applicable'] = 'No';

            			if ($rlt['is_vendor_gst_applicable'] == '1') {

            				$rlt['Is Vendor GST Applicable'] = 'Yes';

            			}

            			$rlt['Taxable Amount'] = '0.00';

            			$rlt['GST Amount'] = '0.00';

            			if ($rlt['is_vendor_gst_applicable'] == '1') 

            			{

            				if($per_night_price >= 8850) 

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

            				else

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

            				$rlt['Taxable Amount'] = $taxable_amount;  

            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

            			}

            			else

            			{

            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

            				$rlt['GST Amount'] = '0.00';

            			}

                    }

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id, 'Bookings' => $result);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function verifyHotelGstDetails()

    {

        $token_id = $this->_request['access_token'];

        //$auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['verify_gst_voucher_unique_id'];

        $verification_status = $this->_request['verification_status'];

        $vender_gst_remark = $this->_request['vender_gst_remark'];

        $vendor_state_id = $this->_request['vendor_state'];

        try {

            $query = "UPDATE hotel_invoice SET is_vender_gst_verified='$verification_status',vendor_gst_verified_remark='$vender_gst_remark',vendor_state_id ='$vendor_state_id' WHERE gst_details_unique_id='$invoice_id' ";

            $sql = mysqli_query($this->db, $query);

            $result = array('access_token' => $token_id, 'message' => "Update Invoice Successfully");

            $success = array('success' => "1", "error" => $query, "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function hotelGstInputReceived()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = $this->_request['update_gst_invoice_unique_id'];

        $gst_received_or_not = $this->_request['gst_received_or_not'];

        $comment = $this->_request['comment'];

        try {

            $query = "UPDATE hotel_invoice SET gst_input_received_status='$gst_received_or_not',gst_input_comment='$comment',gst_input_date=now() WHERE gst_details_unique_id='$invoice_id' ";

            $sql = mysqli_query($this->db, $query);

            $result = array('access_token' => $token_id, 'message' => "Update Invoice Successfully");

            $success = array('success' => "1", "error" => $query, "response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function downloadHotelGstDetails()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $type = $this->_request['gst_type'];
        $download_gst_date = $this->_request['download_gst_date'];
        $filter_by = $this->_request['filter_by'];
        list($from_date, $to_date) = explode(' - ', $download_gst_date);
            if ($type == '8') {
                if($filter_by){
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 
                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01' ";
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        $query .= " GROUP BY hb.id 
                        HAVING 
                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                            OR hb.is_prepaid_booking = 1
                        ORDER BY hb.dep_datetime DESC ";
                }
            } else if ($type == '13') {
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '16') {
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join cities `c` on c.id = h.city_id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING
                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if($type == '18'){
                $query = "SELECT hb.*,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }
        $sql = mysqli_query($this->db, $query);
        try {
            $result = array();
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Booking ID'] = $rlt['reference_no'];
                $rlt2['SPOC Details'] = $rlt['user_name'];
                $rlt2['Assigned By'] = $rlt['assigned_by'];
                $rlt2['City/Area'] = $rlt['city'];
                $rlt2['Room Type'] = $rlt['assigned_room_type'];
                $rlt2['Hotel Name'] = $rlt['assigned_hotel'];
                $rlt2['Portal Used'] = $rlt['portal_used'];
                $rlt2['Is Prepaid'] = $rlt['is_prepaid_booking'];
                $rlt2['Check-In Date'] = $rlt['arrival_datetime'];
                $rlt2['Check-Out Date'] = $rlt['dep_datetime'];
                $rlt2['Total Amount'] = $rlt['paid_by_taxivaxi'];
                $rlt2['No Of Nights'] = $rlt['days'];
                $rlt2['Is Vendor GST Applicable'] = ($rlt['is_vendor_gst_applicable'] == '1') ? "Yes" : "No";
                if ($rlt['is_vendor_gst_applicable'] == '1') 
                {
                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                    if($rlt2['Vendor Per Night Price'] >= 8850)
                        $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                    $rlt2['Taxable Amount'] = $taxable_amount;  
                    $rlt2['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
                }
                else
                {
                    $rlt2['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
                    $rlt2['GST Amount'] = '0.00';
                }
                
                if($rlt['is_prepaid_booking'] == 0){
                    $rlt2['Total Amount Paid'] = $rlt['amount_paid'];
                    $rlt2['Balance Amount'] = $rlt['paid_by_taxivaxi'] - $rlt['amount_paid'];
                }else{
                    $rlt2['Total Amount Paid'] = $rlt['paid_by_taxivaxi'];
                    $rlt2['Balance Amount'] = 0;
                }
                
                $query_p = "SELECT amount_paid, payment_date, voucher from hotel_payment_requests WHERE booking_id = '$booking_id'";     
                $sql_p = mysqli_query($this->db, $query_p);
                $amount_paid = '';
                $payment_date = '';
                $payment_receipt = '';
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $amount_paid .= $rlt_p['amount_paid'] . ", ";
                    $total_amount_paid += $rlt_p['amount_paid'];
                    $payment_date .= $rlt_p['payment_date'] . ", ";
                    $payment_receipt .= $rlt_p['voucher']. ", ";
                }
                $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");
                $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");
                $rlt2['Payment Receipts'] = rtrim($payment_receipt,", ");
                $rlt2['Taxivaxi SPOC'] = $rlt['last_assigned_by'];
                $rlt2['OTA Voucher'] = $rlt['seller_voucher'];
                $sr_no++;
                array_push($result, $rlt2);
            }
            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function updategstEnteredinBusy()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $busy_gst_voucher_unique_id= $this->_request['busy_gst_voucher_unique_id'];

        $invoice_id = $this->_request['invoice_id'];

        $entered_in_busy = $this->_request['entered_in_busy'];

        try {

            if($busy_gst_voucher_unique_id){

            $sql = mysqli_query($this->db, "SELECT id from hotel_invoice where gst_details_unique_id='$busy_gst_voucher_unique_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {   

                    $invoice_id=$rlt['id'];

                    mysqli_query($this->db,"UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$invoice_id'");

                }

            }

            }else{

            $query = "UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$invoice_id'";

            mysqli_query($this->db, $query);

            }

            if (!mysqli_error($this->db)) {

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Updated Successfully!',

                    'Matrix_id' => $invoice_id,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db),

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function updategstEntriesinBusy()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $entered_in_busy = $this->_request['entered_in_busy'];

        $invoice_ids = explode(',', $invoice_id);

        try {

            foreach ($invoice_ids as $id) {

                $query = "UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$id'";

                mysqli_query($this->db, $query);

            }

            if (!mysqli_error($this->db)) {

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Updated Successfully!',

                    'Matrix_id' => $invoice_id,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db),

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getHotelAnalytic(){

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $year = isset($this->_request['year']) ? (int)$this->_request['year'] : null;

        $month = isset($this->_request['month']) ? (int)$this->_request['month'] : null;

        if (!$year) {

            $year = date('Y'); 

        }

        if (!$month) {

            $month = date('m');

        }

        $year = (int)$year;

        $month = (int)$month;

        if ($month < 1 || $month > 12) {

            $response = array('success' => "0", 'message' => "Invalid month provided.");

            $this->response($this->json($response), 400); 

            return;

        }

        // mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url', operator_total='$operator_total', operator_commission='$operator_commission'

        $query = "Select 

            COUNT(CASE WHEN b.admin_id = 1 THEN 1 END) AS tcs_count,

            COUNT(CASE WHEN b.admin_id != 1 THEN 1 END) AS non_tcs_count,

            SUM(CASE WHEN b.admin_id = 1 THEN b.days ELSE 0 END) AS tcs_seats,

            SUM(CASE WHEN b.admin_id != 1 THEN b.days ELSE 0 END) AS non_tcs_seats,

            SUM(CASE WHEN b.admin_id = 1 THEN i.total_ex_tax  ELSE 0 END) AS tcs_ticket,

            SUM(CASE WHEN b.admin_id != 1 THEN i.total_ex_tax  ELSE 0 END) AS non_tcs_ticket,

            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_charge ELSE 0 END) AS tcs_mngt,

            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_charge ELSE 0 END) AS non_tcs_mngt,

            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS tcs_gst,

            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS non_tcs_gst,

            SUM(CASE 

                WHEN b.is_cancelled = 1 AND b.admin_id = 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi

                WHEN b.is_cancelled = 0 AND b.admin_id = 1 THEN i.total_ex_tax  - i.paid_by_taxivaxi

                ELSE i.total_ex_tax  - i.paid_by_taxivaxi

            END) AS tcs_profit,

            SUM(CASE 

                WHEN b.is_cancelled = 1 AND b.admin_id != 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi

                WHEN b.is_cancelled = 0 AND b.admin_id != 1 THEN i.total_ex_tax  - i.paid_by_taxivaxi

                ELSE i.total_ex_tax  - i.paid_by_taxivaxi

            END) AS non_tcs_profit

            from hotel_bookings `b`

            left join hotel_invoice i on i.booking_id = b.id

            WHERE YEAR(b.arrival_datetime) = $year AND MONTH(b.arrival_datetime) = $month";

        $sql = mysqli_query($this->db, $query);

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $rlt['tcs_gross_profit'] = $rlt['tcs_profit'] + $rlt['tcs_mngt']; 

        $rlt['non_tcs_gross_profit'] = $rlt['non_tcs_profit'] + $rlt['non_tcs_mngt']; 

        $response = array('success' => "1", 'data'=> $rlt);

        $this->response($this->json($response), 200);

    }

    //SBT Hotel API's

    private function sbtCityList() {

       // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        // $country_code = $this->_request['country_code'];

        $username = 'TBOStaticAPITest'; 

        $password = 'Tbo@11530818'; 

        $data1 = json_decode(file_get_contents('php://input'), true);

        $country_code = $data1['CountryCode'];

        // echo (strlen($data1)); die;

        try {

            // API URL

            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/CityList";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            // Set the POST fields (body of the request)

            $data = json_encode([

                'CountryCode' => $country_code,

            ]);

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            $auth = base64_encode($username . ":" . $password);  

            $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelCodesList() {

        // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        // Capture POST data

        $data = json_decode(file_get_contents('php://input'), true);

        //  $this->response($this->json($data), 200);

        if (!$data || !isset($data['CityCode'])) {

            $response = [

                'success' => "0",

                'error' => 'CityCode is required',

            ];

            $this->response($this->json($response), 400); // Return 400 Bad Request if missing required data

            return;

        }

        // Extract data from request

        $city_code = $data['CityCode'];

        $is_detail_response = isset($data['IsDetailedResponse']) ? $data['IsDetailedResponse'] : false;

        // API credentials

        $username = 'TBOStaticAPITest';

        $password = 'Tbo@11530818';

        // Prepare API request

        $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/TBOHotelCodeList";

        try {

            // Initialize cURL session

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            // Prepare POST data

            $postData = json_encode([

                'CityCode' => $city_code,

                'IsDetailedResponse' => $is_detail_response

            ]);

            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

            // Basic Authentication

            $auth = base64_encode($username . ":" . $password);

            $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // Set headers

            // Execute cURL request

            $response = curl_exec($ch);

            // Check for cURL errors

            if (curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            if ($apiResponse) {

                // Success, return API data to client

                $this->response($this->json($apiResponse), 200);

            } else {

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Handle exceptions and return error response

            $response = [

                'success' => "0",

                'error' => $e->getMessage(),

            ];

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelCodesSearch() {

        // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            header("Access-Control-Allow-Origin: *"); 

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); 

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

            http_response_code(200); 

            exit;

        }

        header("Access-Control-Allow-Origin: *"); 

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); 

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); 

        // Capture POST data

        $data = json_decode(file_get_contents('php://input'), true);

        // Check if the required parameters are present

        if (!isset($data['CheckIn']) || !isset($data['CheckOut']) || !isset($data['HotelCodes']) || !isset($data['GuestNationality']) || !isset($data['PaxRooms'])) {

            $response = array('success' => "0", 'error' => "Missing required fields.");

            $this->response($this->json($response), 400); // 400 Bad Request

            return;

        }

        // Extract data from request

        $check_in = $data['CheckIn'];

        $check_out = $data['CheckOut'];

        $hotel_codes = $data['HotelCodes'];

        $guest_nationality = $data['GuestNationality'];

        $pax_rooms = $data['PaxRooms'];

        $response_time = isset($data['ResponseTime']) ? $data['ResponseTime'] : null;

        $is_detailed_response = isset($data['IsDetailedResponse']) ? $data['IsDetailedResponse'] : false;

        $filters = isset($data['Filters']) ? $data['Filters'] : null;

        $username = 'Bai';

        $password = 'Bai@12345';

        try {

            $url = "https://affiliate.tektravels.com/HotelAPI/Search";

            // Initialize cURL session

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            // Prepare POST data

            $postData = json_encode([

                'CheckIn' => $check_in,

                'CheckOut' => $check_out,

                'HotelCodes' => $hotel_codes,

                'GuestNationality' => $guest_nationality,

                'PaxRooms' => $pax_rooms,

                'ResponseTime' => $response_time,

                'IsDetailedResponse' => $is_detailed_response,

                'Filters' => $filters

            ]);

            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

            // Basic Authentication Header

            $auth = base64_encode($username . ":" . $password);

            $headers = [

                'Authorization: Basic ' . $auth,

                'Content-Type: application/json',

                'Accept: application/json',

                'Cache-Control: no-cache'

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for cURL errors

            if (curl_errno($ch)) {

                $error_message = 'cURL error: ' . curl_error($ch);

                curl_close($ch);

                throw new Exception($error_message);

            }

            // Close the cURL session

            curl_close($ch);

            // Check if the response is empty or invalid

            if (!$response) {

                throw new Exception('No response received from API');

            }

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // echo $response;die;

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Handle exceptions and return the error

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 500); // 500 Internal Server Error

        }

    }

    private function sbtHotelDetails() {

         // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $Hotelcodes = $data['Hotelcodes'];

        $Language = $data['Language'];

        $username = 'TBOStaticAPITest'; 

        $password = 'Tbo@11530818'; 

        try {

            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/Hoteldetails";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'Hotelcodes' => $Hotelcodes,

                'Language' => $Language

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelPreBook() {

         // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $Hotelcodes = $data['BookingCode'];

        $Language = $data['PaymentMode'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $url = "https://affiliate.tektravels.com/HotelAPI/PreBook";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'BookingCode' => $Hotelcodes,

                'PaymentMode' => $Language

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelBook() {

         // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $usernamel = 'BAI'; 

        $passwordl = 'Bai@1234'; 

        $ClientId = 'ApiIntegrationNew';

        $data = json_decode(file_get_contents('php://input'), true);

        $Hotelcodes = $data['BookingCode'];

        $IsVoucherBooking = $data['IsVoucherBooking'];

        $GuestNationality = $data['GuestNationality'];

        $EndUserIp = $data['EndUserIp'];

        $RequestedBookingMode = $data['RequestedBookingMode'];

        $NetAmount = $data['NetAmount'];

        $HotelRoomsDetails = $data['HotelRoomsDetails'];

        $urll = "http://Sharedapi.tektravels.com/SharedData.svc/rest/Authenticate";

        $chl = curl_init();

        curl_setopt($chl, CURLOPT_URL, $urll);

        curl_setopt($chl, CURLOPT_RETURNTRANSFER, 1);

        curl_setopt($chl, CURLOPT_POST, 1);

        $datal = json_encode([

            'ClientId' => $ClientId,

            'UserName' => $usernamel,

            'Password' => "Bai@12345",

            'EndUserIp' => $EndUserIp,

        ]);

        curl_setopt($chl, CURLOPT_POSTFIELDS, $datal);

        $authl = base64_encode($usernamel . ":" . $passwordl);

        $headersl = [

            'Authorization: Basic ' . $authl, 

            'Content-Type: application/json',

            'Accept: application/json',

            'Cache-Control: no-cache', 

        ];

        curl_setopt($chl, CURLOPT_HTTPHEADER, $headersl); 

        $responsel = curl_exec($chl);

        $apiResponsel = json_decode($responsel, true);

        $tokenId = $apiResponsel['TokenId'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $urle = "https://HotelBE.tektravels.com/hotelservice.svc/rest/book";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $urle);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'BookingCode' => $Hotelcodes,

                'IsVoucherBooking' => $IsVoucherBooking,

                'GuestNationality' => $GuestNationality,

                'EndUserIp' => $EndUserIp,

                'RequestedBookingMode' => $RequestedBookingMode,

                'NetAmount' => $NetAmount,

                'HotelRoomsDetails' => $HotelRoomsDetails,

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

            // Execute the cURL request

            $response = curl_exec($ch);

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            if ($apiResponse) {

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $result['enduserip'] = $EndUserIp;

                    $result['tokenid'] = $tokenId;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function addsbthoteloptions(){

        try{

            $data = json_decode(file_get_contents('php://input'), true);

            $options = $data['Options'];

            $approver_emails = $data['approver_email'];

            $admin_id = $data['admin_id'];

            $cc_email = $data['cc_email'];

            $additional_email = $data['additional_email'];

            $send_emails = []; 

            if (!empty($approver_emails)) {

                $send_emails = array_merge($send_emails, array_filter((array) $approver_emails));

            }

            if (!empty($additional_email)) {

                $send_emails = array_merge($send_emails, array_filter((array) $additional_email));

            }

            $send_emails = array_filter($send_emails); 

            $cc_email=$data['cc_email'];

            $booking_id = $data['booking_id'];

            $checkin_date = $data['checkin_date'];

            $checkout_date = $data['checkout_date'];

            $no_of_seats = $data['no_of_seats'];

            $city = $data['city'];

            foreach ($options as $option) {

                $hotel_code = $option['hotel_code'];

                $booking_code = $option['booking_code'];

                $total_fare = $option['total_fare'];

                $tax = $option['tax'];

                $hotel_name = $option['hotel_name'];

                $hotel_address = $option['hotel_address'];

                $source = $option['source'];

                $base_fares = json_encode($option['base_fares']);

                $base_fares_serialized = serialize($base_fares);

                $query = "INSERT into hotel_sbt_options (booking_id, hotel_code,booking_code,total_fare,tax,checkin_date,checkout_date,no_of_seats,city,hotel_name,source,base_fares,hotel_address)

				values ('$booking_id','$hotel_code','$booking_code', '$total_fare','$tax','$checkin_date','$checkout_date','$no_of_seats','$city','$hotel_name','$source','$base_fares','$hotel_address')";

                mysqli_query($this->db, $query);

                if (mysqli_error($this->db)) {

                    $response = array('success' => "0", 'error' => mysqli_error($this->db));

                    $this->response($this->json($response), 200);

                }

            }

            $email_content_details = $this->getEmailContentData($admin_id);   

            $query = "Select * from hotel_bookings where id='$booking_id'";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            if($rlt > 0){

                $booking_id = $rlt['id'];

                mysqli_query($this->db, "UPDATE hotel_bookings SET if_hotel_sbt_option_avaiilable = 1 WHERE id = '$booking_id'");

                $check_in_datetime = new DateTime($rlt['arrival_datetime']);

                $check_in_formatted = $check_in_datetime->format('d M Y | H:i');

                $check_out_datetime = new DateTime($rlt['dep_datetime']);

                $check_out_formatted = $check_out_datetime->format('d M Y | H:i');

                $no_of_nights = $rlt['days'];

            }else{

                $check_in_datetime = new DateTime($checkin_date);

                $check_in_formatted = $check_in_datetime->format('d M Y');

                $check_out_datetime = new DateTime($checkout_date);

                $check_out_formatted = $check_out_datetime->format('d M Y');

                $interval = $check_in_datetime->diff($check_out_datetime);

                $no_of_nights = $interval->days;

            }

            $mail_body = cotravHotelOptionEmailBody($options,$rlt,$booking_id,$check_in_formatted,$check_out_formatted,$city,$no_of_seats,$no_of_nights,$email_content_details);

            if(count($cc_email)==0){

                sendCotravCustomizeEmail($send_emails,  " Hotel Results for ". $city, $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id']);  

            }else{

                sendCotravCustomizeEmail($send_emails, " Hotel Results for ". $city, $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc_email);

            }

            $response = array('success' => "1", 'message' => "Hotel options for booking ID $booking_id added successfully");

            $this->response($this->json($response), 200);

        }catch(Exception $e){

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function create_order_razorpay(){

        $api = new Api('rzp_test_go8VcTslr3QSxe', 'vQJRXCJnE5uIZ5y8Q4KjMbhV');

        $amount = $this->_request['amount'];

        try {

            $orderData = [

                'amount' => $amount, 

                'currency' => 'INR'

            ];

            $order = $api->order->create($orderData);

            if ($order) {

                $response = [

                    'id' => $order->id,

                    'amount' => $order->amount, 

                    'amount_due' => $order->amount_due,

                    'amount_paid' => $order->amount_paid,

                    'currency' => $order->currency,

                    'status' => $order->status,

                    'created_at' => $order->created_at,

                    'receipt' => $order->receipt,  

                ];

                $this->response($this->json($response), 200);

            } else {

                echo json_encode(['error' => 'Order creation failed', 'response' => $order]);

            }

        } catch (Exception $e) {

            // Handle any exception (API errors, etc.)

            echo json_encode([

                'error' => $e->getMessage(),

                'trace' => $e->getTraceAsString()

            ]);

        }

    }

    private function verify_payment_razorpay(){

        $secret = 'Q4QDWZNx4aMEi@@'; 

        $input = file_get_contents('php://input');

        $signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'];

        $api = new Api('rzp_test_go8VcTslr3QSxe', 'vQJRXCJnE5uIZ5y8Q4KjMbhV');

        try {

            $api->utility->verifyWebhookSignature($input, $signature, $secret);

            $data = json_decode($input, true);

            if ($data['event'] == 'payment.captured') {

                $paymentId = $data['payload']['payment']['entity']['id'];

                $orderId = $data['payload']['payment']['entity']['order_id'];

                $amount = $data['payload']['payment']['entity']['amount'];

                echo "Payment ID: $paymentId, Order ID: $orderId, Amount: $amount";

            } else {

                echo "Received event: " . $data['event'];

            }

        } catch (Exception $e) {

            http_response_code(400); 

            echo "Error: " . $e->getMessage();

        }

    }

    private function sbtCityLists() {

       // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        // $country_code = $this->_request['country_code'];

        $username = 'TBOStaticAPITest'; 

        $password = 'Tbo@11530818'; 

        $data1 = json_decode(file_get_contents('php://input'), true);

        $country_code = $data1['CountryCode'];

        // echo (strlen($data1)); die;

        try {

            // API URL

            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/CityList";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            // Set the POST fields (body of the request)

            $data = json_encode([

                'CountryCode' => $country_code,

            ]);

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            $auth = base64_encode($username . ":" . $password);  

            $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                $cities = $apiResponse['CityList'];

                foreach ($cities as $city) {

                    $cityName = $city['Name']; 

                    $cityCode = $city['Code'];

                    $cityParts = explode(',', $cityName);

                    $cityName = trim($cityParts[0]); 

                    $stateName = isset($cityParts[1]) ? trim($cityParts[1]) : '';

                    $query = "select * from cities";

                    $sql = mysqli_query($this->db, $query);

                    if (mysqli_num_rows($sql) > 0) {

                        $result = array();

                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                        {

                            $city_name = $rlt['name'];

                            if($city_name == $cityName){

                                $id = $rlt['id'];

                                $result[] = $id;

                            }

                        }

                        if (count($result) > 1 && !empty($stateName)) {

                            $filteredResults = array();

                            foreach ($result as $id) {

                                $stateQuery = "SELECT states.name as state_name FROM cities left join states on states.id = cities.state_id WHERE cities.id = $id";

                                $stateSql = mysqli_query($this->db, $stateQuery);

                                if ($stateSql && mysqli_num_rows($stateSql) > 0) {

                                    $stateRow = mysqli_fetch_array($stateSql, MYSQLI_ASSOC);

                                    $dbState = $stateRow['state_name'];

                                    if ($dbState == $stateName) {

                                        $filteredResults[] = $id;

                                    }

                                }

                            }

                            if (!empty($filteredResults)) {

                                foreach ($filteredResults as $filteredId) {

                                    $updateQuery = "UPDATE cities SET tbo_city_code = '$cityCode' WHERE id = '$filteredId'";

                                    mysqli_query($this->db, $updateQuery);

                                }

                            }

                        }else {

                            if (!empty($result)) {

                                foreach ($result as $id) {

                                    $updateQuery = "UPDATE cities SET tbo_city_code = '$cityCode' WHERE id = '$id'";

                                    mysqli_query($this->db, $updateQuery);

                                }

                            }

                        }

                    }

                }

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function addSbtHotelBookingDetails(){

        // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $EndUserIp = $data['EndUserIp'];

        $BookingId = $data['BookingId'];

        $TokenId = $data['TokenId'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/GetBookingDetail";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'EndUserIp' => $EndUserIp,

                'BookingId' => $BookingId,

                'TokenId' => $TokenId

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }    

    }

    private function addSbtHotelBookingGenerateVoucher(){

        // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $EndUserIp = $data['EndUserIp'];

        $BookingId = $data['BookingId'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $url = "https://HotelBE.tektravels.com/hotelservice.svc/rest/GenerateVoucher";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'EndUserIp' => $EndUserIp,

                'BookingId' => $BookingId

           ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }    

    }

    private function getPeoplewithId() {

        $data = json_decode(file_get_contents('php://input'), true);

        $people_ids = $data['people_ids'];

        if (isset($people_ids) && is_array($people_ids) && count($people_ids) > 0) {

            $result = array();

            try {

                // Loop through all the people_ids

                foreach ($people_ids as $people_id) {

                    // Sanitize the people_id to prevent SQL injection

                    $people_id = mysqli_real_escape_string($this->db, $people_id);

                    // Prepared statement to prevent SQL injection

                    $query = "SELECT * FROM people WHERE id = ?";

                    if ($stmt = mysqli_prepare($this->db, $query)) {

                        mysqli_stmt_bind_param($stmt, "s", $people_id); // 's' indicates string

                        mysqli_stmt_execute($stmt);

                        $sql_result = mysqli_stmt_get_result($stmt);

                        // Fetch result

                        $rlt = mysqli_fetch_array($sql_result, MYSQLI_ASSOC);

                        if ($rlt) {

                            // If we have data, push it to the result array

                            array_push($result, $rlt);

                        }

                        // Close the statement

                        mysqli_stmt_close($stmt);

                    } else {

                        throw new Exception("Error preparing the query.");

                    }

                }

                // After the loop, check if we have any results

                if (count($result) > 0) {

                    // If we have data, return it as a success response

                    $success = array(

                        'success' => "1",

                        "error" => "",

                        "response" => $result

                    );

                    $this->response($this->json($success), 200);

                } else {

                    // If no results found, return a failure response

                    $response = array(

                        'success' => "0",

                        'error' => 'No Result Found'

                    );

                    $this->response($this->json($response), 200);

                }

            } catch (Exception $e) {

                // Catch any exceptions and return an error response

                $response = array(

                    'success' => "0",

                    'error' => $e->getMessage(),

                );

                $this->response($this->json($response), 200);

            }

        } else {

            // If the input is invalid (missing or empty people_ids)

            $response = array(

                'success' => "0",

                'error' => 'Invalid input, people_ids must be a non-empty array.',

            );

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelSendChangeRequest() {

         // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $BookingMode = $data['BookingMode'];

        $RequestType = $data['RequestType'];

        $Remarks = $data['Remarks'];

        $BookingId = $data['BookingId'];

        $EndUserIp = $data['EndUserIp'];

        $TokenId = $data['TokenId'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/SendChangeRequest";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'BookingMode' => $BookingMode,

                'RequestType' => $RequestType,

                'Remarks' => $Remarks,

                'BookingId' => $BookingId,

                'EndUserIp' => $EndUserIp,

                'TokenId' => $TokenId

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function sbtHotelGetChangeRequest() {

         // Handle CORS Preflight (OPTIONS request)

        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

            // Ensure the response is 200 OK for preflight request

            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')

            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods

            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

            http_response_code(200); // Respond with 200 OK

            exit; // Exit to stop further processing for OPTIONS request

        }

        // Handle CORS for actual request (POST, GET, etc.)

        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)

        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods

        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers

        $data = json_decode(file_get_contents('php://input'), true);

        $BookingMode = $data['BookingMode'];

        $ChangeRequestId = $data['ChangeRequestId'];

        $EndUserIp = $data['EndUserIp'];

        $TokenId = $data['TokenId'];

        $username = 'BAI'; 

        $password = 'Bai@12345'; 

        try {

            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/GetChangeRequestStatus";

            // Initialize cURL session

            $ch = curl_init();

            // Set cURL options

            curl_setopt($ch, CURLOPT_URL, $url);

            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

            curl_setopt($ch, CURLOPT_POST, 1);

            $data = json_encode([

                'BookingMode' => $BookingMode,

                'ChangeRequestId' => $ChangeRequestId,

                'EndUserIp' => $EndUserIp,

                'TokenId' => $TokenId

            ]);

            // Set the POST fields to the JSON-encoded string

            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

            // Basic Authentication Header (encode username and password in Base64)

            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64

            // Set the headers, including the Basic Authentication header

           $headers = [

                'Authorization: Basic ' . $auth, // Basic Authentication header

                'Content-Type: application/json', // Content-Type header

                'Accept: application/json', // Accept header to specify JSON response

                'Cache-Control: no-cache', // Optional, to prevent caching

            ];

            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  

            // Execute the cURL request

            $response = curl_exec($ch);

            // Check for any cURL errors

            if(curl_errno($ch)) {

                throw new Exception('cURL error: ' . curl_error($ch));

            }

            // Close the cURL session

            curl_close($ch);

            // Decode the API response

            $apiResponse = json_decode($response, true);

            // Check if the API response is valid

            if ($apiResponse) {

                // Proceed with your database update logic

                // Check if the database query executed successfully

                if (!mysqli_error($this->db)) {

                    $result = $apiResponse;

                    $this->response($this->json($result), 200);

                } else {

                    // Database error handling

                    $response = array(

                        'success' => "0",

                        'error' => mysqli_error($this->db),

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                // Handle invalid API response

                throw new Exception('Invalid API response');

            }

        } catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function showHotelOptionsToApprover(){

        $booking_id = $this->_request['booking_id'];

        try{

            $query = "SELECT * from hotel_sbt_options `b` WHERE b.booking_id = $booking_id";

            $sql2 = mysqli_query($this->db, $query);

            $result = array();   

            if (mysqli_num_rows($sql2) > 0) {

                while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                    array_push($result, $row);           

                }

            }

            if(!empty($result)){

                $response = array(

                    'success' => "1",

                    'result' => $result,

                );

                $this->response($this->json($response), 200);

            }else{

                $response = array(

                    'success' => "0",

                    'error' => "No Result Found",

                );

                $this->response($this->json($response), 200);

            }  

        }catch (Exception $e) {

                // Catch any exceptions and return an error response

                $response = array(

                    'success' => "0",

                    'error' => $e->getMessage(),

                );

                $this->response($this->json($response), 200);

        }         

    }

    private function hotelSbtOptionsApproved(){

        $ids = $this->_request['option_ids'];

        $option_ids = json_decode($ids);

        try{

            foreach($option_ids as $option_id){

                mysqli_query($this->db, "Update hotel_sbt_options set is_approved = 1 where id='$option_id'");

            }

            if (mysqli_error($this->db)) {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

            $response = array(

                'success' => "1",

                'message' => "The selected hotels have been successfully approved.",

            );

            $this->response($this->json($response), 200);

        }catch (Exception $e) {

            // Catch any exceptions and return an error response

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function showHotelOptionsApproved(){

        $booking_id = $this->_request['booking_id'];

        try{

            $query = "SELECT * from hotel_sbt_options `b` WHERE b.is_approved = 1 and b.booking_id = $booking_id";

            $sql2 = mysqli_query($this->db, $query);

            $result = array();   

            if (mysqli_num_rows($sql2) > 0) {

                while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                    array_push($result, $row);           

                }

            }

            if(!empty($result)){

                $response = array(

                    'success' => "1",

                    'result' => $result,

                );

                $this->response($this->json($response), 200);

            }else{

                $response = array(

                    'success' => "0",

                    'error' => "No Result Found",

                );

                $this->response($this->json($response), 200);

            }  

        }catch (Exception $e) {

                // Catch any exceptions and return an error response

                $response = array(

                    'success' => "0",

                    'error' => $e->getMessage(),

                );

                $this->response($this->json($response), 200);

        }

    }

    private function getTravelPolicyByPeople(){

        $token_id = $this->_request['access_token'];

        // $people_id = $this->checkPeople($token_id);

        $people_id = $this->_request['people_id'];

        $query = "SELECT 

            d.name AS designation_name,

            hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,

            GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories

        FROM people p

        LEFT JOIN designations d ON d.id = p.designation

        INNER JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id

        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)

        LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)

        WHERE p.id = '$people_id' 

        group by p.id,hbp.tier";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 

        {

            $logs = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

            {

                        $meal = $rlt['hotel_meal_plan'];

                        $meal_values = explode(',', $meal);

                        $meal_names = array();

                        foreach ($meal_values as $meal_value) {

                            switch (trim($meal_value)) {

                                case '1':

                                    $meal_names[] = "Breakfast";

                                    break;

                                case '2':

                                    $meal_names[] = "Lunch";

                                    break;

                                case '3':

                                    $meal_names[] = "Dinner";

                                    break;

                                case '4':

                                    $meal_names[] = "Snacks";

                                    break;

                                default:

                                    $meal_names[] = "No Limit"; 

                                    break;

                            }

                        }

                        $rlt['hotel_eligibility_meal'] = implode(', ', $meal_names);

                        $tier = $rlt['hotel_tier'];

                            switch ($tier) {

                                case '1':

                                    $tier_name = "Tier 1";

                                    break;

                                case '2':

                                    $tier_name = "Tier 2";

                                    break;

                                case '3':

                                    $tier_name = "Tier 3";

                                    break;

                            }

                        $rlt['hotel_eligibility_tier'] = $tier_name;

                array_push($logs,$rlt);

            }

            $response = array(

                'success' => "1",

                'error' => "0",

                'result' => $logs

            );

            $this->response($this->json($response), 200);

        }else{

            $response = array(

                'success' => "0",

                'error' => "1",

                'message' => "No Result Found"

            );

            $this->response($this->json($response), 200);

        }

    }

    private function assignSBTHotelBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $assigned_hotel = mysqli_escape_string($this->db, $this->_request['assigned_hotel']);

        $assigned_room_type = $this->_request['assigned_room_type'];

        $assigned_hotel_address = mysqli_escape_string($this->db, $this->_request['assigned_hotel_address']);

        $hotel_contact = mysqli_escape_string($this->db, $this->_request['hotel_contact']);

        $hotel_email = mysqli_escape_string($this->db, $this->_request['hotel_email']);

        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);

        $daily_breakfast = $this->_request['daily_breakfast'];

        $meal_plan = $this->_request['meal_plan'];

        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];

        $seller_voucher = $this->_request['seller_voucher'];

        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);

        $is_prepaid_booking = $this->_request['is_prepaid_booking'];

        $agent_id = $voucher_number;

        $service_tax_paid = $this->_request['service_tax_paid'];

        $taxivaxi_comment = $this->_request['taxivaxi_comment'];

        $is_ac_room = $this->_request['is_ac_room'];

        $room_price = $this->_request['room_price'];

        $hotel_id = $this->_request['hotel_id'];

        $is_vendor_registered = $this->_request['is_vendor_registered'];

        $vendor_gst_id = $this->_request['vendor_gst_id'];

        $vendor_bill_no = $this->_request['vendor_bill_no'];

        $vendor_bill_date = $this->_request['vendor_bill_date'];

        $sac_code = $this->_request['sac_code'];

        if ($this->_request['vendor_tax_amount']) {

            $vendor_tax_amount = $this->_request['vendor_tax_amount'];

        } else {

            $vendor_tax_amount = 0;

        }

        if ($this->_request['vendor_tax_category']) {

            $vendor_tax_category = $this->_request['vendor_tax_category'];

        } else {

            $vendor_tax_category = 'NA';

        }

        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];

        if ($this->_request['vendor_taxable_amount']) {

            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];

        } else {

            $vendor_taxable_amount = 0;

        }

        if ($this->_request['vendor_non_taxable_amount']) {

            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];

        } else {

            $vendor_non_taxable_amount = 0;

        }

        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];

        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];

        $vendor_room_nights = $this->_request['vendor_room_nights'];

        $commission_earned = $this->_request['commission_earned'];

        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];

        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];

        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;

        $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;

        $sms_nodes = array();

        if (!$booking_id) {

            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');

            $this->response($this->json($response), 200);

        }

        $hotel_comment = $this->_request['hotel_comment'];

        try {

            if($auth_id != '8')

            {

                $sqlpaymentraised = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and payment_status in(3,4,5)");

                if (mysqli_num_rows($sqlpaymentraised) > 0) {

                    $response = array('success' => "0", 'message' => 'Payment has already been raised for the booking, and it cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.','error' => 'Payment has already been raised for the booking, and it cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');

                    $this->response($this->json($response), 200);

                }

            }

            $status = 'Assigned';

            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) == 0) {

                $status = "TBA Assigned";

            }

            $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status

                    from hotel_invoice

                    where  booking_id = '$booking_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $invoice_status =   $result['invoice_status'];

                if($invoice_status != null && $invoice_status != 0){

                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 6 && $invoice_status != 7){

                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');

                        $this->response($this->json($response), 200);

                    }

                }

            }

            // $response = array('success' => "0", 'message' => $invoice_status);

            // $this->response($this->json($response), 200);

            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 

            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 

            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 

            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 

            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 

            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment' 

            WHERE id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,

                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 

                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 

                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 

                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,

                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 

                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 

                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 

                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,

                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent

                    from hotel_bookings `b`

                    left join hotel_invoice `i` on b.invoice_id = i.id

                    left join users `u` on b.user_id = u.id

                    left join people_hotel_bookings `pb` on pb.booking_id = b.id

                    left join people `p` on pb.people_id = p.id

                    left join room_types `rt` on b.assigned_room_type = rt.name

                    left join admins `a` on b.admin_id = a.id

                    left join hotels `h` on b.hotel_id = h.id

                    left join hotel_billing_entities `hbe` on h.id = hbe.hotel_id

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.id = '$booking_id' LIMIT 1");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $booking_details['hotel_comment'] = $hotel_comment;

                if(empty($resultb['beneficiary_name'])){ 

                    $resultb['beneficiary_name'] = 'NA';

                } else { 

                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];

                }

                if(empty($resultb['beneficiary_account_no'])){ 

                    $resultb['beneficiary_account_no'] = 'NA';

                } else { 

                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];

                }

                if(empty($resultb['bank_name'])){ 

                    $resultb['bank_name'] = 'NA';

                } else { 

                    $resultb['bank_name'] = $resultb['bank_name'];

                }

                if(empty($resultb['ifsc_code'])){ 

                    $resultb['ifsc_code'] = 'NA';

                } else { 

                    $resultb['ifsc_code'] = $resultb['ifsc_code'];

                }

                if(empty($resultb['upi_id'])){ 

                    $resultb['upi_id'] = 'NA';

                } else { 

                    $resultb['upi_id'] = $resultb['upi_id'];

                }

                $booking_details = $resultb;

                $admin_id = $booking_details['admin_id'];

                $sms_sender_id = $booking_details['sms_sender_id'];

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                $is_sms_sent = $booking_details['is_sms_sent'];

                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);

                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);

                if ($admin_id != '1') {

                    $booking_details['room_type_name'] = $assigned_room_type;

                }

                if ($booking_details['is_ac_room'] == '0') {

                    $booking_details['is_ac_room'] = "No";

                } else {

                    $booking_details['is_ac_room'] = "Yes";

                }

                /* if($booking_details['daily_breakfast'] == '0')

                {

                $booking_details['daily_breakfast'] = "No";

                }

                else

                {

                $booking_details['daily_breakfast'] = "Yes";

                } */

                $booking_details['voucher_number'] = $voucher_number;

                $days = $booking_details['days'];

                $billing_state_id = $booking_details['billing_state_id'];

                /* To put in right Invoice bucket */

                $has_billing_spoc_auth_level = $booking_details['has_billing_spoc_auth_level'];

                $has_billing_admin_auth_level = $booking_details['has_billing_admin_auth_level'];

                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {

                    $invoice_status = 1;

                } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {

                    $invoice_status = 2;

                } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {

                    $invoice_status = 6;

                }

                /* End - To put in right Invoice bucket */

                $arrival_date = $resultb['arrival_datetime'];

                $departure_date = $resultb['dep_datetime'];

                $auth_accept_time = $resultb['auth_accept_time'];

                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);

                $current_time_diff = 0; // Difference in hours

                //if($admin_id == '46')  //In case of Huawei

                //{

                //    $send_email = 0;

                //    $send_sms = 1;

                //}

                if (time() > (strtotime($arrival_date) + 86400)) {

                    $current_time_diff = 1;

                    $send_email = 0;

                    $send_sms = 0;

                }

                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);

                $this->response($this->json($response),200); */

                $hotel_mgmt_fee = 0;

                if ($days > 14) {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];

                } elseif ($days > 7) {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];

                } else {

                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];

                }

                $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];

                $reference_no = $resultb['reference_no'];

                $location = $resultb['city'];

                $no_of_seats = $resultb['no_of_seats'];

                $days = $resultb['days'];

                $checkin_date = date('d M Y', strtotime($resultb['arrival_datetime']));

                $invoice_id = $resultb['invoice_id'];

                $is_billed = $resultb['is_billed'];

                //Create Invoice

                $bucket_price = 0;

                if ($no_of_seats == '1') {

                    $bucket_price = $resultb['price_1'];

                } elseif ($no_of_seats == '2') {

                    $bucket_price = $resultb['price_2'];

                }

                if($admin_id == '1' && $assigned_room_type != 'Bucket 5')

                    $room_price = $bucket_price * $days;

                $per_day_price = $room_price / $days;

                $room_igst = 0;

                $room_cgst = 0;

                $room_sgst = 0;

                $room_igst_rate = 0;

                $room_cgst_rate = 0;

                $room_sgst_rate = 0;

                /*if ($per_day_price >= 1000 && $per_day_price < 7500) {

                    if ($billing_state_id == '35') {

                        $room_cgst_rate = 6;

                        $room_sgst_rate = 6;

                    } else {

                        $room_igst_rate = 12;

                    }

                } elseif ($per_day_price >= 7500) {

                    if ($billing_state_id == '35') {

                        $room_cgst_rate = 9;

                        $room_sgst_rate = 9;

                    } else {

                        $room_igst_rate = 18;

                    }

                }*/

                /* elseif($per_day_price >= 7500)

                {

                if($billing_state_id == '35')

                {

                $room_cgst_rate = 14;

                $room_sgst_rate = 14;

                }

                else

                {

                $room_igst_rate = 28;

                }

                } */

                /*if ($admin_id == '46' || $admin_id == '56') { //Huawei or Kama

                    $room_cgst_rate = 9;

                    $room_sgst_rate = 9;

                    $room_igst_rate = 0;

                }*/

                if($admin_id != '1')

                    $room_igst_rate = 18;

                $total_ex_tax = $room_price;

                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;

                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;

                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;

                $tax_on_room = $room_cgst + $room_igst + $room_sgst;

                $total = $total_ex_tax + $tax_on_room;

                $management_fee = $hotel_mgmt_fee * $days;

                if($is_hotel_mgmt_fee_per_booking)

                    $management_fee = $hotel_mgmt_fee;

                if($admin_id == '56') //If Kama, apply 2% management fee

                {

                    $management_fee = 0.02 * $total;

                }

                $mgmt_fee_igst = 0;

                $mgmt_fee_cgst = 0;

                $mgmt_fee_sgst = 0;

                $mgmt_fee_igst_rate = 0;

                $mgmt_fee_cgst_rate = 0;

                $mgmt_fee_sgst_rate = 0;

                if ($billing_state_id == '35') {

                    $mgmt_fee_cgst_rate = 9;

                    $mgmt_fee_sgst_rate = 9;

                } else {

                    $mgmt_fee_igst_rate = 18;

                }

                $taxivaxi_tax_rate = 18;

                $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;

                $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;

                $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;

                //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;

                $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;

                $sub_total = $total + $management_fee + $taxivaxi_tax_charge;

                $oes = array();

                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");

                if (mysqli_num_rows($sqlp) > 0) {

                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                        $oes[] = $rltp;

                    }

                }

                /* else

                {

                $response = array('success' => "0", 'error' => "Passengers Not Found");

                $this->response($this->json($response),200);

                } */

                $booking_details['People'] = $oes;

                $voucher = '';

                if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher

                    if ($sms_sender_id == 'TXIVXI'){

                        $voucher_html = $this->createVoucherHTML($booking_details);

                        $file_path = $this->createPDF($booking_details, $voucher_html);

                    }else if ($sms_sender_id == 'COTRAV'){

                        $voucher_html = $this->createCotravVoucherHTML($booking_details);

                        $file_path = $this->createCotravPDF($booking_details, $voucher_html);

                    }

                    $voucher = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '.pdf';

                }

                // $response = array('success' => "0", 'error' => $voucher);

                // $this->response($this->json($response),200);

                $booking_details['costing_including_gst']=$total;

                if (!$invoice_id) {

                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"

                            . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "

                            . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "

                            . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "

                            . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"

                            . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "

                            . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "

                            . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "

                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "

                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"

                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "

                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "

                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "

                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"

                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"

                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "

                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "

                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"

                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");

                    $invoice_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }

                } else {

                    if (!$is_billed) {

                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'

							WHERE  id = '$invoice_id'");

                    }

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }

                }

                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,

                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',

                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");

                mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");

                if ($current_time_diff == 0) { // If fresh booking, send email

                    //Email to spoc

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);

                    }

                    if ($send_email == 1) {

                        if ($status == 'Assigned') 

                        {

                            if ($sms_sender_id == 'TXIVXI'){

                                sendSwiftMail_New($booking_details['user_email'],  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                if ($admin_id == '56') // Kama Ayurveda

                                {

                                    sendSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }

                                if ($admin_id == '138') // Kama Ayurveda

                                {

                                    sendSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id);

                                if(empty($email_content_details['cc_emails']))

                                    sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                if ($admin_id == '56') // Kama Ayurveda

                                {

                                    sendCustomizeCotravSwiftMail_New('sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                }

                                if ($admin_id == '138') // Kama Ayurveda

                                {

                                    sendCustomizeCotravSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                }

                            }

                        } 

                        else {

                            if ($sms_sender_id == 'TXIVXI'){

                                sendSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                            }else if ($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id);

                                if(empty($email_content_details['cc_emails']))

                                    sendCustomizeCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                            }

                        }

                    }

                    //Email to employee

                    foreach ($oes as $oe) {

                        if ($send_email == 1) {

                                $people_name = $oe["people_name"];

                                if ($sms_sender_id == 'TXIVXI'){

                                    $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);

                                    if($oe['people_email'] != $booking_details['user_email'])

                                        sendSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body, 'hotel@taxivaxi.com', '', '', $file_path);

                                }else if ($sms_sender_id == 'COTRAV'){

                                    $email_content_details = $this->getEmailContentData($admin_id);

                                    $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);

                                    if(empty($email_content_details['cc_emails'])){

                                        if($oe['people_email'] != $booking_details['user_email'])

                                            sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                    }else{

                                        sendCustomizeCotravSwiftMail_New($oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'], '', $file_path);

                                    }

                                }

                        }

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $regards = $email_content_details['regards'];

                        $support_number = $email_content_details['hotel_support_number'];

                        if ($send_sms == 1) {

                            if ($sms_sender_id == 'TXIVXI'){

                                $template_name = "Hotel Booking Assigned"; 

                                $placeholders = [

                                    'name' => $people_name,

                                    'reference_no' => $reference_no,

                                    'hotel' => substr($assigned_hotel, 0, 29),

                                    'hotel_address' => substr($assigned_hotel_address, 0, 29),

                                    'hotel_contact' => $hotel_contact,

                                    'voucher_no' => $voucher_number,

                                    'room_type' => $assigned_room_type,

                                    'checkedin_date' => $checkin_date,

                                    'number' => $taxivaxi_support_numbers

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }else if ($sms_sender_id == 'COTRAV'){

                                $template_name = "booking_assigned"; 

                                $placeholders = [

                                    'name' => $people_name,

                                    'reference_no' => $reference_no,

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }

                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";

                            // sendSMS($oe['people_contact'], $msg);

                            //Send WhatsApp Message

                            $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];

                            //$response = array('success' => "0", 'error' => $dynamicData);

                            //$this->response($this->json($response), 200);

                            if ($sms_sender_id == 'TXIVXI'){

                                sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);

                            }else if($sms_sender_id == 'COTRAV'){

                                if($is_whatsapp_sent){

                                    if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){

                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];

                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);

                                    }else{

                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];

                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);

                                    }

                                }

                            }

                            // sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);

                            //$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);

                        }

                    }

                }

                $currentDateTime = new DateTime(); 

                $arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 

                // if ($sms_sender_id == 'TXIVXI'){

                //     $mail_body1 = bookingAssignedToHotel($booking_details, $oes);

                //     if ($arrivalDateTime > $currentDateTime) {

                //     sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "Taxivaxi Corporate<hotel@taxivaxi.com>");

                //     }

                // }else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);

                //     if ($arrivalDateTime > $currentDateTime) {

                //     sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);

                //     }

                //     if ($sms_sender_id == 'COTRAV'){

                //         $refno = $booking_details['reference_no'];

                //         $number =TAXIVAXI_HOTEL_NUMBER;

                //         $dynamicData = [$refno,$number];

                //         sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);

                //     }

                // }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully', 'invoice_id' => $invoice_id);

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'Could not Assign!!');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function allHotelGstByUniqueId()

    { 

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $search_gst_date = $this->_request['search_gst_date'];

        $hotel_name = $this->_request['hotel_name'];

        $filter_by = $this->_request['filter_by'];

        $is_search_by_booking_id = $this->_request['is_search_by_booking_id'];

        $search_booking_id = preg_replace('/[a-zA-Z]+/', '', $this->_request['search_booking_id']);

        list($from_date, $to_date) = explode(' - ', $search_gst_date);

        $selected_year = $this->_request['selected_year'];

        if (!empty($selected_year)) {

            list($start_year, $end_year) = explode('-', $selected_year);

            // Convert to proper date format

            $from_date_year = $start_year . '-04-01';

            $to_date_year = $end_year . '-03-31';

        }

        if($is_search_by_booking_id =='1'){

        $sql=mysqli_query($this->db,"SELECT hi.*,hb.status_auth_taxivaxi,hb.is_prepaid_booking,hb.dep_datetime,hpr.payment_status from hotel_invoice `hi` INNER JOIN hotel_bookings `hb` on hi.booking_id=hb.id LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id where hb.id='$search_booking_id' limit 1");

         if (mysqli_num_rows($sql) > 0) {

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $status_auth_taxivaxi=$rlt['status_auth_taxivaxi'];

            $is_vendor_gst_applicable=$rlt['is_vendor_gst_applicable'];

            $is_vender_gst_verified=$rlt['is_vender_gst_verified'];

            $dep_datetime=$rlt['dep_datetime'];

            $is_vendor_gst_paid=$rlt['is_vendor_gst_paid'];

            $entered_in_busy=$rlt['entered_in_busy'];

            $gst_input_received_status=$rlt['gst_input_received_status'];

            $payment_status=$rlt['payment_status'];

            $is_prepaid_booking=$rlt['is_prepaid_booking'];

            $startOfLastMonth = (new DateTime('first day of last month'))->format('Y-m-d');

            $startOfCurrentMonth = (new DateTime('first day of this month'))->format('Y-m-d');

            $today = (new DateTime())->format('Y-m-d');

            $currentTimestamp = (new DateTime())->format('Y-m-d H:i:s');

            $dateCondition = "( (hb.dep_datetime >= '$startOfLastMonth' AND hb.dep_datetime < '$startOfCurrentMonth')

                OR 

                (hb.dep_datetime >= '$startOfCurrentMonth' AND hb.dep_datetime <= '$today')

            )";

            if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01') ){

                $type='8';

            }else if($is_vendor_gst_applicable == '1' && $is_vender_gst_verified == '2' && $status_auth_taxivaxi == '3' ){

                $type='13';

            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                 $type='9';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '1' && ($gst_input_received_status == '0' || $gst_input_received_status == 3) && $status_auth_taxivaxi == 3 && ($dep_datetime < $currentTimestamp)){

                $type = '12';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '1' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '15';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '16';

            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $is_vender_gst_verified == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '11';

            }else if($is_vendor_gst_applicable == '0'  && $entered_in_busy=='0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

                $type = '14';

            }else if($is_vendor_gst_applicable == '0'  && $payment_status =='5' && $is_prepaid_booking == '0' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

                $type = '17';

            }else if($is_vender_gst_verified == '0'  && $entered_in_busy == '1' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

                $type = '18';

            }

            }

          }

        try {

            if ($type == '8') {

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

                        CASE 

                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

                            ELSE 'Less than 80%'

                        END AS payment_statuss,hpr.payment_status,

                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

                        FROM hotel_bookings `hb`

                        inner join users `u` ON hb.user_id = u.id

                        left join hotel_invoice `hi` on hb.id=hi.booking_id

                        left join hotels `h` on hb.hotel_id = h.id

                        left join admins `a` on hb.admin_id = a.id

                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                        WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

                        and hb.status_auth_taxivaxi = 3 

                        ";

                        if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";

                        }

                        if($hotel_name){

                            $query .= " AND hb.hotel_id = '$hotel_name'";

                        }

                        if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                        }

                        $query .= " GROUP BY hb.id 

                        HAVING 

                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

                            OR hb.is_prepaid_booking = 1

                        ORDER BY hb.dep_datetime DESC ";

            }else if ($type == '13') {

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, SUM(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_gst_verified_remark,hi.vendor_gst_bill_voucher

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2

                    and hb.status_auth_taxivaxi = 3 

                    ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .=" GROUP BY hi.gst_details_unique_id

                    HAVING SUM(hpr.amount_paid) >= (SUM(hi.paid_by_taxivaxi) * 0.8) OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '9') {

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, SUM(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code

                    ,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,SUM(hi.vendor_room_nights) `vendor_room_nights`,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id         

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                  

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .= " GROUP BY hi.gst_details_unique_id

                    HAVING 

                        SUM(hpr.amount_paid) >= (SUM(hi.paid_by_taxivaxi) * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } else if ($type == '12') {

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, SUM(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`

                    ,SUM(hi.vendor_gst_paid) `vendor_gst_paid`,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid) `vendor_amount_paid`, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id                    

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                    

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)

                    and hb.status_auth_taxivaxi = 3  ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .= " GROUP BY hi.gst_details_unique_id

                    HAVING 

                        SUM(hpr.amount_paid) >= (SUM(hi.paid_by_taxivaxi) * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            } 

            else if ($type == '15') {

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, SUM(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,

                    SUM(hi.vendor_gst_paid),hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid) `vendor_amount_paid`, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(hi.vendor_room_nights) `vendor_room_nights`,hi.gst_input_comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1

                    and hb.status_auth_taxivaxi = 3 ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .= " GROUP BY hi.gst_details_unique_id

                    HAVING 

                        SUM(hpr.amount_paid) >= (SUM(hi.paid_by_taxivaxi) * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

            } 

            else if ($type == '16') {

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, SUM(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,

                    SUM(hi.vendor_gst_paid),hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(hi.vendor_room_nights) `vendor_room_nights`,hi.gst_input_comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join states `s` on hi.vendor_state_id = s.id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2

                    and hb.status_auth_taxivaxi = 3  ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .= " GROUP BY hi.gst_details_unique_id

                    HAVING 

                        SUM(hpr.amount_paid) >= (SUM(hi.paid_by_taxivaxi) * 0.8)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

            } 

            else if ($type == '11') { //verify

                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, hi.total_ex_tax, sum(hi.paid_by_taxivaxi) `paid_by_taxivaxi`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`

                    , SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_bill_voucher,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.comment

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    left join cities `c` on c.id = h.city_id

                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0

                    and hb.status_auth_taxivaxi = 3  ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

                    }

                    $query .= " GROUP BY hi.gst_details_unique_id

                    HAVING SUM(hpr.amount_paid) >= (sum(hi.paid_by_taxivaxi) * 0.8) OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }else if ($type == '14') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

                    and hb.status_auth_taxivaxi = 3 

                  ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP  AND (

                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                        OR 

                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                         AND hb.dep_datetime <= CURRENT_DATE)

                    ) ";

                        }

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if ($type == '17') {

                if($filter_by){

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3 ";

                    if($filter_by == '1'){

                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '2'){

                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

                    }else if($filter_by == '3'){

                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

                    }

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }else{

                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

                    and hb.status_auth_taxivaxi = 3

                    ";

                    if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND (

                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                        OR 

                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                         AND hb.dep_datetime <= CURRENT_DATE)

                    )";

                        }

                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

                    if($hotel_name){

                        $query .= " AND hb.hotel_id = '$hotel_name'";

                    }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

                    ORDER BY hb.dep_datetime DESC";

                }

            }

            else if($type == '18'){

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

                    FROM hotel_bookings `hb`

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

                    WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1

                    and hb.status_auth_taxivaxi = 3 

                  ";

                     if (!empty($selected_year)) {

                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";

                        }else{

                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND (

                            (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

                             AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

                            OR 

                            (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

                             AND hb.dep_datetime <= CURRENT_DATE)

                        )";

                        }

                    if($is_search_by_booking_id){

                        $query .= " AND hb.id = '$search_booking_id'";

                    }

                    $query .= " GROUP BY hb.id 

                    HAVING 

                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

                        OR hb.is_prepaid_booking = 1

                    ORDER BY hb.dep_datetime DESC";

                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

            }

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $is_prepaid_booking = $rlt['is_prepaid_booking'];

                    if ($is_prepaid_booking) {

                        $rlt['amount_paid'] = 'NA';

                    } else {

                        if ($rlt['amount_paid']) {

                            $rlt['amount_paid'] = $rlt['amount_paid'];

                        } else {

                            $rlt['amount_paid'] = 0;

                        }

                        if ($rlt['total_amount_raised']) {

                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];

                        } else {

                            $rlt['total_amount_raised'] = 0;

                        }

                        if (!$rlt['request_type']) {

                            $rlt['request_type'] = 'Not Urgent';

                        }  

                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];

                        $rlt['Taxable Amount'] = '0.00';

            			$rlt['GST Amount'] = '0.00';

            			if ($rlt['is_vendor_gst_applicable'] == '1') 

            			{

            				if($per_night_price >= 8850) 

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

            				else

            					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

            				$rlt['Taxable Amount'] = $taxable_amount;  

            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

            			}

            			else

            			{

            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

            				$rlt['GST Amount'] = '0.00';

            			}

                    }

                    $result[] = $rlt;

                }

                if($is_search_by_booking_id =='1'){

                $result = array('access_token' => $token_id, 'Bookings' => $result,'type'=>$type);

                }else{

                  $result = array('access_token' => $token_id, 'Bookings' => $result);  

                }

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    // private function allHotelGstByUniqueId()

    // { 

    //     $token_id = $this->_request['access_token'];

    //     $type = $this->_request['type'];

    //     $auth_id = $this->checkTaxivaxiAdmin($token_id);

    //     $search_gst_date = $this->_request['search_gst_date'];

    //     $hotel_name = $this->_request['hotel_name'];

    //     $filter_by = $this->_request['filter_by'];

    //     $is_search_by_booking_id = $this->_request['is_search_by_booking_id'];

    //     $search_booking_id = preg_replace('/[a-zA-Z]+/', '', $this->_request['search_booking_id']);

    //     list($from_date, $to_date) = explode(' - ', $search_gst_date);

    //     if($is_search_by_booking_id =='1'){

    //     $sql=mysqli_query($this->db,"SELECT hi.*,hb.status_auth_taxivaxi,hb.is_prepaid_booking,hb.dep_datetime,hpr.payment_status from hotel_invoice `hi` INNER JOIN hotel_bookings `hb` on hi.booking_id=hb.id LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id where hb.id='$search_booking_id' limit 1");

    //      if (mysqli_num_rows($sql) > 0) {

    //         $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

    //         $status_auth_taxivaxi=$rlt['status_auth_taxivaxi'];

    //         $is_vendor_gst_applicable=$rlt['is_vendor_gst_applicable'];

    //         $is_vender_gst_verified=$rlt['is_vender_gst_verified'];

    //         $dep_datetime=$rlt['dep_datetime'];

    //         $is_vendor_gst_paid=$rlt['is_vendor_gst_paid'];

    //         $entered_in_busy=$rlt['entered_in_busy'];

    //         $gst_input_received_status=$rlt['gst_input_received_status'];

    //         $payment_status=$rlt['payment_status'];

    //         $is_prepaid_booking=$rlt['is_prepaid_booking'];

    //         $startOfLastMonth = (new DateTime('first day of last month'))->format('Y-m-d');

    //         $startOfCurrentMonth = (new DateTime('first day of this month'))->format('Y-m-d');

    //         $today = (new DateTime())->format('Y-m-d');

    //         $currentTimestamp = (new DateTime())->format('Y-m-d H:i:s');

    //         $dateCondition = "( (hb.dep_datetime >= '$startOfLastMonth' AND hb.dep_datetime < '$startOfCurrentMonth')

    //             OR 

    //             (hb.dep_datetime >= '$startOfCurrentMonth' AND hb.dep_datetime <= '$today')

    //         )";

    //         if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01') ){

    //             $type='8';

    //         }else if($is_vendor_gst_applicable == '1' && $is_vender_gst_verified == '2' && $status_auth_taxivaxi == '3' ){

    //             $type='13';

    //         }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

    //              $type='9';

    //         }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '1' && ($gst_input_received_status == '0' || $gst_input_received_status == 3) && $status_auth_taxivaxi == 3 && ($dep_datetime < $currentTimestamp)){

    //             $type = '12';

    //         }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '1' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

    //             $type = '15';

    //         }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

    //             $type = '16';

    //         }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $is_vender_gst_verified == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

    //             $type = '11';

    //         }else if($is_vendor_gst_applicable == '0'  && $entered_in_busy=='0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){

    //             $type = '14';

    //         }else if($is_vendor_gst_applicable == '0'  && $payment_status =='5' && $is_prepaid_booking == '0' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

    //             $type = '17';

    //         }else if($is_vender_gst_verified == '0'  && $entered_in_busy == '1' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){

    //             $type = '18';

    //         }

    //         }

    //       }

    //     try {

    //         if ($type == '8') {

    //                 $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                     IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,

    //                     CASE 

    //                         WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'

    //                         ELSE 'Less than 80%'

    //                     END AS payment_statuss,hpr.payment_status,

    //                     MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days

    //                     FROM hotel_bookings `hb`

    //                     inner join users `u` ON hb.user_id = u.id

    //                     left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                     left join hotels `h` on hb.hotel_id = h.id

    //                     left join admins `a` on hb.admin_id = a.id

    //                     LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

    //                     left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                     WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0

    //                     and hb.status_auth_taxivaxi = 3 

    //                     AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01' ";

    //                     if($hotel_name){

    //                         $query .= " AND hb.hotel_id = '$hotel_name'";

    //                     }

    //                     if($is_search_by_booking_id){

    //                     $query .= " AND hb.id = '$search_booking_id'";

    //                     }

    //                     $query .= " GROUP BY hb.id 

    //                     HAVING 

    //                         SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)

    //                         OR hb.is_prepaid_booking = 1

    //                     ORDER BY hb.dep_datetime DESC ";

    //         }else if ($type == '13') {

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name,SUM(DISTINCT hipbt.total_ex_tax) AS total_ex_tax,SUM(DISTINCT hipbt.paid_by_taxivaxi) AS paid_by_taxivaxi,  h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,SUM(DISTINCT hipbt.vendor_room_nights) AS vendor_room_nights , hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_gst_verified_remark,hi.vendor_gst_bill_voucher

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 left join states `s` on hi.vendor_state_id = s.id

    //                  LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2

    //                 and hb.status_auth_taxivaxi = 3 

    //                 AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .=" GROUP BY hi.gst_details_unique_id

    //                 HAVING SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8 OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //                 // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //         } 

    //         else if ($type == '9') {

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(DISTINCT hipbt.total_ex_tax) AS total_ex_tax , SUM(DISTINCT hipbt.paid_by_taxivaxi) AS paid_by_taxivaxi , h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code

    //                 ,hi.vendor_gst_bill_voucher, SUM(DISTINCT hipbt.vendor_amount_paid) AS vendor_amount_paid , hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified, SUM(DISTINCT hipbt.vendor_room_nights) AS vendor_room_nights,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id         

    //                 left join states `s` on hi.vendor_state_id = s.id

    //                  LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                  

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0

    //                 and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .= " GROUP BY hi.gst_details_unique_id

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //                 //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //         } else if ($type == '12') {

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name,  SUM(DISTINCT hipbt.total_ex_tax) AS total_ex_tax,SUM(DISTINCT hipbt.paid_by_taxivaxi) paid_by_taxivaxi , h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(DISTINCT hipbt.vendor_room_nights) vendor_room_nights 

    //                 ,SUM(DISTINCT hipbt.vendor_gst_paid) vendor_gst_paid ,hi.vendor_gst_bill_voucher, SUM(DISTINCT hipbt.vendor_amount_paid) vendor_amount_paid , hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id                    

    //                 left join states `s` on hi.vendor_state_id = s.id

    //                  LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                    

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)

    //                 and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .= " GROUP BY hi.gst_details_unique_id

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //                 // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0

    //                 // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //         } 

    //         else if ($type == '15') {

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(DISTINCT hipbt.total_ex_tax) total_ex_tax, SUM(DISTINCT hipbt.paid_by_taxivaxi) paid_by_taxivaxi , h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,

    //                  SUM(DISTINCT hipbt.vendor_gst_paid) vendor_gst_paid ,hi.vendor_gst_bill_voucher, SUM(DISTINCT hipbt.vendor_amount_paid) vendor_amount_paid , hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(DISTINCT hipbt.vendor_room_nights) vendor_room_nights 

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 left join states `s` on hi.vendor_state_id = s.id

    //                  LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1

    //                 and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .= " GROUP BY hi.gst_details_unique_id

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //         } 

    //         else if ($type == '16') {

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name,SUM(DISTINCT hipbt.total_ex_tax) total_ex_tax  , SUM(DISTINCT hipbt.paid_by_taxivaxi) paid_by_taxivaxi , h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,

    //                 SUM(DISTINCT hipbt.vendor_gst_paid) vendor_gst_paid  ,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher,SUM(DISTINCT hipbt.vendor_amount_paid) vendor_amount_paid  , hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(DISTINCT hipbt.vendor_room_nights) vendor_room_nights

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 left join states `s` on hi.vendor_state_id = s.id

    //                  LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2

    //                 and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .= " GROUP BY hi.gst_details_unique_id

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //         } 

    //         else if ($type == '11') { //verify

    //             $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, hi.total_ex_tax, SUM(DISTINCT hipbt.paid_by_taxivaxi) paid_by_taxivaxi , h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,SUM(DISTINCT hipbt.vendor_room_nights) vendor_room_nights 

    //                 ,SUM(DISTINCT hipbt.vendor_amount_paid) vendor_amount_paid  , hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_bill_voucher,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.comment

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 left join cities `c` on c.id = h.city_id

    //                 LEFT JOIN (

    //                     SELECT booking_id, SUM(paid_by_taxivaxi) AS paid_by_taxivaxi,

    //                     SUM(vendor_room_nights) AS vendor_room_nights,

    //                     SUM(vendor_amount_paid) AS vendor_amount_paid,

    //                     SUM(total_ex_tax) AS total_ex_tax,

    //                     SUM(vendor_gst_paid) AS vendor_gst_paid

    //                     FROM hotel_invoice

    //                     GROUP BY booking_id

    //                 ) hipbt ON hb.id = hipbt.booking_id

    //                 LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0

    //                 and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";

    //                 }

    //                 $query .= " GROUP BY hi.gst_details_unique_id

    //                 HAVING SUM(hpr.amount_paid) >= paid_by_taxivaxi * 0.8 OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //                 //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //         }else if ($type == '14') {

    //             if($filter_by){

    //                 $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

    //                 and hb.status_auth_taxivaxi = 3 ";

    //                 if($filter_by == '1'){

    //                     $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

    //                 }else if($filter_by == '2'){

    //                     $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

    //                 }else if($filter_by == '3'){

    //                     $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

    //                 }

    //                 if($hotel_name){

    //                     $query .= " AND hb.hotel_id = '$hotel_name'";

    //                 }

    //                 $query .= " GROUP BY hb.id 

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //             }else{

    //                 $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0

    //                 and hb.status_auth_taxivaxi = 3 

    //                 AND hb.dep_datetime < CURRENT_TIMESTAMP

    //                 AND (

    //                     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

    //                      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

    //                     OR 

    //                     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

    //                      AND hb.dep_datetime <= CURRENT_DATE)

    //                 ) ";

    //                 //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //                 if($hotel_name){

    //                     $query .= " AND hb.hotel_id = '$hotel_name'";

    //                 }

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hb.id = '$search_booking_id'";

    //                 }

    //                 $query .= " GROUP BY hb.id 

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //             }

    //         }

    //         else if ($type == '17') {

    //             if($filter_by){

    //                 $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

    //                 and hb.status_auth_taxivaxi = 3 ";

    //                 if($filter_by == '1'){

    //                     $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";

    //                 }else if($filter_by == '2'){

    //                     $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";

    //                 }else if($filter_by == '3'){

    //                     $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";

    //                 }

    //                 if($hotel_name){

    //                     $query .= " AND hb.hotel_id = '$hotel_name'";

    //                 }

    //                 $query .= " GROUP BY hb.id 

    //                 HAVING 

    //                     SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

    //                 ORDER BY hb.dep_datetime DESC";

    //             }else{

    //                 $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'

    //                 and hb.status_auth_taxivaxi = 3

    //                 AND hb.dep_datetime < CURRENT_TIMESTAMP

    //                 AND (

    //                     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

    //                      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

    //                     OR 

    //                     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

    //                      AND hb.dep_datetime <= CURRENT_DATE)

    //                 ) ";

    //                 //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //                 if($hotel_name){

    //                     $query .= " AND hb.hotel_id = '$hotel_name'";

    //                 }

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hb.id = '$search_booking_id'";

    //                 }

    //                 $query .= " GROUP BY hb.id HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)

    //                 ORDER BY hb.dep_datetime DESC";

    //             }

    //         }

    //         else if($type == '18'){

    //             $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

    //                 IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`

    //                 FROM hotel_bookings `hb`

    //                 inner join users `u` ON hb.user_id = u.id

    //                 left join hotel_invoice `hi` on hb.id=hi.booking_id

    //                 left join hotels `h` on hb.hotel_id = h.id

    //                 left join admins `a` on hb.admin_id = a.id

    //                 LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id

    //                 left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id

    //                 WHERE hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1

    //                 and hb.status_auth_taxivaxi = 3 

    //                 AND hb.dep_datetime < CURRENT_TIMESTAMP

    //                AND (

    //                     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 

    //                      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))

    //                     OR 

    //                     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 

    //                      AND hb.dep_datetime <= CURRENT_DATE)

    //                 )";

    //                 if($is_search_by_booking_id){

    //                     $query .= " AND hb.id = '$search_booking_id'";

    //                 }

    //                 $query .= " GROUP BY hb.id 

    //                 HAVING 

    //                     SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)

    //                     OR hb.is_prepaid_booking = 1

    //                 ORDER BY hb.dep_datetime DESC";

    //                 // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)

    //         }

    //         $sql = mysqli_query($this->db, $query);

    //         if (mysqli_num_rows($sql) > 0) {

    //             $result = array();

    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

    //                 $is_prepaid_booking = $rlt['is_prepaid_booking'];

    //                 if ($is_prepaid_booking) {

    //                     $rlt['amount_paid'] = 'NA';

    //                 } else {

    //                     if ($rlt['amount_paid']) {

    //                         $rlt['amount_paid'] = $rlt['amount_paid'];

    //                     } else {

    //                         $rlt['amount_paid'] = 0;

    //                     }

    //                     if ($rlt['total_amount_raised']) {

    //                         $rlt['total_amount_raised'] = $rlt['total_amount_raised'];

    //                     } else {

    //                         $rlt['total_amount_raised'] = 0;

    //                     }

    //                     if (!$rlt['request_type']) {

    //                         $rlt['request_type'] = 'Not Urgent';

    //                     }  

    //                     $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];

    //                     $rlt['Taxable Amount'] = '0.00';

    //         			$rlt['GST Amount'] = '0.00';

    //         			if ($rlt['is_vendor_gst_applicable'] == '1') 

    //         			{

    //         				if($per_night_price >= 8850) 

    //         					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);

    //         				else

    //         					$taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);

    //         				$rlt['Taxable Amount'] = $taxable_amount;  

    //         				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  

    //         			}

    //         			else

    //         			{

    //         				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];

    //         				$rlt['GST Amount'] = '0.00';

    //         			}

    //                 }

    //                 $result[] = $rlt;

    //             }

    //             if($is_search_by_booking_id =='1'){

    //             $result = array('access_token' => $token_id, 'Bookings' => $result,'type'=>$type);

    //             }else{

    //                $result = array('access_token' => $token_id, 'Bookings' => $result);  

    //             }

    //             $success = array('success' => "1", "error" => "", "response" => $result);

    //             $this->response($this->json($success), 200);

    //         } else {

    //             $response = array('success' => "0", 'error' => 'No Result Found');

    //             $this->response($this->json($response), 200);

    //         }

    //     } catch (Exception $e) {

    //         $response = array('success' => "0", 'error' => $e->getMessage());

    //         $this->response($this->json($response), 200);

    //     }

    // }

    private function getSpocWiseHotelRmAnalytics(){

    try{

        $year = $this->_request['year'];

        $month = $this->_request['month'];

        $filter_by = $this->_request['filter_by'];

        $filter_from_date = $this->_request['filter_from_date']. " 00:00:00";

        $filter_to_date = $this->_request['filter_to_date']. " 23:59:59";

        $spoc_id = $this->_request['spoc_id'];

        $query="SELECT ta.username, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS Pending,

          SUM(CASE WHEN b.status_auth_taxivaxi = '1' THEN 1 ELSE 0 END) AS Accepted,

          SUM(CASE WHEN b.status_auth_taxivaxi = '3' THEN 1 ELSE 0 END) AS Assigned,

          SUM(CASE WHEN b.status_auth_taxivaxi = '2' THEN 1 ELSE 0 END) AS Cancelled FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) ";

          if(!$year && !$month && !$filter_by){

               $query .=" AND b.arrival_datetime > now()"; 

          }

            if($year)

            $query .=" AND YEAR(b.arrival_datetime)='$year' AND MONTH(b.arrival_datetime)='$month'";

            if($filter_by == '0'){

			if( $filter_from_date == $filter_to_date){}

			else

			$query .= " AND b.booking_date between '$filter_from_date' and '$filter_to_date'";

			}	

			elseif($filter_by == '1'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.arrival_datetime between '$filter_from_date' and '$filter_to_date'";

			}elseif($filter_by == '2'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.tba_update_date between '$filter_from_date' and '$filter_to_date'";

			}elseif($filter_by == '3'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.taxivaxi_assign_time between '$filter_from_date' and '$filter_to_date'";

			}

			elseif($filter_by == '4'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.dep_datetime between '$filter_from_date' and '$filter_to_date'";

			}

		if($spoc_id){

		    $query .=" AND u.id='$spoc_id'";

		}

        $query .=" GROUP BY ta.id ORDER BY ta.username";

        $sql=mysqli_query($this->db,$query);

        $result=array();

        while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

            $result[]=$rlt;

        }

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }catch(Exception $e){

     $response = array('success' => "0", 'error' => $e->getMessage());

        $this->response($this->json($response), 200);   

    }

    }

        private function getSpocWiseTCSBookingRmAnalytics(){

        try{

            $query="SELECT ta.id, ta.username, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS Pending, SUM(CASE WHEN b.status_auth_taxivaxi = '3' AND b.taxivaxi_assign_time >= CURDATE() THEN 1 ELSE 0 END) AS Assigned FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats > 0 GROUP BY ta.id ORDER BY ta.username;";

            $sql=mysqli_query($this->db,$query);

            $result=array();

            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

                $result[]=$rlt;

            }

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        }catch(Exception $e){

        $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);   

        }   

    }

    private function getSpocWiseNonTCSBookingRmAnalytics(){

        try{

            $query="SELECT a.id, a.corporate_name, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN b.status_auth_taxivaxi = '3' AND b.taxivaxi_assign_time >= CURDATE() THEN 1 ELSE 0 END) AS assigned FROM `hotel_bookings` `b` INNER JOIN admins `a` ON b.admin_id = a.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id != 1 AND b.arrival_datetime > '2025-04-01' GROUP BY a.id HAVING pending > 0 ORDER BY `pending` DESC;";

            $sql=mysqli_query($this->db,$query);

            $result=array();

            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

                $result[]=$rlt;

            }

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        }catch(Exception $e){

        $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);   

        }   

    }

    private function getTCSBookingTBAAnalytics(){

        try{

            $query="SELECT b.city_id, c.name `city_name`, u.user_name `spoc_name`, COUNT(b.id) AS pending_bookings, SUM(b.days) AS pending_nights FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN cities `c` ON b.city_id = c.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats = 0 AND b.status_auth_taxivaxi IN (0,1) GROUP BY b.city_id HAVING pending_bookings > 0 ORDER BY `pending_bookings` DESC;";

            $sql=mysqli_query($this->db,$query);

            $result=array();

            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

                $result[]=$rlt;

            }

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        }catch(Exception $e){

        $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);   

        }   

    }

    private function getTCSTBASoftAssignBookingAnalytics(){

        try{

            $query="SELECT b.city_id, c.name `city_name`, h.hotel_name, COUNT(b.id) AS pending_bookings, SUM(b.days) AS pending_nights FROM `hotel_bookings` `b` INNER JOIN hotels `h` ON b.tba_hotel_id = h.id INNER JOIN cities `c` ON h.city_id = c.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats = 0 AND (b.is_offline = 0 AND b.booking_email = '') AND b.status_auth_taxivaxi IN (0,1) GROUP BY b.tba_hotel_id HAVING pending_bookings > 0 ORDER BY `pending_bookings` DESC";

            $sql=mysqli_query($this->db,$query);

            $result=array();

            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

                $result[]=$rlt;

            }

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        }catch(Exception $e){

        $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);   

        }   

    }

    private function getSpocWiseHotelRmAnalyticsWithTAT(){

    try{

        $spoc_id = $this->_request['spoc_id'];

        $filter_by = $this->_request['filter_by'];

        $filter_from_date = $this->_request['filter_from_date']. " 00:00:00";

        $filter_to_date = $this->_request['filter_to_date']. " 23:59:59";

        $year = $this->_request['year'];

        $month = $this->_request['month'];

        // $query="SELECT ta.username, SUM(CASE WHEN TIMESTAMPDIFF(HOUR, b.auth_accept_time, b.arrival_datetime) < 12 THEN 1 ELSE 0 END) AS `Pending (<12 Hrs)`,

        //   SUM(CASE WHEN TIMESTAMPDIFF(HOUR, b.auth_accept_time, b.arrival_datetime) >= 12 AND TIMESTAMPDIFF(HOUR, b.auth_accept_time, b.arrival_datetime) < 24 THEN 1 ELSE 0 END) AS `Pending (12-24 Hrs)`,

        //   SUM(CASE WHEN TIMESTAMPDIFF(HOUR, b.auth_accept_time, b.arrival_datetime) >= 24 THEN 1 ELSE 0 END) AS `Pending (>24 Hrs)` FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) AND b.status_auth_taxivaxi IN (0,1) WHERE b.admin_id = 1 AND (b.auth_accept_time IS NOT NULL OR b.auth_accept_time NOT LIKE '0000-00-00%' OR b.auth_accept_time != '1970-01-01%') ";

        $query="SELECT ta.id, ta.username, COUNT(CASE WHEN (

            (auth_accept_time IS NOT NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, GREATEST(auth_accept_time, tba_update_date), arrival_datetime) < 12)

            OR (auth_accept_time IS NOT NULL AND tba_update_date IS NULL AND is_tba_booking = 0 AND

             TIMESTAMPDIFF(HOUR, auth_accept_time, arrival_datetime) < 12)

            OR (auth_accept_time IS NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, tba_update_date, arrival_datetime) < 12)  ) THEN 1 END) AS `Pending (<12 Hrs)`,

            COUNT(CASE WHEN ( (auth_accept_time IS NOT NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, GREATEST(auth_accept_time, tba_update_date), arrival_datetime) BETWEEN 12 AND 24)

            OR (auth_accept_time IS NOT NULL AND tba_update_date IS NULL AND is_tba_booking = 0 AND

             TIMESTAMPDIFF(HOUR, auth_accept_time, arrival_datetime) BETWEEN 12 AND 24)

            OR (auth_accept_time IS NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, tba_update_date, arrival_datetime) BETWEEN 12 AND 24) ) THEN 1 END) AS `Pending (12-24 Hrs)`,

            COUNT(CASE WHEN ( (auth_accept_time IS NOT NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, GREATEST(auth_accept_time, tba_update_date), arrival_datetime) >= 24)

            OR (auth_accept_time IS NOT NULL AND tba_update_date IS NULL AND is_tba_booking = 0 AND

             TIMESTAMPDIFF(HOUR, auth_accept_time, arrival_datetime) >= 24)

            OR (auth_accept_time IS NULL AND tba_update_date IS NOT NULL AND

             TIMESTAMPDIFF(HOUR, tba_update_date, arrival_datetime) >= 24)

        ) THEN 1 END) AS `Pending (>24 Hrs)` FROM hotel_bookings `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.arrival_datetime > now() AND b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.status_auth_taxivaxi IN (0,1) ";

        // if(!$year && !$month && !$filter_by){

        //     $query .=" AND b.arrival_datetime > now()"; 

        // }

		if($spoc_id){

		    $query .=" AND u.id='$spoc_id'";

		}

		if($year)

        $query .=" AND YEAR(b.arrival_datetime)='$year' AND MONTH(b.arrival_datetime)='$month'";

		if($filter_by == '0'){

			if( $filter_from_date == $filter_to_date){}

			else

			$query .= " AND b.booking_date between '$filter_from_date' and '$filter_to_date'";

			}	

			elseif($filter_by == '1'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.arrival_datetime between '$filter_from_date' and '$filter_to_date'";

			}elseif($filter_by == '2'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.tba_update_date between '$filter_from_date' and '$filter_to_date'";

			}elseif($filter_by == '3'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.taxivaxi_assign_time between '$filter_from_date' and '$filter_to_date'";

			}

			elseif($filter_by == '4'){

				if( $filter_from_date == $filter_to_date){}

				else

				$query .= " AND b.dep_datetime between '$filter_from_date' and '$filter_to_date'";

			}

        $query .=" GROUP BY ta.id ORDER BY ta.username";

        $sql=mysqli_query($this->db,$query);

        $result=array();

        while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

            $result[]=$rlt;

        }

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }catch(Exception $e){

     $response = array('success' => "0", 'error' => $e->getMessage());

        $this->response($this->json($response), 200);   

    }

    }

    private function getPreviousHotelOfSameCity(){

        try{

            $city_id = $this->_request['city_id'];

            $booking_id = $this->_request['booking_id'];

            $query="SELECT DISTINCT hb2.reference_no,hb2.booking_date,h.id `hotel_id`,h.hotel_name, h.hotel_contact, ROUND(hi2.paid_by_taxivaxi / hi2.vendor_room_nights, 2) AS per_night_price, CASE WHEN hi2.is_vendor_gst_applicable = 1 THEN 'Yes' ELSE 'No' END AS gst_status

                FROM hotel_bookings hb2 INNER JOIN hotels h ON hb2.hotel_id = h.id INNER JOIN hotel_invoice hi2 ON hb2.id = hi2.booking_id

                WHERE hb2.city_id = '$city_id'

                AND hb2.id != '$booking_id' GROUP BY hb2.hotel_id ORDER BY hb2.created DESC LIMIT 3; ";

            $sql=mysqli_query($this->db,$query);

            $result=array();

            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){

                $result[]=$rlt;

            }

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        }catch(Exception $e){

        $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);   

        }

    }

    private function downloadPendingPayments()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $type = $this->_request['gst_type'];

        $download_gst_date = $this->_request['download_gst_date'];

        $filter_by = $this->_request['filter_by'];

        list($from_date, $to_date) = explode(' - ', $download_gst_date);

        $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,

        r.requested_beneficiary_name,r.requested_bank_name,r.requested_ifsc_code

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE r.payment_status IN (3,4) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'

                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime ";

        $sql = mysqli_query($this->db, $query);

        try {

            $result = array();

            $sr_no = 1;

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $rlt2 = array();

                $booking_id = $rlt['id'];

                $rlt2['Transaction Type (N – NFET, R – RTGS & I - Fund Transfer in HDFC Bank account)'] = $sr_no;

                $rlt2['Beneficiary Code (Mandatory In case of Fund Transfer only)'] = '';

                $rlt2['Beneficiary Account Number'] = "'" . $rlt['requested_account_no'] . "";

                $rlt2['Instrument Amount'] = $rlt['requested_amount'];

                $rlt2['Beneficiary Name (Upto 40 character without any special character)'] = $rlt['requested_beneficiary_name'];

                $rlt2['Drawee Location'] = '';

                $rlt2['Print Location'] = '';

                $rlt2['Bene Address 1'] = '';

                $rlt2['Bene Address 2'] = '';

                $rlt2['Bene Address 3'] = '';

                $rlt2['Bene Address 4'] = '';

                $rlt2['Bene Address 5'] = '';

                $rlt2['Instruction Reference Number'] = '';

                $rlt2['Customer Reference Number(Which needs to be reflected in statement upto character upto 20)'] = $rlt['reference_no'];

                $rlt2['Payment details 1'] = '';

                $rlt2['Payment details 2'] ='';

                $rlt2['Payment details 3'] = '';

                $rlt2['Payment details 4'] = '';

                $rlt2['Payment details 5'] = '';

                $rlt2['Payment details 6'] = '';

                $rlt2['Payment details 7'] = '';

                $rlt2['Cheque Number'] = '';

                $rlt2['Chq / Trn Date (DD/MM/YYYY)'] = '';

                $rlt2['MICR Number'] = '';

                $rlt2['IFSC Code'] = $rlt['requested_ifsc_code'];

                $rlt2['Bene Bank Name'] = $rlt['requested_bank_name'];

                $rlt2['Bene Bank Branch Name'] = '';

                $rlt2['Beneficiary email id'] = '';

                $rlt2['Payment Details'] = $rlt['requested_account_no'];

                $rlt2['Payment Request Date'] = $rlt['requested_date_of_payment'];

                $sr_no++;

                array_push($result, $rlt2);

            }

            if (count($result) > 0) {

                $response = array('success' => "1", 'Bookings' => $result);

                $this->response($this->json($response), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    public function softAssignHotelForBooking()

    {

        try{

            $token_id = $this->_request['access_token'];

            $admin = $this->checkTaxivaxiAdmin($token_id);

            $booking_id = $this->_request['booking_id'];

            $hotel_id = $this->_request['hotel_id'];

            mysqli_query($this->db,"UPDATE hotel_bookings SET tba_hotel_id='$hotel_id' where id='$booking_id'");

            if (mysqli_error($this->db)) {

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }else{

                mysqli_query($this->db, "INSERT INTO hotel_soft_assign_log(booking_id,hotel_id,assign_by,assign_at) VALUES ('$booking_id','$hotel_id','$admin',NOW())");

                $success = array('success' => "1", "error" => 0, "message" => "Hotel Soft Assign Successfully." );

                $this->response($this->json($success), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    
    
    private function acceptmultipleRequest()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $bookings = $this->_request['bookings'];

        

        try {

            $idsss = explode(",", $bookings);

            foreach ($idsss as $id) {

                $id = trim($id);

                $query_paid2 = "UPDATE hotel_payment_requests SET accept_request = 1,accepted_by  = '$auth_id',accepted_date=NOW()  WHERE id=" . $id;

                mysqli_query($this->db, $query_paid2);

                mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Accept',NOW(),'','$auth_id')");


            }

            $success = array(

                'success' => "1",

                'message' => "Payment Request Accepted Successfully",

                'error' => '',

            );

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

}

// Initiiate Library

$api = new HOTELS;

$api->processApi();