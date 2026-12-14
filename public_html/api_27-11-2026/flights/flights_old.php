<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require '../pdfcrowd.php';
require_once '../tcpdf/tcpdf.php';
include "../common.php";
include "../chat-api.php";
include "mail_templates.php";
include "ct_mail_templates.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
// require_once '../phpMailer/class.phpmailer.php';

//define("BASE_URL_IMG", "http://taxivaxi.localhost/images/");
//define("BASE_URL_IMG","http://business.tv/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("FLIGHT_TICKET_BASE", "https://corporate.taxivaxi.com/images/flight_tickets/");

define("TAXIVAXI_FLIGHT_NUMBER", "8010412355, 8178001970");
define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");
define("TAXIVAXI_FLIGHT_EMAILS", "flight@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

require '../../../vendor/autoload.php';

use Aws\S3\ObjectUploader;
use Aws\S3\S3Client;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

class FLIGHTS extends REST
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
        $base_url = "https://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $http = "https://";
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

    public function createTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Taxivaxi Flight Ticket</title>
        </head>
        <body style="font-family: Arial, Helvetica, sans-serif;">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td>
                            <table style="background-color: #ffffff;
                            width: 100%;font-family: Arial, Helvetica, sans-serif;
                            margin-left: auto; margin-right: auto;">
                                <tbody>

                                    <tr>
                                        <td>
                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                <tbody>
                                                    <tr>
                                                        <td style=" width: 60%;background-color:#ffffff;
        font-size: 10px;
        border: 11px solid #ffffff;">TaxiVaxi<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:info@taxivaxi.com">info@taxivaxi.com</a><br>+911244234958<br></td>
                                                        <td style="width: 40%;background-color:#ffffff;
        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                                        </tr>
                                                        <tr><td style="background-color:#ffffff;"></td></tr>
                                                        <tr>
                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                        </td>
                                    </tr><hr>
                                    <tr>
                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">
                                            </td>
                                    </tr>

                                    <tr style="width: 100%;">
                                                    <td style="width: 100%;">
                                                            <table style="width: 100%;">
                                                            <tbody>
                                                                    <tr style="width: 100%;">
                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>TaxiVaxi Booking ID</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>
                                                                    </tr>
                                                                    <tr style="width: 100%;">
                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>
                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';
                if ($no_of_stops > 1) {
                    $html = $html . '[' . $no_of_stops . ' Stops]';
                } else if ($no_of_stops >= 1) {
                    $html = $html . '[' . $no_of_stops . ' Stop]';
                } else {
                    $html = $html . '[Non-Stop]';
                }$html = $html . '</td>
                                                                </tr>
                                                                </tbody>
                                                </table></td></tr>';

                foreach ($People as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    if ($record_index > 1) {
                        $html .= '<tr style="page-break-after: always;">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr> <tr>
                                            <td>
                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                    <tbody>
                                                        <tr>
                                                        <td style="width: 100%;background-color:#ffffff;
                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                                            </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                            <tr>
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    } else {
                        $html .= '<tr style="">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    }
                    $html = $html . '<tr style="width: 100%; ">
                                                            <td style="width: 100%;border-left:12px solid #ffffff" >
                                                                <table style="width: 100%;">
                                                                <thead>
                                                                    <tr>
                                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                        background-color: #ffa900;line-height:19px;height:22px;
                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;
                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>
                                                                    </tr>
                                                                </thead>

                                                            <tbody>
                                                            <tr>
                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>
                                                        </tr>
                                                        <tr>
                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>
                                                    </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    </tr>
                                                    <tr>
                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';

                    foreach ($flights as $i => $flight) {
                        $html = $html . '<tr style="width: 100%;">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #ffa900;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>
                                                                            </i>
                                                                        </td>

                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #ffa900;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                            <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                    }
                    if ($rlt['trip_type'] == 'Round Trip') {
                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';

                        foreach ($return_flights as $j => $flight) {
                            $html = $html . '<tr style="width: 100%;" nobr="true">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #ffa900;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>
                                                                            </i>
                                                                        </td>
                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #ffa900;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                        }
                    }
                }

                $html = $html . '<tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr style="background-color:#f7f7cb">
                                                    <td style="width:100%">
                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>
                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>
                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>
                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>
                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>
                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>
                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>
                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>
                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>
                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>
                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';
                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);
                $html .= '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                <tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:100%"><img src="avoid_things.png" width="800px"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="4" style="font-size: 11px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #ffa900;height:22px;line-height:19px;display:block;vertical-align:top;
                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;width: 25%;
                                                        padding: 8px;text-align: center;"><img src="image1.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image2.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image3.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image4.png" width="50px"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
                                                            Check-in online for free 48 hr to 60 min before flight.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Reach the airport to allow yourself sufficient time for necessary procedures.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Drop your bags and proceed for boarding.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>
                                                    </tr>
                                                    <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr >
                                                </thead>
                                                <tbody>
                                                <tr>
                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">
                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
                                                        <img alt="state_itinerary.png" src="state_wise_regulation.png" width="auto">
                                                    </a>
                                                </td>
                                            </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr style="page-break-after:always">
                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
                            </tr><tr>
                            <td>
                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                    <tbody>
                                        <tr>
                                        <td style="width: 100%;background-color:#ffffff;
                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="200"></td>
                                            </tr>


                                    </tbody>
                                </table>
                            </td>
                        </tr>
                            <tr>
                            <td style=" background-color: #ffffff;
                                height: 4px;" class="blueline"></td>
                            </tr>

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #ffa900;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>

                                                        </tr>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
                                                        padding: 8px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                    <td style="text-align: center; padding: 68px;">
                                                    <img src="information.png" style="display: inline-block;">
                                                </td>
                                                        <td style="padding: 90px;">
                                                            <img src="airseva_app.png" style="display: inline-block;">
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >


                                    <tr nobr="true">
                                    <td style="width: 100%; padding-left: 0;">
                                    <table style="width: 100%;">
                                        <tbody>';
                if ($is_voucher == '0') {
                    $html = $html . '<tr>
                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">
                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                            <thead>
                                                                <tr>
                                                                    <th colspan="3" style="font-size: 10px;
                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
                                                                        &nbsp;<strong>Fare Summary</strong>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Airfare Charges
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
                                                                        </td>
                                                                    </tr>

                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            &nbsp;&nbsp;GST/K3
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
                                                                        </td>
                                                                    </tr>';

                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Seat Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }
                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;padding-left:8px;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Meal Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Date Change Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=
                        0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Extra Baggage Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Fast Forward Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            VIP Service Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {
                        $html = $html . '<tr>
                                                                            <td
                                                                                style="font-size: 10px;width:50%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Client Cancellation Paid
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                                INR
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '
                                                                            </td>
                                                                        </tr>';
                    }

                    $html = $html . '

                <tr>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    Others
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    INR
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
                    </td>
            </tr><tr>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            Total Fare
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>

                                                    </tr>';
                }
                $html = $html . '</tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >

                                    <tr>
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #ffa900;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>info@taxivaxi.com</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                <tr>
                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                <tr style="padding-top: 90px;">
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">
                                                    <img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" style="width: 190px;text-aligh:center;"> </td>
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
                                                            font-weight: normal;line-height:15px;text-align: center;">
                                                            Copyright ' . date("Y") . ' TaxiVaxi All rights reserved.
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style=" background-color: #f1f1f1;
                                                        height: 4px;" class="blueline"></td>
                                                    </tr >
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </body>
        </html>';
        return $html;
    }

    public function createCotravTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Cotrav Flight Ticket</title>
        </head>
        <body style="font-family: Arial, Helvetica, sans-serif;">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td>
                            <table style="background-color: #ffffff;
                            width: 100%;font-family: Arial, Helvetica, sans-serif;
                            margin-left: auto; margin-right: auto;">
                                <tbody>

                                    <tr>
                                        <td>
                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                <tbody>
                                                    <tr>
                                                        <td style=" width: 60%;background-color:#ffffff;
        font-size: 10px;
        border: 11px solid #ffffff;">Cotrav<br>BAI Infosolutions Private Limited<br>6th floor, Unit no. 603 Global Business Park,<br>Tower B, Gurugram Haryana 122002<br><a href="mailto:bookings@cotrav.co">bookings@cotrav.co</a><br>+911244234958<br></td>
                                                        <td style="width: 40%;background-color:#ffffff;
        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                                        </tr>
                                                        <tr><td style="background-color:#ffffff;"></td></tr>
                                                        <tr>
                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                        </td>
                                    </tr><hr>
                                    <tr>
                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">
                                            </td>
                                    </tr>

                                    <tr style="width: 100%;">
                                                    <td style="width: 100%;">
                                                            <table style="width: 100%;">
                                                            <tbody>
                                                                    <tr style="width: 100%;">
                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>Cotrav Booking ID</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>
                                                                    </tr>
                                                                    <tr style="width: 100%;">
                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>
                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';
                if ($no_of_stops > 1) {
                    $html = $html . '[' . $no_of_stops . ' Stops]';
                } else if ($no_of_stops >= 1) {
                    $html = $html . '[' . $no_of_stops . ' Stop]';
                } else {
                    $html = $html . '[Non-Stop]';
                }$html = $html . '</td>
                                                                </tr>
                                                                </tbody>
                                                </table></td></tr>';

                foreach ($People as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    if ($record_index > 1) {
                        $html .= '<tr style="page-break-after: always;">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr> <tr>
                                            <td>
                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                    <tbody>
                                                        <tr>
                                                        <td style="width: 100%;background-color:#ffffff;
                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                                            </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                            <tr>
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    } else {
                        $html .= '<tr style="">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    }
                    $html = $html . '<tr style="width: 100%; ">
                                                            <td style="width: 100%;border-left:12px solid #ffffff" >
                                                                <table style="width: 100%;">
                                                                <thead>
                                                                    <tr>
                                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                        background-color: #785eff;line-height:19px;height:22px;
                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;
                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>
                                                                    </tr>
                                                                </thead>

                                                            <tbody>
                                                            <tr>
                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>
                                                        </tr>
                                                        <tr>
                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>
                                                    </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    </tr>
                                                    <tr>
                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';

                    foreach ($flights as $i => $flight) {
                        $html = $html . '<tr style="width: 100%;">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #785eff;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>
                                                                            </i>
                                                                        </td>

                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #785eff;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                            <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                    }
                    if ($rlt['trip_type'] == 'Round Trip') {
                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';

                        foreach ($return_flights as $j => $flight) {
                            $html = $html . '<tr style="width: 100%;" nobr="true">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #785eff;line-height:19px;height:22px;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>
                                                                            </i>
                                                                        </td>
                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #785eff;line-height:19px;height:22px;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                        }
                    }
                }

                $html = $html . '<tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr style="background-color:#f7f7cb">
                                                    <td style="width:100%">
                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>
                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>
                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>
                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>
                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>
                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>
                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>
                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>
                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>
                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>
                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';
                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);
                $html .= '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                <tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                            background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:100%"><img src="avoid_things.png" width="800px"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="4" style="font-size: 11px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #785eff;height:22px;line-height:19px;display:block;vertical-align:top;
                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;width: 25%;
                                                        padding: 8px;text-align: center;"><img src="image1.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image2.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image3.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image4.png" width="50px"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
                                                            Check-in online for free 48 hr to 60 min before flight.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Reach the airport to allow yourself sufficient time for necessary procedures.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Drop your bags and proceed for boarding.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>
                                                    </tr>
                                                    <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr >
                                                </thead>
                                                <tbody>
                                                <tr>
                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">
                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
                                                        <img alt="state_itinerary.png" src="state_wise_regulation.png" width="auto">
                                                    </a>
                                                </td>
                                            </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr style="page-break-after:always">
                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
                            </tr><tr>
                            <td>
                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                    <tbody>
                                        <tr>
                                        <td style="width: 100%;background-color:#ffffff;
                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" width="200"></td>
                                            </tr>


                                    </tbody>
                                </table>
                            </td>
                        </tr>
                            <tr>
                            <td style=" background-color: #ffffff;
                                height: 4px;" class="blueline"></td>
                            </tr>

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #785eff;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>

                                                        </tr>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
                                                        padding: 8px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                    <td style="text-align: center; padding: 68px;">
                                                    <img src="information.png" style="display: inline-block;">
                                                </td>
                                                        <td style="padding: 90px;">
                                                            <img src="airseva_app.png" style="display: inline-block;">
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >


                                    <tr nobr="true">
                                    <td style="width: 100%; padding-left: 0;">
                                    <table style="width: 100%;">
                                        <tbody>';
                if ($is_voucher == '0') {
                    $html = $html . '<tr>
                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">
                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                            <thead>
                                                                <tr>
                                                                    <th colspan="3" style="font-size: 10px;
                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
                                                                        &nbsp;<strong>Fare Summary</strong>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Airfare Charges
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
                                                                        </td>
                                                                    </tr>

                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            &nbsp;&nbsp;GST/K3
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
                                                                        </td>
                                                                    </tr>';

                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Seat Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }
                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;padding-left:8px;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Meal Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Date Change Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=
                        0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Extra Baggage Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Fast Forward Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            VIP Service Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {
                        $html = $html . '<tr>
                                                                            <td
                                                                                style="font-size: 10px;width:50%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Client Cancellation Paid
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                                INR
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '
                                                                            </td>
                                                                        </tr>';
                    }

                    $html = $html . '

                <tr>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    Others
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    INR
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
                    </td>
            </tr><tr>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            Total Fare
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>

                                                    </tr>';
                }
                $html = $html . '</tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >

                                    <tr>
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #785eff;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;text-align:center"> BAI INFOSOLUTIONS PRIVATE LIMITED<br>Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.<br>+911244234958<br>bookings@cotrav.co</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                <tr>
                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                <tr style="padding-top: 90px;">
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">
                                                    <img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" style="width: 190px;text-aligh:center;"> </td>
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
                                                            font-weight: normal;line-height:15px;text-align: center;">
                                                            Copyright ' . date("Y") . ' Cotrav All rights reserved.
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style=" background-color: #f1f1f1;
                                                        height: 4px;" class="blueline"></td>
                                                    </tr >
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </body>
        </html>';
        return $html;
    }

    public function createTicketHTML_b($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 0)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
	<html lang="en">
	<head>
	<!-- Required meta tags -->
	<meta charset="utf-8">

	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">

	<title>Taxivaxi Flight Ticket</title>
	<style>
	</style>
	</head>
	<body style="font-family: Arial, Helvetica, sans-serif;">
	<table class="main" style="border: 20px solid #ffffff;
	width: 100%;">
		<tbody>
			<tr>
				<td>
					<table class="mainbody" style="background-color: #ffffff;
					width: 655px;font-family: Arial, Helvetica, sans-serif;
					margin-left: auto;
					margin-right: auto;
					border: 3px solid #ffffff;">
						<tbody>
							<tr>
								<td style=" background-color: #FBB923;border-left:16px solid #ffffff;border-right:6px solid #ffffff;width:100%;
								height: 4px;font-family: Arial, Helvetica, sans-serif;" class="blueline"></td>
							</tr>
							<tr>
								<td>
									<table class="table1" style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
										<tbody>
											<tr>
												<td class="img1" style="width: 40%;background-color:#ffffff;
												border: 10px solid #ffffff;"><img src="https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png" width="150"></td>

											</tr>
										</tbody>
									</table>
								</td>
							</tr>';

        $html = $html . '<tr style="width: 100%;">
								<td style="width: 100%;">
									<table style="width: 100%;">';
        foreach ($flights as $flight) {
            $html = $html . '
										<thead>
										<tr>
										<td style=" background-color: #ffffff;
										height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
										</td>
									</tr >
											<tr>
												<th colspan="7" style="font-size: 11px;width: 100%;
												font-weight: normal;font-family: Arial, Helvetica, sans-serif;
												background-color: #dadada;line-height:19px;height:22px;
												border: 1px solid #000000;display: block; vertical-align: top;
												padding: 8px;">
										 Airline Details </th>
											</tr>
										</thead>

										<tbody>

											<tr>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Airline Name </td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Airline Number
												</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Flight Number
												</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Class</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Baggage Policy For Check-in</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">Baggage Policy for Cabin</td>
											</tr>


				<tr>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['pnr_no'] . '</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
											</tr>


											<tr>
											<td style=" background-color: #ffffff;
											height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
											</td>
										</tr >

											<tr>
											<th colspan="6" style="font-size: 11px;width: 100%;
											font-weight: normal;font-family: Arial, Helvetica, sans-serif;
											background-color: #dadada;line-height:19px;height:22px;
											border: 1px solid #000000;display: block; vertical-align: top;
											padding: 8px;">
											Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</th>
										</tr>
									</thead>

									<tbody>

								<tr>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Departure Date</td>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Departure Time</td>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Departure From</td>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Arrival Date</td>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Arrival Time</td>
									<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
									font-weight: 600;line-height:20px;
									padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">Arrival To</td>
								</tr>

								<tr>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>

												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['to_city'] . '</td>
											</tr>';
        }

        $html = $html . '
			<tr>
			<td style=" background-color: #ffffff;
			height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
			</td>
		</tr >

			<tr>
			<th colspan="7" style="font-size: 11px;width: 100%;
			font-weight: normal;font-family: Arial, Helvetica, sans-serif;
			background-color: #dadada;line-height:19px;height:22px;
			border: 1px solid #000000;display: block; vertical-align: top;
			padding: 8px;">
			Passenger Details </th>
		</tr>
	</thead>

	<tbody>

	<tr>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Passenger Name</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Passenger Mobile</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Flight No</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Seat No</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">E.Ticket No</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">Add Ons</td>
	<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
	font-weight: 600;line-height:20px;
	padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">Web Check-In</td>
	</tr>';

        foreach ($flights as $flight) {
            foreach ($People as $people) {
                $total_records = count($People);
                $record_index = array_search($people, $People) + 1;
                $html = $html . '<tr>
				<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $people['people_name'] . '</td>
				<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $people['people_contact'] . '</td>
				<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
				<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>

				<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
				<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
				font-weight: 600;line-height:20px;
				padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> </td>
			</tr>';
            }
        }
        $html = $html . '</tbody>
										</table>
								</td></tr>';

        if ($rlt['trip_type'] == 'Round Trip') {
            $html .= "<hr><hr>";
            foreach ($return_flights as $flight) {
                foreach ($rlt['People'] as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    $html = $html . '<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
						</tr>
							<tr >
								<td style="width: 100%;">
									<table style="width: 100%;">
										<thead>
											<tr>
												<th style="font-size: 11px;width: 40%;
												font-weight: normal;
												background-color: #dadada;
												border: 1px solid #dadada;height:10px;line-height:10px;
												padding: 8px;"> ' .
                    $flight['flight_name'] .
                    ' - ' . $record_index . '/' . $total_records . '</th>
												<th style="font-size: 11px;width: 30%;
												font-weight: normal;
												background-color: #FBB923;color: #ffffff;
												border: 1px solid #ffffff;line-height:19px;height:22px;
												padding: 8px;"><a href="' . $airlineDetails[0]['check_in_link'] . ' " target="_blank" style="text-decoration:none;color:#ffffff">Check-in Now</a></th>
												<th style="font-size: 11px;width: 30%;
												font-weight: normal;color: #ffffff;
												background-color: #FBB923;
												border: 1px solid #ffffff;line-height:19px;height:22px;
												padding: 8px;"><a href="' . $airlineDetails[0]['flight_status_link'] . ' " target="_blank" style="text-decoration:none;color:#ffffff">Flight Status</a></th>
											</tr>
							   </thead>
							   <tbody>
											<tr style="">
												<td style="font-size: 10px;
												font-weight: 600;line-height:19px;height:22px;
												padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . $people['people_name'] . '</td>
												<td colspan="2"  style="font-size: 11px;
												font-weight: 600;line-height:20px;
												padding: 8px;border-bottom:1px solid #dadada;border-right:1px solid #dadada;"><img src=""></td>
											</tr>
										</thead>
									</table>
								</td>
							</tr>
							<tr style="width: 100%;">
									<td style="width: 100%;">
										<table style="width: 100%;">
											<thead>
												<tr>
													<th colspan="7" style="font-size: 11px;width: 100%;
													font-weight: normal;
													background-color: #dadada;
													border: 1px solid #dadada;height:22px;line-height:19px;
													padding: 8px;">' .
                    $flight['flight_name'] . '  ' . $record_index . '/' . $total_records . '</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">Date</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">From (Terminal)</td>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">Departs</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">Flight Number
													</td>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">Check-in/Bag
																drop closes</td>
												   <td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">Arrives</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;border-right:1px solid #dadada;">Via</td>
												</tr>
												<tr>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . $flight['from_city'] . '</td>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . date('H:i:s', strtotime($flight['departure_datetime'])) . '</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . $flight['flight_no'] . '</td>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . date('H:i:s', strtotime('+1 hour', strtotime(date('M d, Y', strtotime($flight['departure_datetime']))))) . '</td>
													<td style="font-size: 10px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;">' . date('H:i | (M d,Y)', strtotime($flight['arrival_datetime'])) . '</td>
													<td style="font-size: 11px;
													font-weight: 600;line-height:20px;
													padding: 8px;border-bottom:1px solid #dadada;border-left:1px solid #dadada;border-right:1px solid #dadada;">' . $flight['to_city'] . '</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>';
                }
            }
        }

        $html = $html . '<tr>
							<td style=" background-color: #ffffff;width:100%;
							height: 4px;" class="blueline"></td>
						</tr>
						<tr>
							<td style="width: 100%;">
								<table style="width: 100%;">
								<thead>
								<tr>
									<th colspan="4" style="font-size: 11px;width: 100%;
									font-weight: normal;font-family: Arial, Helvetica, sans-serif;
									background-color: #dadada;height:22px;line-height:19px;display:block;vertical-align:top;
									padding: 8px;"><strong>Important Notice</strong></th>
								</tr>
							</thead>
									<tbody>
										<tr>
											<td colspan="2" style=" background-color: #ffffff;
											height: 4px;" class="blueline"></td>
										</tr>
										<tr>
											<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
											font-weight: 600;line-height:20px;
											padding: 8px;"><img src="avoid_things.png" width="auto"></td>
											<td style="font-size: 10px;
											font-weight: 600;line-height:20px;
											padding: 8px;"><img src="avoid_things.png" width="auto"></td>
										</tr>
									</tbody>
								</table>
							</td>
						</tr>
						<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
						</tr >
						<tr>
								<td style="width: 100%;">
									<table style="width: 100%;">
										<thead>
											<tr>
												<th colspan="4" style="font-size: 11px;width: 100%;
												font-weight: normal;font-family: Arial, Helvetica, sans-serif;
												background-color: #dadada;height:22px;line-height:19px;display:block;vertical-align:top;
												padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
											</tr>
										</thead>
										<tbody>
										<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
						</tr >
											<tr>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;width: 25%;
												padding: 8px;text-align: center;"><img src="image1.png" width="50px"></td>
												<td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;text-align: center;"><img src="image2.png" width="50px"></td>
												<td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;text-align: center;"><img src="image3.png" width="50px"></td>
												<td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;
												padding: 8px;text-align: center;"><img src="image4.png" width="50px"></td>
											</tr>
											<tr>
												<td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
												<td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
												<td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
												<td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
											</tr>
											<tr>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
													Check-in online for free 48 hr to 60 min before flight.
												</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
													Reach the airport to allow yourself sufficient time for necessary procedures.
												</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
													Drop your bags and proceed for boarding.
												</td>
												<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
											</tr>
										</tbody>
									</table>
								</td>
							</tr>

							<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
							</tr >
							<tr>
								<td style="width: 100%;">
								<table style="width: 100%;">
								<thead>
								  <tr>
									<th style="font-size: 11px; width: 100%;font-family: Arial, Helvetica, sans-serif; font-weight: normal; background-color: #dadada; height:22px;line-height: 19px;display:block;vertical-align:top; padding: 8px;">Travel and Baggage Information</th>
								  </tr>
								</thead>
								<tbody>
									<tr>
									<td style=" background-color: #ffffff;
									height: 4px;" class="blueline"></td>
									</tr>
								  <tr>
									<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif; font-weight: 600; line-height: 20px; padding: 8px;">
									•&nbsp;For more information on Baggage Policy, please <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " >click here</a>
									</td>
								  </tr>


								</tbody>
							  </table>
								</td>
							</tr>

							<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
						</tr >

						<tr>
								<td style="width: 100%;">
									<table style="width: 100%;">
										<thead>
											<tr>
												<th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
												font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
												padding: 8px;text-align: center;">For Your Benefits</th>
											</tr>
											<tr>
											<td style=" background-color: #ffffff;
											height: 4px;" class="blueline"></td>
										</tr >
										</thead>
										<tbody>
										<tr>
										<td style="font-size: 10px;line-height:20px;padding: 8px;text-align: center;">
											<a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
												<img alt="image" src="state_wise_regulation.png" width="auto">
											</a>
										</td>
									</tr>
										</tbody>
									</table>
								</td>
							</tr>

							<tr>
							<td style=" background-color: #ffffff;
							height: 4px;page-break-after: always;" class="blueline"></td>
							</tr>

						<tr>
								<td style="width: 100%;">
									<table style="width: 100%;">
										<thead>
											<tr>
												   <th style="font-size: 11px;width: 100%;
												font-weight: normal;font-family: Arial, Helvetica, sans-serif;
												background-color: #dadada;height:22px;line-height:19px;vertical-align:top;"><strong>For your information<strong></th>

												</tr>
											<tr>
												<th colspan="2" style="font-size: 11px;width: 100%;
												font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
												background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
												padding: 8px;"></th>
											</tr>
										</thead>
										<tbody>
											<tr>
											<td style="text-align: center; padding: 68px;">
											<img src="information.png" style="display: inline-block;">
										  </td>
												<td style="padding: 90px;">
													<img src="airseva_app.png" style="display: inline-block;">
												</td>
											</tr>
										</tbody>
									</table>
								</td>
							</tr>

							<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
							</tr >


							<tr>
							<td style="width: 100%; padding-left: 0;">
							  <table style="width: 100%;">
								<tbody>
											<tr>
												<td style="width:50%;font-size: 11px;font-weight: 600;line-height:15px;margin-left:0;">
												<table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
													<thead>
														<tr>
															<th colspan="3" style="font-size: 11px;
															font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
																&nbsp; <strong>Fare Summary</strong>
															</th>
														</tr>
													</thead>
													<tbody>
															<tr>
																<td style="font-size: 11px;width:50%;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
																	Airfare Charges
																</td>
																<td style="font-size: 11px;width:25%;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
																	INR
																</td>
																<td style="font-size: 11px;width:25%;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
																' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
																</td>
															</tr>



															<tr>
																<td style="font-size: 11px;width:50%;padding-left:8px;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
																	&nbsp;&nbsp;GST/K3
																</td>
																<td style="font-size: 11px;width:25%;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
																	INR
																</td>
																<td style="font-size: 11px;width:25%;
																font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
																' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
																</td>
															</tr>

															<tr>
															<td style="font-size: 11px;
															font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
															&nbsp;&nbsp;Others
															</td>
															<td style="font-size: 11px;
															font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
															&nbsp;&nbsp;INR
															</td>
															<td style="font-size: 11px;
															font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
															' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
															</td>
														</tr>

															<tr>
																<td style="font-size: 11px;
																font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
																	Total Fare
																</td>
																<td style="font-size: 11px;
																font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
																	INR
																</td>
																<td style="font-size: 11px;
																font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
																' . $this->toLocalNumberFormat($rlt['total']) . '
																</td>
															</tr>
														</tbody>
													</table>
												</td>
												<td style="font-size: 11px;
												font-weight: 600;line-height:20px;padding: 8px;">
													<table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
														<thead>
															<tr>
																<th style="font-size: 10px;
																font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
																	<strong>Contact Information</strong>
																</th>
															</tr>
														</thead>
														<tbody>
															<tr>
																<td style="font-size: 10px;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;">
																	Address : Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS <br>    PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.
																</td>
															</tr>
															<tr>
																<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;">
																	Company Name : BAI INFOSOLUTIONS PRIVATE LIMITED
																</td>
															</tr>
															<tr>
																<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;">
																	Home Phone : 91*9881102875
																</td>
															</tr>
															<tr>
																<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;">
																	Other Phone : 91*9881102875
																</td>
															</tr>
															<tr>
																<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;">
																	Alt Phone : 91*9881102875
																</td>
															</tr>
															<tr>
																<td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
																font-weight: normal;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-bottom: 1px solid #dadada;;border-right: 1px solid #dadada;">
																	Email : <a href="#">vinod@taxivaxi.com</a>
																</td>
															</tr>

														</tbody>
													</table>
												</td>
											</tr>
										</tbody>
									</table>
								</td>
							</tr>

							<tr>
							<td style=" background-color: #ffffff;
							height: 4px;" class="blueline"></td>
							</tr >

							<tr>
								<td style="width: 100%;">
									<table style="width: 100%;">
										<thead>
											<tr>
												<th colspan="2" style="font-size: 11px;width: 100%;
												font-weight: 600;font-family: Arial, Helvetica, sans-serif;
												background-color: #dadada;line-height:19px;height:22px;display:block;vertical-align:top;
												padding: 8px;">Tower B, 6th floor, Unit no. 603, GLOBAL BUSINESS PARK, Sikanderpur, Sector 26, Gurugram, Haryana 122002.</th>
											</tr>
										</thead>
										<tbody>
											<tr style-" padding-top:90px;">
												<td style="font-size: 11px;background-color: #f1f1f1;width: 100%;
												font-weight: 600;font-family: Arial, Helvetica, sans-serif;line-height:15px;padding: 8px;text-align: center;">
													<img src="" style="width:70px;">
												</td>
											</tr>
											<tr>
											<td style="font-size: 11px;background-color: #f1f1f1;
											font-weight: normal;line-height:15px;padding: 8px;text-align: center;">
												<a href="' . $airlineDetails[0]['check_in_link'] . ' " style="color:#666;text-decoration: underline;" target="_blank">Check-in</a> |
												<a href="' . $airlineDetails[0]['faqs_link'] . ' "  style="color:#666;text-decoration: underline;">FAQs</a>

											</td>
										  </tr>
										  <tr>
											<td style=" background-color: #f1f1f1;
											height: 4px;" class="blueline"></td>
										</tr >
											<tr>
												<td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
												font-weight: normal;line-height:15px;padding: 8px;text-align: center;">
													Copyright ' . date("Y") . ' TaxiVaxi All rights reserved.
												</td>
											</tr>
											<tr>
												<td style=" background-color: #f1f1f1;
												height: 4px;" class="blueline"></td>
											</tr >
										</tbody>
									</table>
								</td>
							</tr>

						</tbody>
					</table>
				</td>
			</tr>
		</tbody>
	</table>

	</body>
	</html>';
        return $html;
    }

    public function createTravelParoTicketHTML($rlt, $flights)
    {
        $booking_ref_no = $rlt['reference_no'];
        $assign_time = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '
				<!DOCTYPE html>
			<html>
			<head>
				<title>Airline Ticket</title>
				</head>
			<body style="padding: 10px; padding-bottom: 10px">
				<div style="font-size:9px; min-height: 100%; position: relative;">
					<div class="head-img">
						<img src="tp-head-format.png">
					</div>


						<table border="1" width="100%" cellspacing="0" cellpadding="3">
							<tbody>

								<tr align="center">
									<td colspan="4">
										<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Airline Ticket</p>
									</td>
								</tr>

								<tr>
									<td style="width:35%;">
										<p style="margin:0;padding-left:5px;">PAROTRAVEL Infosolutions Private Limited<br>
											New Delhi<br>
											India
										</p>
									</td>
									<td align="center" style="width:30%;">
										<p style="font-size: 34px;padding-left: 0 !important;margin:15px;">E-Ticket</p>
									</td>
									<td width="35%;">
										<table width="100%" style="font-size:8px;">
											<tbody>
												<tr>
													<th align="left" width="40%;">GSTIN : </th>
													<td width="60%;">07AAJCP3829J1Z2</td>
												</tr>
												<tr>
													<th align="left">Pan Number : </th>
													<td>AAJCP3829J</td>
												</tr>
												<tr>
													<th align="left">CIN Number : </th>
													<td>U63030DL2017PTC322477</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>

								<tr align="center">
									<td colspan="3">
										<p>Issue Date: ' . $assign_time . '</p>
									</td>
								</tr>

								<tr align="center">
									<td colspan="3">
										<p>[ ' . $str_stops . ' ] | <b>' . $rlt['seat_type'] . '</b></p>
									</td>
								</tr>
							</tbody>
						</table>';

        foreach ($flights as $flight) {
            $html .= '<table border="0" width="100%" cellpadding="0" cellspacing="0">
						<tbody>
							<tr style="height:20px;">
								<td colspan="5" style=""></td>
							</tr>
							<tr>
								<th align="left" style="font-weight: bold">Airline Name</th>
								<th align="left" style="font-weight: bold">Flight Number</th>
								<th align="left" style="font-weight: bold">Ticket Number</th>
								<th align="left" style="font-weight: bold">From</th>
								<th align="left" style="font-weight: bold">To</th>
							</tr>

							<tr>
								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_name'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['flight_no'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $rlt['ticket_number'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['from_city'] . '</td>
								<td style="padding: 4px;padding-left: 0;">' . $flight['to_city'] . '</td>
							</tr>
							<tr style="height:10px;">
								<td colspan="5" style="border-top: 1px dotted #444;padding-right: 0 !important;"></td>
							</tr>
							<tr>
								<th align="left" style="font-weight: bold">Passenger Name</th>
								<th align="left" style="font-weight: bold">PNR Number</th>
								<th align="left" style="font-weight: bold">Travel Date</th>
								<th align="left" style="font-weight: bold">Departure Time</th>
								<th align="left" style="font-weight: bold">Arrival Time</th>
							</tr>';
            foreach ($rlt['People'] as $people) {
                $html .= '<tr>
									<td style="padding: 4px;padding-left: 0;">' . $people['people_name'] . '</td>
									<td style="padding: 4px;padding-left: 0;">' . $flight['pnr_no'] . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['departure_datetime'])) . '</td>
									<td style="padding: 4px;padding-left: 0;">' . date('H:i | (M d, Y)', strtotime($flight['arrival_datetime'])) . '</td>
								</tr>';
            }

            $html .= '<tr style="height:20px;">
								<td colspan="5" style=""></td>
							</tr>';
        }

        if ($rlt['admin_id'] != '20') {
            $html .= '<tr>
						<td colspan="5" align="right" style="font-weight:600;">Total Fare Including Surcharge:	<b>INR ' . $rlt['total'] . '</b></td>
					</tr>';
        } else {
            '<tr>
						<td colspan="5">&nbsp;</td>
					</tr>';
        }

        $html .= '</tbody>
			</table>';

        $html .= '<div class="foot">
						<label><b>Baggage Policy:</b></label>
						<p>The Baggage Policy is applicable as per the terms of the Airline. Please check with the Airline for the same.</p>
						<br>
						<p>
							<strong>*Please reach the airport 2 hrs prior to the flight time to avoid last minute issues if any.</p>
						</p>
					</div>


				</div>
				<!--<div id="footer" style="position: absolute; bottom: 0; background-color: #efefef; text-align: center; width: 100%;">PAROTRAVEL INFOSOLUTIONS PRIVATE LIMITED</div>-->
			</body>
			</html>';
        return $html;
    }
    
    public function createConceptTicketHTML($rlt, $airlineDetails, $flights, $return_flights, $is_voucher = 1)
    {
        $booking_ref_no = $rlt['reference_no'];
        $taxivaxi_assign_time = $rlt['taxivaxi_assign_time'];
        $booking_datetime = $rlt['booking_datetime'];
        $departure_date = $rlt['departure_date'];

        $issue_date = $booking_datetime;
        if (strtotime($booking_datetime) > strtotime($departure_date)) {
            $issue_date = $departure_date;
        }

        $issue_date = date('d-m-Y', strtotime($issue_date));

        $no_of_stops = $rlt['no_of_stops'];
        $str_stops = "Non Stop";
        $People = $rlt['People'];
        $paid_by_taxivaxi_charges = $rlt['paid_by_taxivaxi_charges'][0];
        $pnr_no = $flights['pnr_no'];

        switch ($no_of_stops) {
            case 0:{
                    $str_stops = "Non Stop";
                    break;
                }
            case 1:{
                    $str_stops = "1 Stop";
                    break;
                }
            default:{
                    $str_stops = "$no_of_stops Stops";
                    break;
                }
        }

        $html = '<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <title>Cotrav Flight Ticket</title>
        </head>
        <body style="font-family: Arial, Helvetica, sans-serif;">
            <table style="width: 100%;">
                <tbody>
                    <tr>
                        <td>
                            <table style="background-color: #ffffff;
                            width: 100%;font-family: Arial, Helvetica, sans-serif;
                            margin-left: auto; margin-right: auto;">
                                <tbody>

                                    <tr>
                                        <td>
                                            <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                <tbody>
                                                    <tr>
                                                        <td style=" width: 60%;background-color:#ffffff;
        font-size: 10px;
        border: 11px solid #ffffff;">CONCEPT CONFERENCES PRIVATE LIMITED<br>2ND FLOOR, PLOT NO.8, BALAJI ESTATE,<br>GURU RAVI DAS MARG, KALKAJI, South Delhi,<br>Delhi 110019<br><a href="mailto:bookings@cotrav.co">opeartions@concepttc.com</a><br>+91 9667589003<br></td>
                                                        <td style="width: 40%;background-color:#ffffff;
        border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/Concept_logo.png" width="200"></td>
                                                        </tr>
                                                        <tr><td style="background-color:#ffffff;"></td></tr>
                                                        <tr>
                                                        <td style="width: 100%; background-color:#ffffff; font-size: 13px; text-align:center; padding-bottom: 5px;"><strong>Flight Ticket Voucher</strong></td>
                                                    </tr>

                                                </tbody>
                                            </table>
                                        </td>
                                    </tr><hr>
                                    <tr>
                                        <td style=" background-color: #ffffff; height: 2px;" class="blueline">
                                            </td>
                                    </tr>

                                    <tr style="width: 100%;">
                                                    <td style="width: 100%;">
                                                            <table style="width: 100%;">
                                                            <tbody>
                                                                    <tr style="width: 100%;">
                                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;padding: 8px;"><strong>Concept Booking ID</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;">' . $rlt['reference_no'] . '</td>
                                                                    </tr>
                                                                    <tr style="width: 100%;">
                                                                    <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                    font-weight: 600;line-height:20px;padding: 8px;"><strong>Journey Type</strong></th>
                                                    <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif; font-weight: 600;line-height:20px;padding: 8px;">' . $rlt['trip_type'] . '  ';
                if ($no_of_stops > 1) {
                    $html = $html . '[' . $no_of_stops . ' Stops]';
                } else if ($no_of_stops >= 1) {
                    $html = $html . '[' . $no_of_stops . ' Stop]';
                } else {
                    $html = $html . '[Non-Stop]';
                }$html = $html . '</td>
                                                                </tr>
                                                                </tbody>
                                                </table></td></tr>';

                foreach ($People as $people) {
                    $total_records = count($People);
                    $record_index = array_search($people, $People) + 1;

                    if ($record_index > 1) {
                        $html .= '<tr style="page-break-after: always;">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr> <tr>
                                            <td>
                                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                    <tbody>
                                                        <tr>
                                                        <td style="width: 100%;background-color:#ffffff;
                                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/Concept_logo.png" width="200"></td>
                                                            </tr>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                            <tr>
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    } else {
                        $html .= '<tr style="">
                                            <td style=" background-color: #ffffff;
                                                height: 4px;" class="blueline"></td>
                                            </tr>';
                    }
                    $html = $html . '<tr style="width: 100%; ">
                                                            <td style="width: 100%;border-left:12px solid #ffffff" >
                                                                <table style="width: 100%;">
                                                                <thead>
                                                                    <tr>
                                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                        background-color: #c73033;line-height:19px;height:22px;color:#fff;
                                                                        border: 1px solid #000000;border-top: 1px solid #000000;display: block; vertical-align: top;
                                                                        padding: 8px;"><strong>Passenger Details ' . $record_index . '/' . $total_records . '</strong></th>
                                                                    </tr>
                                                                </thead>

                                                            <tbody>
                                                            <tr>
                                                            <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Name</strong></th>
                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                            font-weight: 600;line-height:20px;
                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $people['people_name'] . '</td>
                                                        </tr>
                                                        <tr>
                                                        <th style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Passenger Mobile</strong></th>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"> ' . $people['people_contact'] . '</td>
                                                    </tr>
                                                            </tbody>
                                                        </table>
                                                    </td>
                                                    </tr>
                                                    <tr>
                                                    <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Onward Flight Details</td></tr>';

                    foreach ($flights as $i => $flight) {
                        $html = $html . '<tr style="width: 100%;">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #c73033;line-height:19px;height:22px;color:#fff;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($i + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a> | <a href="tel:' . $airlineDetails[0]['customer_support_no'] . '" target="_blank" >' . $airlineDetails[0]['customer_support_no'] . '</a>
                                                                            </i>
                                                                        </td>

                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #c73033;line-height:19px;height:22px;color:#fff;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                            <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                    }
                    if ($rlt['trip_type'] == 'Round Trip') {
                        $html = $html . '<tr> <td style="background-color: #ffffff; height: 4px;" class="blueline"></td></tr><tr> <td style="background-color: #ffffff; height: 4px;font-weight:bold;" class="blueline">Return Flight Details</td></tr>';

                        foreach ($return_flights as $j => $flight) {
                            $html = $html . '<tr style="width: 100%;" nobr="true">
                                                            <td style="width: 100%;">
                                                                <table style="width: 100%;">
                                                                        <thead>
                                                                            <tr>
                                                                                <td style=" background-color: #ffffff;
                                                                                height: 4px;width:100%;border-bottom:1px solid #000000" class="blueline">
                                                                                </td>
                                                                            </tr >
                                                                                <tr>
                                                                                    <th colspan="9" style="font-size: 10px;width: 100%;
                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                    background-color: #c73033;line-height:19px;height:22px;color:#fff;
                                                                                    border: 1px solid #000000;display: block; vertical-align: top;
                                                                                    padding: 8px;"><strong>Airline Details [' . $flight['flight_name'] . '] Trip' . ($j + 1) . ' </strong></th>
                                                                                </tr>
                                                                        </thead>
                                                                    <tbody>

                                                                        <tr>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Airline Name</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Flight Number</strong>
                                                                            </td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>E.Ticket Number</strong>
                                                                            </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Class</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>PNR</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Add Ons</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Baggage Policy For Check-in*</strong></td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Baggage Policy for Cabin*</strong></td>
                                                                        </tr>

                                                                        <tr >
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_name'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['flight_no'] . '</td>
                                                                            <td colspan="2" style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['people'][$record_index - 1]['ticket_no'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['seat_type'] . '</td>

                                                                            <td style="font-size: 11px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong> ' . $flight['pnr_no'] . '</strong> </td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['people'][$record_index - 1]['meal_include'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"> ' . $flight['checked_bg'] . '</td>
                                                                            <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                                            font-weight: 600;line-height:20px;
                                                                            padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . $flight['cabin_bg'] . '</td>
                                                                        </tr>

                                                                        <tr>
                                                                            <td style="font-size: 10px; font-weight: normal; font-family: Arial, Helvetica, sans-serif; padding: 0; margin: 0; background-color: #ffffff; line-height: 15px; height: 18px; border-bottom: 1px solid #000000; width: 100%; display: block; vertical-align: top;"><i style="font-size: 8px;">* The baggage policy is as per the standard terms of the Airline.However, the Airline can change the baggage policy and the passenger is requested to check the <br>baggage policy with the Airline in advance. The link is mentioned below for the baggage policy.<br><a href="' . $airlineDetails[0]['checkin_baggage_policy'] . ' " target="_blank" >Check-in Baggage Policy. </a> |
                                                                            <a href="' . $airlineDetails[0]['cabin_baggage_policy'] . ' " target="_blank" >Cabin Baggage Policy</a>
                                                                            </i>
                                                                        </td>
                                                                    </tr>

                                                                                                                                            <tr>
                                                                                <th colspan="6" style="font-size: 10px;width: 100%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                                                background-color: #c73033;line-height:19px;height:22px;color:#fff;
                                                                                border: 1px solid #000000;display: block; vertical-align: top;
                                                                                padding: 8px;"><strong>Travel Time Details [' . $flight['flight_name'] . '/' . $flight['flight_no'] . ']</strong></th>
                                                                            </tr>
                                                            </thead>
                                                        <tbody>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure From</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Departure Time</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival To</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;"><strong>Arrival Date</strong></td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"><strong>Arrival Time</strong></td>
                                                    </tr>

                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['from_city'] . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('H:i', strtotime($flight['departure_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . $flight['to_city'] . '</td>

                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;">' . date('M d, Y', strtotime($flight['arrival_datetime'])) . '</td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . date('H:i', strtotime($flight['arrival_datetime'])) . '</td>
                                                    </tr>
                                                    </tbody>
                                            </table>
                                                </td>
                                                </tr>';
                        }
                    }
                }

                $html = $html . '<tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/Concept_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;color:#fff;
                                            background-color: #c73033;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Terms & Conditions</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr style="background-color:#f7f7cb">
                                                    <td style="width:100%">
                                                    1. When booking a flight, customers must provide accurate and complete information. A reservation is considered confirmed only after receiving a booking reference number. At the time of check-in, the booking reference number must be provided.<br>
                                                    2. All fares are contingent on availability and are subject to change without notice. At the time of booking, the applicable fare will be charged. Unless expressly stated in the fare rules, fares are non-refundable.<br>
                                                    3. At the time of booking, full payment must be made using an acceptable payment method. Inability to pay may result in the cancellation of the reservation.<br>
                                                    4. Domestic flights require check-in at least 120 minutes prior to departure, while international flights require check-in 180 minutes prior to departure. Inability to check in on time may result in cancellation of the reservation with no refund.<br>
                                                    5. According to the airlines baggage policy, each passenger is permitted a certain number of checked and carry-on bags. There may be additional charges for excess baggage. The airline is not liable for any loss or damage to baggag<br>
                                                    6.	Depending on the fare rules, cancellations or changes to a reservation might incur a fee. If applicable, refunds will be processed using the original payment method.<br>
                                                    7.	Due to operational or safety considerations, the airline reserves the right to cancel, reschedule, or delay flights. In such situations, the airline will make reasonable efforts to notify passengers and offer alternative travel options or refunds in accordance with applicable regulations.<br>
                                                    8.	The airline reserves the right to refuse boarding to any passenger deemed unfit for travel, lacking valid travel documents, or posing a security risk.<br>
                                                    9.	At the time of booking, passengers requiring special assistance must notify the airline. However, the airline cannot guarantee the availability of particular services.<br>
                                                    10.	The applicable laws and international conventions limit the airlines liability for any loss, damage, or injury resulting from the carriage of passengers and their baggage.<br>
                                                    11.	The laws of India shall govern these terms and conditions and their interpretation. Any disputes arising out of these terms and conditions are subject to the exclusive jurisdiction of the Indian courts.<br>';
                $html .= htmlspecialchars_decode($rlt['terms_and_conditions']);
                $html .= '</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                <tr style="page-break-after:always">
                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
            </tr><tr>
            <td>
                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                    <tbody>
                        <tr>
                        <td style="width: 100%;background-color:#ffffff;
                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/Concept_logo.png" width="200"></td>
                            </tr>
                    </tbody>
                </table>
            </td>
        </tr>
            <tr>
            <td style=" background-color: #ffffff;
                height: 4px;" class="blueline"></td>
            </tr>
                                <tr>
                                    <td style="width: 100%;">
                                        <table style="width: 100%;">
                                        <thead>
                                        <tr>
                                            <th colspan="1" style="font-size: 11px;width: 100%;
                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;color:#fff;
                                            background-color: #c73033;height:22px;line-height:19px;display:block;vertical-align:top;"><strong>Important Notice</strong></th>
                                        </tr>
                                    </thead>
                                            <tbody>
                                                <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:100%"><img src="avoid_things.png" width="800px"></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >
                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="4" style="font-size: 11px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;color:#fff;
                                                        background-color: #c73033;height:22px;line-height:19px;display:block;vertical-align:top;
                                                        padding: 8px;"><strong>Tips for a hassle-free travel experience</strong></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;width: 25%;
                                                        padding: 8px;text-align: center;"><img src="image1.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image2.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image3.png" width="50px"></td>
                                                        <td style="font-size: 10px;width: 25%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;
                                                        padding: 8px;text-align: center;"><img src="image4.png" width="50px"></td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">Free mandatory web Check-in</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">180 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">90 min before departure</td>
                                                        <td style="font-size: 15px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:20px;padding: 8px;text-align: center;">60 min before departure</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: normal;line-height:18px;padding: 8px;text-align: center;">
                                                            Check-in online for free 48 hr to 60 min before flight.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Reach the airport to allow yourself sufficient time for necessary procedures.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">
                                                            Drop your bags and proceed for boarding.
                                                        </td>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;line-height:18px;padding: 8px;text-align: center;">Boarding gate closes.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 15px;width: 100%;font-family: Arial, Helvetica, sans-serif;
                                                        font-weight: 600;height:20px;line-height:30px;color: #013871;font-weight:bold;
                                                        padding: 8px;text-align: center;"><strong>For Your Benefits</strong></th>
                                                    </tr>
                                                    <tr>
                                                    <td style=" background-color: #ffffff;
                                                    height: 4px;" class="blueline"></td>
                                                </tr >
                                                </thead>
                                                <tbody>
                                                <tr>
                                                <td style="font-size: 10px;font-weight: 900;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;text-align: center;">
                                                    <a href="' . $airlineDetails[0]['state_regulation_policy'] . ' " target="_blank">
                                                        <img alt="state_itinerary.png" src="state_wise_regulation.png" width="auto">
                                                    </a>
                                                </td>
                                            </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                </tr >

                                <tr style="page-break-after:always">
                                <td style=" background-color: #ffffff;width:100%;" class="blueline"></td>
                            </tr><tr>
                            <td>
                                <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                    <tbody>
                                        <tr>
                                        <td style="width: 100%;background-color:#ffffff;
                                            border: 10px solid #ffffff; font-size: 10px;text-align:right"><img src="https://corporate.taxivaxi.com/image/Concept_logo.png" width="200"></td>
                                            </tr>


                                    </tbody>
                                </table>
                            </td>
                        </tr>
                            <tr>
                            <td style=" background-color: #ffffff;
                                height: 4px;" class="blueline"></td>
                            </tr>

                                <tr nobr="true">
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th style="font-size: 10px;width: 100%;color:#fff;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;
                                                        background-color: #c73033;height:22px;line-height:19px;vertical-align:top;"><strong>For your information</strong></th>

                                                        </tr>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%;
                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;border-bottom:10px solid #ffffff;
                                                        background-color: #ffffff;color:#ffffff;height:20px;line-height:20px;display:block;vertical-align:top;
                                                        padding: 8px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                    <td style="text-align: center; padding: 68px;">
                                                    <img src="information.png" style="display: inline-block;">
                                                </td>
                                                        <td style="padding: 90px;">
                                                            <img src="airseva_app.png" style="display: inline-block;">
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >


                                    <tr nobr="true">
                                    <td style="width: 100%; padding-left: 0;">
                                    <table style="width: 100%;">
                                        <tbody>';
                if ($is_voucher == '0') {
                    $html = $html . '<tr>
                                                        <td style="width:50%;font-size: 10px;font-weight: 600;line-height:15px;margin-left:0;">
                                                        <table style="width: 100%;font-family: Arial, Helvetica, sans-serif;">
                                                            <thead>
                                                                <tr>
                                                                    <th colspan="3" style="font-size: 10px;
                                                                    font-weight: 600;line-height:20px;padding: 20px;border: 1px solid #dadada;padding: 8px;">
                                                                        &nbsp;<strong>Fare Summary</strong>
                                                                    </th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Airfare Charges
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total_ex_tax_fees']) . '
                                                                        </td>
                                                                    </tr>

                                                                    <tr>
                                                                        <td style="font-size: 10px;width:50%;padding-left:8px;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            &nbsp;&nbsp;GST/K3
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;width:25%;
                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['gst_k3']) . '
                                                                        </td>
                                                                    </tr>';

                    if (!empty($paid_by_taxivaxi_charges['seat_charges']) && $paid_by_taxivaxi_charges['seat_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Seat Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['seat_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }
                    if (!empty($paid_by_taxivaxi_charges['meal_charges']) && $paid_by_taxivaxi_charges['meal_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;width:50%;padding-left:8px;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Meal Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;width:25%;
                                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['meal_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['date_change_charges']) && $paid_by_taxivaxi_charges['date_change_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Date Change Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['date_change_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['extra_baggage_charges']) && $paid_by_taxivaxi_charges['extra_baggage_charges'] !=
                        0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Extra Baggage Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['extra_baggage_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['fast_forward_charges']) && $paid_by_taxivaxi_charges['fast_forward_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            Fast Forward Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['fast_forward_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($paid_by_taxivaxi_charges['vip_service_charges']) && $paid_by_taxivaxi_charges['vip_service_charges'] != 0) {
                        $html = $html . '<tr>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            VIP Service Charges
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td
                                                                            style="font-size: 10px;
                                                                                                                        font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                            ' . $this->toLocalNumberFormat($paid_by_taxivaxi_charges['vip_service_charges']) . '
                                                                        </td>
                                                                    </tr>';
                    }

                    if (!empty($rlt['total_cancellation_paid_by_taxivaxi']) && $rlt['total_cancellation_paid_by_taxivaxi'] != 0) {
                        $html = $html . '<tr>
                                                                            <td
                                                                                style="font-size: 10px;width:50%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                        Client Cancellation Paid
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                                                                            font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                                                                                INR
                                                                            </td>
                                                                            <td
                                                                                style="font-size: 10px;width:25%;
                                                                                font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                                                                                ' . $this->toLocalNumberFormat($rlt['total_cancellation_paid_by_taxivaxi']) . '
                                                                            </td>
                                                                        </tr>';
                    }

                    $html = $html . '

                <tr>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    Others
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;">
                    INR
                    </td>
                    <td style="font-size: 10px;
                    font-weight: normal;font-family: Arial, Helvetica, sans-serif;line-height:20px;padding: 8px;border-left: 1px solid #dadada;border-right: 1px solid #dadada;text-align: right;">
                    ' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '
                    </td>
            </tr><tr>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            Total Fare
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;">
                                                                            INR
                                                                        </td>
                                                                        <td style="font-size: 10px;
                                                                        font-weight: 600;line-height:20px;padding: 8px;border: 1px solid #dadada;text-align: right;">
                                                                        ' . $this->toLocalNumberFormat($rlt['total']) . '
                                                                        </td>
                                                                    </tr>
                                                                </tbody>
                                                            </table>
                                                        </td>

                                                    </tr>';
                }
                $html = $html . '</tbody>
                                            </table>
                                        </td>
                                    </tr>

                                    <tr>
                                    <td style=" background-color: #ffffff;
                                    height: 4px;" class="blueline"></td>
                                    </tr >

                                    <tr>
                                        <td style="width: 100%;">
                                            <table style="width: 100%;">
                                                <thead>
                                                    <tr>
                                                        <th colspan="2" style="font-size: 10px;width: 100%; font-weight: 600;font-family: Arial, Helvetica, sans-serif; background-color: #c73033;line-height:19px;height:22px;display:block;vertical-align:top; padding: 8px;color:#fff;text-align:center"> CONCEPT CONFERENCES PRIVATE LIMITED<br>2ND FLOOR, PLOT NO.8, BALAJI ESTATE,GURU RAVI DAS MARG, KALKAJI, South Delhi,Delhi 110019 <br>+91 9667589003<br>operations@concepttc.com</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                <tr>
                                                    <td style="font-size: 10px; width: 100%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>

                                                <tr style="padding-top: 90px;">
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                    <td style="font-size: 10px; width: 30%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px; text-align: center;">
                                                    <img src="https://corporate.taxivaxi.com/image/Concept_logo.png" style="width: 190px;text-aligh:center;"> </td>
                                                    <td style="font-size: 10px; width: 35%; font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1; color: #666; line-height: 15px;"></td>
                                                </tr>
                                                    <tr>
                                                        <td style="font-size: 10px;font-family: Arial, Helvetica, sans-serif;background-color: #f1f1f1;color:#666;width: 100%;
                                                            font-weight: normal;line-height:15px;text-align: center;">
                                                             Powered by Cotrav
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td style=" background-color: #f1f1f1;
                                                        height: 4px;" class="blueline"></td>
                                                    </tr >
                                                </tbody>
                                            </table>
                                        </td>
                                    </tr>

                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
        </body>
        </html>';
        return $html;
    }

    public function toLocalNumberFormat($value)
    {
        return number_format(round($value, 2), 2, '.', ',');
    }

    public function createBillHTML($rlt)
    {
        $html = '<!DOCTYPE html>
		<html>
		<head>
			<title>Flight Invoice</title>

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
												' . $rlt['billing_address'] . '<br>
												' . $rlt['contact_name'] . ' | ' . $rlt['contact_no'] . '
												</td>
											</tr>
											<tr>
												<th align="left" width="40%;">GSTIN : </th>
												<td width="60%;">' . $rlt['gst_id'] . '</td>
											</tr>
											<tr>
												<th align="left" width="40%;">Booked By : </th>
												<td width="60%;">' . $rlt['contact_name'] . '</td>
											</tr>
										</tbody>
									</table>
								</td>
							</tr>

							<tr align="center">
								<td colspan="2">
									<p style="margin: 3px 0;">USAGE TYPE: <b>' . $rlt['usage_type'] . '</b></p>
								</td>
							</tr>

							<tr align="center">
								<td colspan="2">
									<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b>' . $rlt['cancelled_text'] . '</p>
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
												<tr>
													<th align="left" width="50%;">Booking Date | Time</th>
													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['booking_datetime'])) . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Departure Date | Time</th>
													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['departure_datetime_taxivaxi'])) . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Travel From</th>
													<td width="50%;">' . $rlt['from_city'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Travel To</th>
													<td width="50%;">' . $rlt['to_city'] . '</td>
												</tr>
											</tbody>
										</table>
									</td>

									<td width="50%">
										<table width="100%" style="">
											<tbody>
												<tr>
													<th align="left" width="50%;">Flight Type</th>
													<td width="50%;">' . $rlt['flight_type'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Class</th>
													<td width="50%;">' . $rlt['seat_type'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Flight No.</th>
													<td width="50%;">' . $rlt['flight_number'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Passenger Name</th>
													<td>' . $rlt['people_name'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Passenger Contact</th>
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
								<th align="left">Ticket Price [In INR]</th>
								<td>' . $this->toLocalNumberFormat($rlt['total']) . ' (Reimbursement)</td>
							</tr>' . $rlt['meal_price_html'] . $rlt['tax_and_fees_html'] . '
							<tr>
								<th align="left">Management Fee [In INR]</th>
								<td>' . $this->toLocalNumberFormat($rlt['taxivaxi_charge']) . ' (Taxable)</td>
							</tr>' . $rlt['gst_html'] . '
							<tr>
								<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>
								<td style="font-size: 11px;"><b>INR ' . $this->toLocalNumberFormat($rlt['sub_total']) . '</b></td>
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

    public function createPDF($rlt, $html, $is_bill = 0, $is_voucher = 0)
    {
        $reference_no = $rlt['reference_no'];
        if ($is_bill) {
            $reference_no = $rlt['bill_reference_no'];
        }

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
        $pdf->setPrintFooter(true);

        // $pdf->setHtmlHeader(false);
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

        // $pdf->setHeaderCallback(function($pdf) {
        //     if ($pdf->getPage() > 1) {
        //         $image_file = 'https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png';
        //         $pdf->Image($image_file, 10, 10, 30, '', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        //     }
        // });
        // if ($pdf->getPage() > 1) {
        // $pdf->SetHeaderData('https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png', 30, 'Document Title', 'Document Subject', array(0,0,0), array(0,0,0));
        // }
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

        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/flight_tickets/";
        //$output_path = $_SERVER['DOCUMENT_ROOT'];
        //$output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\flight_tickets\\";
        if (!$is_bill) {
            $people = $rlt['People'][0];
            $people_name = str_ireplace(' ', '_', $people['people_name']);
            
            $from_city = $this->extractCityAndCode($rlt['from_city']);
            $to_city = $this->extractCityAndCode($rlt['to_city']);
            
            // $from_city = $rlt['from_city'];
            // $to_city = $rlt['to_city'];
            //$pdf->Output($output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf', 'F');
            //$pdf_url = FLIGHT_TICKET_BASE.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            //return $output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            if ($is_voucher == '1') {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
            } else {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
            }
        } else {
            $pdf->Output($output_path . $reference_no . '.pdf', 'F');
            $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '.pdf';
            return $output_path . $reference_no . '.pdf';
        }

        //============================================================+
        // END OF FILE
        //============================================================+
    }
    
    private function extractCityAndCode($cityString) {
        if (preg_match('/^(.*?) - .*?\s\((.*?)\)$/', $cityString, $matches)) {
            return trim($matches[1]) . ' (' . trim($matches[2]) . ')';
        }else{
            return $cityString;
        }
    }

    //----------------------------------Bookings-Company Admin------------------------------//

    private function getAllAdminFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];

        try {
            $query = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.admin_id = '$admin_id' AND (b.departure_date >= NOW() - INTERVAL 6 MONTH) order by b.departure_date desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_approver == '2') {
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

                    $departure_date = $rlt['departure_date'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($departure_date) + 86400)) {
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
                    INNER JOIN people_flight_bookings `pb` on pb.people_id = p.id 
                    WHERE pb.booking_id = '$booking_id'";

                    $sql_p = mysqli_query($this->db, $query_p);

                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;*/

                    // array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        // array_push($result, $rlt);
                    }
                    array_push($result, $rlt);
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

    private function adminClearFlightInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $accepted_by = $this->_request['accepted_by'];

        $query = mysqli_query($this->db, "UPDATE flight_invoice SET previous_status=status,
				status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    private function adminCommentFlightInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE flight_invoice SET previous_status=status, status=7,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    
    private function spocCommentFlightInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $spoc_id = $this->checkEmployee($token_id);
        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE flight_invoice SET previous_status=status, status=3,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    
    private function spocClearFlightInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $spoc_id = $this->checkEmployee($token_id);
        $accepted_by = $this->_request['accepted_by'];

        $query = mysqli_query($this->db, "UPDATE flight_invoice SET previous_status=status,
				status=2, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }

    //Get All SPOC's Bookings with Details
    private function getAllSpocFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);

        try {
            $query = "SELECT b.*, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.user_id = '$spoc_id' order by b.departure_date asc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_approver == '2') {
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
                    $departure_date = $rlt['departure_date'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($departure_date) + 86400)) {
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

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2)) {
                        array_push($people, $rlt2);
                    }

                    $rlt['People'] = $people;

                    // array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        // array_push($result, $rlt);
                    }
                    array_push($result, $rlt);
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

    //Add Hotel Booking

    public function addFlightBooking()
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
        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $spoc_comment = mysqli_escape_string($this->db, $this->_request['spoc_comment']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $has_single_employee = $this->_request['has_single_employee'];

        $departure_date = $this->_request['departure_date'];
        $return_date = $this->_request['return_date'];
        if ($this->_request['usage_type']) {
            $usage_type = $this->_request['usage_type'];
        } else {
            $usage_type = 'Flight';
        }

        $seat_type = $this->_request['seat_type'];
        $trip_type = $this->_request['trip_type'];
        $no_of_seats = $this->_request['no_of_seats'];
        $preferred_flight = mysqli_escape_string($this->db, $this->_request['preferred_flight']);
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];

        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);
        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        $booking_email = $this->_request['booking_email'];

        if ($user_type == 'Taxivaxi') {
            $booking_datetime = $this->_request['booking_datetime'];
        } else {
            $booking_datetime = date('Y-m-d H:i:s', time());
            $send_email = '1';
            $send_sms = '1';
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
                array_push($a_contact, $this->_request['employee_contact_' . $i]);
                array_push($a_name, $this->_request['employee_name_' . $i]);
                array_push($a_age, $this->_request['age_' . $i]);
                array_push($a_gender, $this->_request['gender_' . $i]);
                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
                array_push($a_email, $this->_request['employee_email_' . $i]);
            }
        }

        //Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];

        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];

        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];

        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
            
        $auth_accept_time = 'NULL';
        $status = 1; //Pending for Approval
        if ($has_auth_level == '1' && $admin_id != '1') {
            $status_approver = '0'; // Need to be changed
            $auth_accept_time = NULL;
        } 
        else {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; //Approved
        }
        if ($user_type == 'Taxivaxi') {
            $status_approver = '1';
            $auth_accept_time = date('Y-m-d H:i:s', time());
            $status = 2; //Approved
        }

        $sql_approver = mysqli_query($this->db, "SELECT * from flight_approvers WHERE admin_id='$admin_id' LIMIT 1");
        $rlt_approver = mysqli_fetch_array($sql_approver, MYSQLI_ASSOC);
        if ($rlt_approver['id']) {
            $approver_id = $rlt_approver['id'];
        } else {
            $approver_id = 0;
        }

        $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id,
				user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, no_of_seats,
				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city, taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type)
				VALUES
				('$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date', '$return_date', '$preferred_flight', $no_of_seats,'$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$usage_type','$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$tr_no', '$zone_name','$trip_type')";

        if (!mysqli_query($this->db, $query)) {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }

        $booking_id = mysqli_insert_id($this->db);
        $reference_no = "TV" . "FLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);
        try {
            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$booking_id'";
            mysqli_query($this->db, $query);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

        if ($user_type != 'Taxivaxi') {

            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q);
            }

            //Update contact numbers
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                mysqli_query($this->db, $q);
            }
        } else {
            for ($i = 0; $i < $no_of_seats; $i++) {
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
                    $eemail = "a" . $ecid . "@taxivaxi.com";
                    $has_dummy_email = 1;
                }

                if ($a_id[$i]) {
                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";
                    mysqli_query($this->db, $q);

                    $emp_id = $a_id[$i];
                    $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                } else {
                    $emp_id = 0;
                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");
                    if (mysqli_num_rows($sqlp) > 0) {
                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                        $emp_id = $rltp['id'];
                    } else {
                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");
                        $emp_id = mysqli_insert_id($this->db);
                    }
                    $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                }
                mysqli_query($this->db, $q);
                $eid = null;
            }
        }

        $sql = mysqli_query($this->db, "select b.*, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id` from flight_bookings `b`
				left join users `u` on b.user_id = u.id
				left join `groups` `g` on b.group_id = g.id
				left join group_authenticater `ga` on ga.id = g.authenticater_id
				left join subgroups `sg` on b.subgroup_id = sg.id
				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                left join admins `a` on b.admin_id = a.id
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				where b.id = '$booking_id'");

        $oes = array();
        $booking_details = array();
        $passenger_name_contact_no = '';
    
        if (mysqli_num_rows($sql) > 0) 
        {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 
            {
                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";
                $oes[] = $rlt2;
            }
        } 
        else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }

        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

        mysqli_query($this->db, "UPDATE flight_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");

        $booking_details['booking_id'] = $booking_details['reference_no'];
        $ref_no = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        
        //Communication to Spoc
        if ($send_email == '1') {
            if ($sms_sender_id == 'TXIVXI'){
                $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);
                sendEmail($booking_details['email'], "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");
            }else if ($sms_sender_id == 'COTRAV'){
                $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes);
                sendCotravEmail($booking_details['email'], "$ref_no | New Flight Booking ", $mail_body);
            }
        }
        $ssms_nodes = array();
        $sms_nodes = array();
        //Email to Employee
        foreach ($oes as $oe) {
            if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                    if($oe['people_email'] != $booking_details['email'])
                        sendEmail($oe['people_email'], "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                    if($oe['people_email'] != $booking_details['email'])
                    sendCotravEmail($oe['people_email'], "$ref_no | New Flight Booking ", $mail_body);
                }
               
            }
            if ($sms_sender_id == 'TXIVXI'){
                //sms to employee
                if ($has_auth_level == '1') {
                    $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                } else {
                    $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                }

                //sendESMS($oe['people_contact'], $m);
                //$msg = "Hi Vinod, your number 9881102875 is now turned Active.";
                $data['msg'] = $m;
                $data['contact_no'] = $oe['people_contact'];
                $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
                
            }
            // else if ($sms_sender_id == 'COTRAV'){
            //     if ($has_auth_level == '1') {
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
            //     }else{
            //         $template_name = "booking_received"; 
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
        }

        if ($send_email == '1') {
            if ($sms_sender_id == 'TXIVXI'){
                //Communication to Approver 1 and Approver 2
                $mail_body = flightBookingCreatedToApprover($booking_details, $oes);
                sendEmail($booking_details['approver2_email'], "$ref_no | Flight Booking Need Approval ", $mail_body, "flight@taxivaxi.com");

                if($booking_details['approver2_email'] != $booking_details['approver1_email'])
                {
                    $mail_body = flightBookingCreatedToApprover($booking_details, $oes);
                    sendEmail($booking_details['approver1_email'], "$ref_no | Flight Booking Need Approval ", $mail_body, "flight@taxivaxi.com");
                }
            }else if ($sms_sender_id == 'COTRAV'){
                //Communication to Approver 1 and Approver 2
                $mail_body = ctflightBookingCreatedToApprover($booking_details, $oes);
                sendCotravEmail($booking_details['approver2_email'], "$ref_no | Flight Booking Need Approval ", $mail_body);

                if($booking_details['approver2_email'] != $booking_details['approver1_email'])
                {
                    $mail_body = ctflightBookingCreatedToApprover($booking_details, $oes);
                    sendCotravEmail($booking_details['approver1_email'], "$ref_no | Flight Booking Need Approval ", $mail_body);
                }
            }
            
        }
        if ($sms_sender_id == 'TXIVXI'){
            //sms to spoc
            if ($has_auth_level == '1') {
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            } else {
                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
            }

            $data['contact_no'] = $booking_details['user_contact'];
            $data['msg'] = $m;
            $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));
            //*sendESMS($booking_details['user_contact'], $m);
        }
        // else if ($sms_sender_id == 'COTRAV'){
        //     if ($has_auth_level == '1') {
        //         $template_name = "booking_pending_for_approval"; 
        //         $placeholders = [
        //             'name' => $booking_details['user_name'],
        //             'reference_no' => $booking_details['reference_no'],
        //         ];

        //         $sms_nodes[] = [
        //             'template_name' => $template_name,
        //             'contact_no' => $booking_details['user_contact'],
        //             'placeholders' => $placeholders
        //         ];

                
        //     }else{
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
        if ($has_auth_level == '1') {
            if ($send_sms == '1') {
                if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_to_be_approved"; 
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];

                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                    $template_name = "booking_to_be_approved"; 
                    $placeholders = [
                        'name' => $booking_details['approver1_name'],
                        'reference_no' => $booking_details['reference_no'],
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
                    
                    $refno = $booking_details['reference_no'];
                    
                    $dynamicData2 = [$approver1,$refno,'Flight'];
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData2);
                        
                    $dynamicData1 = [$approver2,$refno,'Flight'];
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                }
            }
        }

        if ($send_sms == '1') {
            if ($sms_sender_id == 'TXIVXI'){
                $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
                sendEmail(TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");
            }else if ($sms_sender_id == 'COTRAV'){
                $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";
                sendCotravEmail(TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body);
            }
            
        }

        //Send SMS
        if ($send_sms == '1') {
            sendMultipleRequestCurl($ssms_nodes);
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }

        $result = array('access_token' => $token_id, 'Message' => "Booking ID $ref_no Added Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function editFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $from_city = $this->_request['from_city'];
        $to_city = $this->_request['to_city'];
        $departure_date = $this->_request['departure_date'];
        $booking_email = $this->_request['booking_email'];
        $cancelled_email = $this->_request['cancelled_email'];
        $tr_no = $this->_request['tr_no'];
        $assessment_code = $this->_request['assessment_code'];

        mysqli_query($this->db, "UPDATE flight_bookings set from_city = '$from_city',to_city = '$to_city',departure_date = '$departure_date',tr_no = '$tr_no', assessment_code = '$assessment_code', booking_email = '$booking_email',cancelled_email='$cancelled_email' where id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO flight_booking_edit_log(booking_id, taxivaxi_user_id, from_city, to_city, departure_date, tr_no, assessment_code, booking_email,cancelled_email) VALUES ('$booking_id','$taxivaxi_admin_id','$from_city','$to_city','$departure_date', '$tr_no', '$assessment_code', '$booking_email','$cancelled_email')");
            $result = array('access_token' => $token_id, 'message' => 'Booking Edited Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }

    private function editFlightPassengerBooking()
    {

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

        mysqli_query($this->db, "DELETE from people_flight_bookings where booking_id='$booking_id'");
        mysqli_query($this->db, "UPDATE flight_bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");

        for ($i = 0; $i < (int) $no_of_seats; $i++) {
            if ($a_id[$i]) {
                //$response = array('success'=> "0",'error'  => $a_id);
                //$this->response($this->json($response),200);

                $eid = $a_id[$i];
                $ecid = $a_id_old[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];

                $q = "UPDATE people set people_cid ='$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";
                mysqli_query($this->db, $q);

                $eid = $a_id[$i];
                $q1 = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q1);
            } 
            else 
            {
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

                $q = "INSERT into people_flight_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                mysqli_query($this->db, $q);
            }

            $passenger_name_contact_no = '';
            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_flight_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
            
            if(mysqli_num_rows($sql) > 0)
            {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                }
                $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");

                mysqli_query($this->db, "UPDATE flight_bookings set passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");

            }
            else
            {
                $response = array('success'=> "0",'error'  => "Oops! There is Something Wrong! Please contact your site Administrator");
                $this->response($this->json($response),200);
            }

        }
    }

    //----------------------------------People -Dashboard------------------------------//

    private function addAirline()
    {
        $airline_code = $this->_request['airline_code'];
        $ICAO_code = $this->_request['ICAO_code'];
        $IATA_designator = $this->_request['IATA_designator'];
        $call_sign = $this->_request['call_sign'];
        $airline_name = $this->_request['airline_short_name'];
        $airline_full_name = $this->_request['airline_full_name'];
        $flight_status = $this->_request['flight_status_link'];
        $cabin_luggage = $this->_request['cabin_luggage'];
        $checkin_luggage = $this->_request['checkin_luggage'];
        $baggage_policy = $this->_request['cabin_baggage_policy'];
        $checkin_baggage_police = $this->_request['checkin_baggage_policy'];
        $excess_baggage_policy = $this->_request['excess_baggage_policy'];
        $pet_carriage_policy = $this->_request['pet_carriage_policy'];
        $state_regulation_policy = $this->_request['state_regulation_policy'];
        $FAQs = $this->_request['faqs_link'];
        $itinerary_information = $this->_request['itinerary_information'];
        $carriage_conditions = $this->_request['carriage_conditions'];
        $customer_support_no = $this->_request['customer_support_no'];

        try {

            mysqli_query($this->db, "INSERT INTO airlines (airline_code, airline_full_name,airline_short_name,flight_status_link,cabin_baggage_policy,checkin_baggage_policy,excess_baggage_policy,pet_carriage_policy,state_regulation_policy,faqs_link,itinerary_information,carriage_conditions,ICAO_code,IATA_designator,call_sign,cabin_luggage,checkin_luggage,customer_support_no) VALUES ('$airline_code', '$airline_full_name','$airline_name','$flight_status','$baggage_policy','$checkin_baggage_police','$excess_baggage_policy','$pet_carriage_policy','$state_regulation_policy','$FAQs','$itinerary_information','$carriage_conditions','$ICAO_code','$IATA_designator','$call_sign','$cabin_luggage','$checkin_luggage','$customer_support_no')");

            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

            $response = array('success' => "1", 'error' => '', 'message' => 'Airline data inserted successfully!');
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 406);
        }
    }

    //*********************************************************************************************************************//
    //Group Auth (Level 2)
    //**************************************************************************************************//

    private function getAllAuthoneFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $type = $this->_request['type'];
        try {

            $query = "SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id')
						order by b.id desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_approver == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '1') {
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

                    $departure_date = $rlt['departure_date'];

                    if ($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($departure_date) + 86400)) {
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
                    // array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        // array_push($result, $rlt);
                    }
                    
                    array_push($result, $rlt);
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

    private function getAllAuthtwoFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $type = $this->_request['type'];
        try {

            $query = "SELECT b.*,
						sg.subgroup_name, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date
						from flight_bookings `b`
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						where b.group_id in (select id from `groups` where authenticater_id = '$auth_id')
						order by b.id desc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_taxivaxi_color = 'blue';

                    $status_approver = $rlt['status_approver'];

                    $status_company = '';
                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_approver == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } elseif ($status_approver == '1') {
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

                    $departure_date = $rlt['departure_date'];

                    if ($status_approver == '2' || $status_spoc == '2' || $status_auth_taxivaxi == '2') {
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
                    } elseif (time() < (strtotime($departure_date) + 86400)) {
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
                    // array_push($result, $rlt);

                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($departure_date) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        // array_push($result, $rlt);
                    }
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

    private function getAllApproverFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkApprover($token_id);
        $type = $this->_request['type'];
        try {
            switch ($type) {
                case '1': //ALL
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id'
						AND b.status_spoc != 2 AND b.status_approver NOT IN (0,2,4) AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '2': //Active Pending
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc = 1 AND b.status_approver IN (0,4) AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '3': //Active Approved
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date > DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_approver = 1 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '4': //Archived
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						AND b.departure_date <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_approver != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '5': //Cancelled
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name
						from flight_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						where b.approver_id = '$auth_id' and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2)
						order by b.id desc";
                        break;
                    }
            }

            $sql = mysqli_query($this->db, $query);
            $current_time = time();
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $people = array();
                    $sql2 = mysqli_query($this->db, "SELECT * from people `p` left join people_flight_bookings `pb` on pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;
                    array_push($result, $rlt);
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

    private function acceptApproverFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = '';
        $booking_status = $this->_request['booking_status'];
        $approved_by = 'NOM';
        if ($booking_status != '4') {
            //To be approved through mail, so access token will not be checked
            $auth_id = $this->checkAuthtwo($token_id);
            $approved_by = 'ZOM';
        }

        $booking_id = $this->_request['booking_id'];
        $approval_key = $this->_request['approval_key'];
        $sms_nodes = array();
        try {
            $q = "UPDATE flight_bookings set status_approver = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE flight_bookings set status_approver = '1',  status_auth_taxivaxi=0, high_price_approval_time = now(), status='Price Request Approved' where id = '$booking_id' and approval_key = '$approval_key'";
            }

            $query = mysqli_query($this->db, $q);
            if (mysqli_affected_rows($this->db) > 0) {
                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,fa.name `approver_name`, fa.email `approver_email`, fa.contact_no `approver_contact`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
					left join users `u` on b.user_id = u.id
					left join flight_approvers `fa` on b.approver_id = fa.id
                    left join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Unable to fetch Booking Details");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }

                //Email to spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingApproved($booking_details, $oes, $approved_by, 'spoc');
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Approved BY NOM", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, $approved_by, 'spoc');
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Approved BY NOM", $mail_body);
                }
                
                //Email to Employee
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingApproved($booking_details, $oes, $approved_by, 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Approved BY NOM", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingApproved($booking_details, $oes, $approved_by, 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Approved BY NOM", $mail_body);
                        }
                        
                    }
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . "\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";
                    sendSMS($booking_details['user_contact'], $sms_spoc);
                    //sms to taxivaxi

                    $m = "New Flight Request Generated.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nTaxiVaxi";
                    //sendESMS('9881102875', $m);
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

                newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array('booking_id' => $booking_id, 'message' => "Booking ID $ref_no Accepted Successfully");
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function acceptAuthtwoFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->_request['booking_id'];
        $sms_nodes = array();
        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id' and 
        group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");

        if (!mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }

        $status = 'Approved';
        try {
            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 2', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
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
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendSMS($booking_details['user_contact'], $sms_spoc);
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

                //Email to spoc
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'spoc');
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Approved", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, 'Approver 2', 'spoc');
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Approved", $mail_body);
                }
                
                //Email to Employee
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Approved", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingApproved($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Approved", $mail_body);
                        }
                        
                    }
                }

                $result = array('booking_id' => $booking_id, 'message' => "Booking ID #$ref_no Approved Successfully");
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Approve!! Please report.');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectAuthoneFlightBooking()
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

            $query = "SELECT id from flight_bookings where id = '$booking_id' and status_auth_taxivaxi = 0";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }

            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by = 'Approver 1' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no 
                `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,
                ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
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
                $sms_sender_id = $booking_details['sms_sender_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }

                //Email to spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'spoc',$booking_details['user_name']);
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, 'Approver 1', 'spoc',$booking_details['user_name']);
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body);
                }
                

                //Email to Employees
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body);
                        }
                       
                    }
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_HOTEL_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($booking_details['user_contact'], $m);

                    //SMS to Approver 1
                    /* $m = "Dear ".$booking_details['approver1_name'].",\n\nBus Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nBus Type: ".$booking_details['bus_type_priority_1']."\n\nPlease call at ".TAXIVAXI_HOTEL_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m); */
                }
                else if ($sms_sender_id == 'COTRAV'){
                    // $template_name = "booking_rejected_by_approver"; 
                    // $placeholders = [
                    //     'name' => $booking_details['user_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['user_contact'],
                    //     'placeholders' => $placeholders
                    // ];
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                }


                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe['people_name'],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        
                        $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                    
                }

                newsmstemplatefunction($sms_nodes,$sms_sender_id);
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

    private function acceptAuthoneFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->_request['booking_id'];
        $sms_nodes = array();
        $sql = mysqli_query($this->db, "SELECT id, admin_id FROM flight_bookings where id = '$booking_id' and subgroup_id IN (SELECT id from subgroups where authenticater_id = '$auth_id')");

        if (!mysqli_num_rows($sql) > 0) {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }

        $status = 'Approved';
        try {
            $q = "UPDATE flight_bookings set status_approver = '1', approved_by = 'Approver 1', status_auth_taxivaxi=0, auth_accept_time=now(), status='$status' where id = '$booking_id'";

            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "SELECT b.*, g.zone_name, u.user_name, u.user_contact, u.email, u.user_cid,
                ssi.sender_id `sms_sender_id`, a.corporate_name
					from flight_bookings `b`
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
                $sms_sender_id = $booking_details['sms_sender_id'];
                $corporate_name = $booking_details['corporate_name'];
                $spoc_name = $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];
                $from_city = $booking_details['from_city'];
                $to_city = $booking_details['to_city'];
                $departure_date = date('d M Y',strtotime($booking_details['departure_date']));
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Booking ID " . $booking_details['reference_no'] . " has been approved.\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendSMS($booking_details['user_contact'], $sms_spoc);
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

                //Email to spoc
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'spoc');
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Approved", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingApprovedSpoc($booking_details, $oes, 'Approver 1', 'spoc');
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Approved", $mail_body);
                }
                
                //Email to Employee
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingApproved($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Approved", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingApproved($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Approved", $mail_body);
                        }
                        
                    }
                }

                //Whatsapp Message to TaxiVaxi
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                $dynamicData = ["$ref_no", "$corporate_name", "$spoc_name", "$from_city", "$to_city", "$departure_date", "$spoc_contact"];
                
                if($admin_id != '1')
                {
                    $to_numbers = ["918010412355","919654491644","918178001970","918750940991"];
                    sendMultiplePostURL("new_flight_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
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


    private function rejectAuthtwoFlightBooking()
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
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver', rejected_by='Approver 2' where id = '$booking_id'");
            if (mysqli_affected_rows($this->db) > 0) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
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
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }

                //Email to spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 2', 'spoc',$booking_details['user_name']);
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, 'Approver 2', 'spoc',$booking_details['user_name']);
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body);
                }
                

                //Email to Employees
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingRejected($booking_details, $oes, 'Approver 2', 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body);
                        }
                        
                    }
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($booking_details['user_contact'], $m);
                    //SMS to Approver 1
                    /* $m = "Dear ".$booking_details['approver2_name'].",\n\nflight Booking is rejected.\n\nID: ".$booking_details['reference_no']."\n\nFrom: ".$booking_details['pickup_city']."\nTo: ".$booking_details['drop_city']."\nJourney Date: ".$booking_details['date_of_journey']."\nflight Type: ".$booking_details['flight_type_priority_1']."\n\nPlease call at ".TAXIVAXI_FLIGHT_NUMBER." for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['approver2_contact'], $m); */
                }
                else if ($sms_sender_id == 'COTRAV'){
                    // $template_name = "booking_rejected_by_approver"; 
                    // $placeholders = [
                    //     'name' => $booking_details['user_name'],
                    //     'reference_no' => $booking_details['reference_no'],
                    // ];
                    // $sms_nodes[] = [
                    //     'template_name' => $template_name,
                    //     'contact_no' => $booking_details['user_contact'],
                    //     'placeholders' => $placeholders
                    // ];
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                }

                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe['people_name'],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        
                        $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                    
                }

                newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while rejecting the booking!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectApproverFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkApprover($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = '';
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        }

        $approval_key = $this->_request['approval_key'];

        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By NOM' where id = '$booking_id' and approval_key = '$approval_key'");
            if (mysqli_affected_rows($this->db) > 0) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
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
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }

                //Email to spoc
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = flightBookingRejected($booking_details, $oes, 'NOM', 'spoc',$booking_details['user_name']);
                    sendEmail($booking_details['email'], "$ref_no | Flight Booking Rejected By NOM", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, 'NOM', 'spoc',$booking_details['user_name']);
                    sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Rejected By NOM", $mail_body);
                }
                

                //Email to Employees
                foreach ($oes as $oe) 
                {
                    if($oe['people_email'] != $booking_details['email'])
                    {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingRejected($booking_details, $oes, 'NOM', 'oe', $oe["people_name"]);
                            sendEmail($oe['people_email'], "$ref_no | Flight Booking Rejected By NOM", $mail_body, "flight@taxivaxi.com");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctflightBookingRejected($booking_details, $oes, 'NOM', 'oe', $oe["people_name"]);
                            sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Rejected By NOM", $mail_body);
                        }
                        
                    }
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($booking_details['user_contact'], $sms_spoc);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_rejected_by_approver"; 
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

                newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => "Booking ID $ref_no Rejected Successfully");
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while rejecting the booking!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function rejectSpocFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->_request['booking_id'];
        $sms_nodes= array();
        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_spoc = '2', spoc_cancel_date=now(),status=3 where id = '$booking_id'");
            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,ssi.sender_id `sms_sender_id`,
						a.corporate_name from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
                        left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
						where b.id = '$booking_id' ");
                // $resultb = mysqli_fetch_array($sqlb);

                //Generete common varialble for email
                // $pickup_datetime = date();
                if (mysqli_num_rows($sqlb) > 0) {
                    $booking_details = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $ref_no = $booking_details['reference_no'];
                    $admin_id = $booking_details['admin_id'];
                    $sms_sender_id = $booking_details['sms_sender_id'];

                    $sqlt = mysqli_query($this->db, "SELECT
                    p.*
                    from people_flight_bookings `pb`
                    left join people `p` on pb.people_id = p.id
                    where pb.booking_id = '$booking_id'");

                    $oes = array();
                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                        $oes[] = $resultt;
                    }
                    
                    
                    
                    foreach ($oes as $oe) 
                    {
                       
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = flightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                                sendEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body, "flight@taxivaxi.com");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingRejected($booking_details, $oes, 'Approver 1', 'oe', $oe["people_name"]);
                                sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body);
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
                        }
                        
                    }
                    
                    
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                
               

    
                newsmstemplatefunction($sms_nodes,$sms_sender_id);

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
    //Get All Bookings with Details
    private function getAllFlightBookings()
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
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxivaxiFlightBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {

            switch ($type) {
                case '1': //Active (Unassigned)
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                                from flight_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                                left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                WHERE b.departure_date > DATE_SUB(now(), INTERVAL 1 DAY)
                                AND b.status_spoc != 2 and b.status_approver = 1 and b.status_auth_taxivaxi NOT IN (2,3)";
                        break;
                    }
                case '4': //Archived Assigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                                from flight_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                                left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                where b.departure_datetime_taxivaxi < DATE_SUB(NOW(), INTERVAL 1 DAY)
                                AND b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and b.is_cancelled = 0";
                        break;
                    }
                case '3': //Archived Unassigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                        u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                        from flight_bookings `b`
                        left join users `u` on b.user_id = u.id
                        left join `groups` `g` on b.group_id = g.id
                        left join admins `a` on g.admin_id = a.id
                        left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                        left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                        where b.departure_date < DATE_SUB(NOW(), INTERVAL 1 DAY)
                        AND b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 ";
                        break;
                    }
                case '5': //Cancelled /Rejected
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                                from flight_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                                left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                where b.status_spoc = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2 OR b.is_cancelled = 1";
                        break;
                    }
                case '2': //Active (Assigned)
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                                from flight_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                                left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                where b.departure_datetime_taxivaxi > DATE_SUB(NOW(), INTERVAL 1 DAY)
                                AND b.status_spoc = 1 AND b.status_approver = 1 AND b.status_auth_taxivaxi = 3 AND b.is_cancelled = 0";
                        break;
                    }
                case '6': //Active Splitted Bookings
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `accepted_by_name`,tc.username `assigned_by_name`
                                from flight_bookings `b`
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.last_accepted_by = tb.id
                                left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
                                where b.departure_datetime_taxivaxi > DATE_SUB(NOW(), INTERVAL 60 DAY)
                                AND b.status_spoc = 1 AND b.status_approver = 1 AND b.status_auth_taxivaxi = 3 
                                AND b.is_cancelled = 0 AND b.reason_of_booking LIKE '%Splitted%'";
                        break;
                    }
            }

            // Get Operation Management Access Details
            /*$user_id = $this->_request['user_id'];
            $sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 7");
            $rslt_access = "";
            while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
                //array_push($rslt_access, $rlt);
                $rslt_access = $rlt['admin_id'] . ",";
            }

            if (mysqli_num_rows($sql_get_access) > 0) {
                $query .= " AND b.admin_id IN ('$rslt_access')";
            }*/

            if ($type == '3' || $type == '4' || $type == '5') {
                $query .= " order by b.departure_date desc LIMIT 3000";
            } else {
                $query .= " order by b.departure_date asc";
            }
            
            //echo $query;
            // END Get Operation Management Access Details

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];

                    /*$sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid`, pb.id from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2)) {
                        array_push($people, $rlt2);
                    } */

                    /*$query_fbts = "SELECT tbts.*,ta.username from flight_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                    $sql3 = mysqli_query($this->db, $query_fbts);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {
                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
                    }*/

                    /*$sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from
				flight_booking_accept_log `fbal`
                                left join taxivaxi_admins `ta` on fbal.taxivaxi_user_id = ta.id
				WHERE fbal.booking_id = '$booking_id' ORDER BY fbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];
                    } else {
                        $rlt['accepted_by_name'] = '';
                    }*/

                    //$rlt['taxi_booking_status'] = $taxivaxi_comment1;
                    //$rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;
                    
                    //Splitted Booking ID and Date
                    $reason_of_booking = $rlt['reason_of_booking'];
                    $actual_booking_date = "NA";
                    
                    $rlt['splitted_booking_date'] = 'NA';
                    
                    // Constructing the regular expression dynamically
                    $pattern = '/\b' . preg_quote("TVFLY", '/') . '\w+\b/';
                    
                    //echo strpos($reason_of_booking,"plitted Booking of"); die;
                    
                    if(strpos($reason_of_booking,"plitted Booking of") > 0)
                    {
                        //echo strpos($reason_of_booking,"Splitted Booking of");
                        if (preg_match($pattern, $reason_of_booking, $matches)) 
                        {
                            $splitted_booking_ref_no = $matches[0];
                            $sql_sp = mysqli_query($this->db, "SELECT booking_datetime from flight_bookings where reference_no = '$splitted_booking_ref_no'");

                            while ($rlt_sp = mysqli_fetch_array($sql_sp, MYSQLI_ASSOC)) 
                            {
                                $actual_booking_date = $rlt_sp['booking_datetime'];
                                $rlt['splitted_booking_date'] = date('d M Y H:i', strtotime($actual_booking_date));
                            }
                        } 
                        else 
                        {
                            $rlt['splitted_booking_date'] = 'NA';
                        }
                    }

                    $rlt['People'] = $people;
                    $result[] = $rlt;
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

    private function acceptTaxivaxiFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='Accepted By TaxiVaxi', last_accepted_by = '$auth_id' where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO flight_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");

                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while accepting the booking!!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function rejectTaxivaxiFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $reason = mysqli_escape_string($this->db, $this->_request['reason_cancel']);
        $cancelled_by = $this->_request['cancelled_by'];
        $cancellation_rate = $this->_request['cancellation_rate'];
        $cancellation_charge = $this->_request['cancellation_charge'];
        $tax_rate = $this->_request['tax_rate'];
        $tax = $this->_request['tax'];
        $taxivaxi_charge = $this->_request['taxivaxi_charge'];
        $taxivaxi_tax_rate = $this->_request['taxivaxi_tax_rate'];
        $taxivaxi_tax_charge = $this->_request['taxivaxi_tax_charge'];
        $sub_total = $this->_request['sub_total'];

        $img_string = $this->_request['img_string'];
        $img_ext = $this->_request['img_ext'];
        $img_name = $this->save_image($img_string, $img_ext, 'cancel_request_proofs', $booking_id);
        $image_url = BASE_URL_IMG . "cancel_request_proofs/" . $img_name;
        if (!$cancelled_by) {
            $cancelled_by = 'TaxiVaxi';
        }

        try {
            if ($cancelled_by) {
                switch ($cancelled_by) {
                    case 'Spoc':{
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 1':{
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set
							auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 2':{
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set
							auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'
							where id = '$booking_id'");
                            break;
                        }
                    case 'TaxiVaxi':{
                            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = 2, taxivaxi_reject_time = now(), taxivaxi_comment = '$reason',status='Rejected By TaxiVaxi' where id = '$booking_id'");
                            break;
                        }
                }
            }

            if ($query) {
                mysqli_query($this->db, "INSERT INTO flight_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                mysqli_query($this->db, "UPDATE flight_bookings set last_rejected_by = '$auth_id',last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no 
                `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,
                ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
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
                    $booking_details['booking_id'] = $booking_details['reference_no'];
                    $ref_no = $booking_details['reference_no'];
                    $is_assign = $booking_details['is_assign'];
                    $sms_sender_id = $booking_details['sms_sender_id'];
                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }

                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                if ($is_assign == 0) {
                    // if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_rejected_by_cotrav"; 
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
                    
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    
                    $dynamicData = [$user_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);

                    if ($sms_sender_id == 'COTRAV'){
                        $mail_body = ctflightBookingRejectedSpoc($booking_details, $oes, 'Cotrav', 'spoc',$booking_details['user_name']);
                        sendCotravEmail($booking_details['email'], "$ref_no | Flight Booking Rejected", $mail_body);
                    }
                    
    
                    //Email to Employees
                    foreach ($oes as $oe) 
                    {
                        if($oe['people_email'] != $booking_details['email'])
                        {
                            if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctflightBookingRejected($booking_details, $oes, 'Cotrav', 'oe', $oe["people_name"]);
                                sendCotravEmail($oe['people_email'], "$ref_no | Flight Booking Rejected", $mail_body);
                            }
                           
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
                            
                            $people_name = $oe['people_name'];
                            $refno = $booking_details['reference_no'];
                    
                            $dynamicData = [$people_name,$refno,'Flight',TAXIVAXI_FLIGHT_NUMBER];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);
                        }
                        
                    }

                }

                newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully', 'SMS SPOC' => $sms_spoc);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Oops!!! Something Went Wrong while rejecting the booking!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function assignFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $seat_type = $this->_request['seat_type_0'];
        $trip_type = $this->_request['trip_type'];
        $flight_type = $this->_request['flight_type'];
        $fare_type = $this->_request['fare_type'];
        $is_extra_baggage_included = $this->_request['is_extra_baggage_included'];
        $extra_baggage = $this->_request['extra_baggage'];
        $booking_id = $this->_request['booking_id'];
        $flight_name = $this->_request['flight_name_0'];
        $flight_number = $this->_request['flight_no_0'];
        $pnr_number = $this->_request['pnr_no_0'];
        $portal_used = $this->_request['portal_used'];
        $departure_datetime_taxivaxi = $this->_request['depart_0'];
        $departure_point_taxivaxi = $this->_request['from_0'];
        $total_ex_tax_fees = $this->_request['total_ex_tax_fees'];
        $tax_and_fees = $this->_request['tax_and_fees'];
        $gst_k3 = $this->_request['gst_k3'];
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $no_of_stops = $this->_request['no_of_stops'];
        $no_of_seats = $this->_request['no_of_seats'];

        if ($this->_request['no_of_stops_return']) {
            $no_of_stops_return = $this->_request['no_of_stops_return'];
        } else {
            $no_of_stops_return = 0;
        }
        $sms_nodes = array();
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_ticket = $this->_request['vendor_ticket'];

        $fare_screenshot = $this->_request['fare_screenshot'];
        $mmt_fare = $this->_request['mmt_fare'];
        $client_fare = $this->_request['client_fare'];

        $terms_and_conditions = mysqli_escape_string($this->db, $this->_request['terms_and_conditions']);
        // $cabin_luggage = $this->_request['cabin_luggage'];
        // $checkin_luggage = $this->_request['checkin_luggage'];
        $comment = mysqli_escape_string($this->db, $this->_request['comment']);
        $no_of_seats = $this->_request['no_of_seats'];
        $people_id = $this->_request['people_id'];
        $is_pricing_display = 0;

        $date_change_charges = $this->_request['date_change_charges'];
        $seat_charges = $this->_request['seat_charges'];
        $meal_charges = $this->_request['meal_charges'];
        $extra_baggage_charges = $this->_request['extra_baggage_charges'];
        $fast_forward_charges = $this->_request['fast_forward_charges'];
        $vip_service_charges = $this->_request['vip_service_charges'];
        $total = $total_ex_tax_fees + $tax_and_fees + $gst_k3 + $date_change_charges + $seat_charges + $meal_charges + $extra_baggage_charges + $fast_forward_charges + $vip_service_charges;

        //Each flight details
        $flights = array();
        $return_flights = array();
        for ($i = 0; $i <= $no_of_stops; $i++) {
            $flights[$i]['from_city'] = $this->_request['from_' . $i];
            $flights[$i]['to_city'] = $this->_request['to_' . $i];
            $flights[$i]['departure_datetime'] = $this->_request['depart_' . $i];
            $flights[$i]['arrival_datetime'] = $this->_request['arrival_' . $i];
            $flights[$i]['flight_name'] = $this->_request['flight_name_' . $i];
            $flights[$i]['checked_bg'] = $this->_request['checked_bg_' . $i];
            $flights[$i]['cabin_bg'] = $this->_request['cabin_bg_' . $i];
            $flights[$i]['flight_no'] = $this->_request['flight_no_' . $i];
            $flights[$i]['pnr_no'] = $this->_request['pnr_no_' . $i];
            $flights[$i]['gst_k3'] = $this->_request['gst_k3'];
            $flights[$i]['total'] = $this->_request['total'];
            $flights[$i]['seat_type'] = $this->_request['seat_type_' . $i];

            if ($i > 0) {
                $via = array();
                $via[] = $this->_request['from_' . $i];
                $flights[$i]['via'] = implode(', ', $via);
            }

            for ($j = 0; $j < $no_of_seats; $j++) {
                $flights[$i]['people'][$j]['people_id'] = $this->_request['people_id_' . $i . '_' . $j];
                $flights[$i]['people'][$j]['ticket_no'] = $this->_request['ticket_no_' . $i . '_' . $j];
                $flights[$i]['people'][$j]['meal_include'] = $this->_request['meal_include_' . $i . '_' . $j];
            }
        }

        //If Roundtrip, Return Flight Details
        if ($trip_type == 'Round Trip') {
            for ($i = 0; $i <= $no_of_stops_return; $i++) {
                $return_flights[$i]['from_city'] = $this->_request['from_' . $i . '_return'];
                $return_flights[$i]['to_city'] = $this->_request['to_' . $i . '_return'];
                $return_flights[$i]['departure_datetime'] = $this->_request['depart_' . $i . '_return'];
                $return_flights[$i]['arrival_datetime'] = $this->_request['arrival_' . $i . '_return'];
                $return_flights[$i]['flight_name'] = $this->_request['flight_name_' . $i . '_return'];
                $return_flights[$i]['checked_bg'] = $this->_request['checked_bg_' . $i . '_return'];
                $return_flights[$i]['cabin_bg'] = $this->_request['cabin_bg_' . $i . '_return'];
                $return_flights[$i]['flight_no'] = $this->_request['flight_no_' . $i . '_return'];
                $return_flights[$i]['pnr_no'] = $this->_request['pnr_no_' . $i . '_return'];
                $return_flights[$i]['seat_type'] = $this->_request['seat_type_' . $i . '_return'];

                for ($j = 0; $j < $no_of_seats; $j++) {
                    $return_flights[$i]['people'][$j]['people_id'] = $this->_request['people_id_' . $i . '_' . $j . '_return'];
                    $return_flights[$i]['people'][$j]['ticket_no'] = $this->_request['ticket_no_' . $i . '_' . $j . '_return'];
                    $return_flights[$i]['people'][$j]['meal_include'] = $this->_request['meal_include_' . $i . '_' . $j . '_return'];
                }
            }
        }

        $from_city = $flights[0]['from_city'];
        $to_city = $flights[$no_of_stops]['to_city'];

        $flight_type_sms = $from_city . " - " . $to_city;

        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }

        try {
            //Get RM1 and RM2
            $query = mysqli_query($this->db, "SELECT rm1.email `rm1_email`, rm2.email `rm2_email` from flight_bookings `b` left join admin_rms `rm` on b.admin_id = rm.admin_id left join taxivaxi_admins `rm1` on rm.rm1_id = rm1.id left join taxivaxi_admins `rm2` on rm.rm2_id = rm2.id where b.id = '$booking_id' LIMIT 1");

            $rm1_email = '';
            $rm2_email = '';
            $cc = array();
            if (mysqli_num_rows($query) > 0) {
                $rlt = mysqli_fetch_array($query, MYSQLI_ASSOC);
                $rm1_email = $rlt['rm1_email'];
                $rm2_email = $rlt['rm2_email'];
            }

            if ($rm1_email && $rm2_email) {
                $cc = array($rm1_email => $rm1_email);
            }

            $query = mysqli_query($this->db, "UPDATE flight_bookings set seat_type = '$seat_type', trip_type = '$trip_type', flight_type = '$flight_type', flight_name = '$flight_name', flight_number = '$flight_number', departure_datetime_taxivaxi = '$departure_datetime_taxivaxi', ticket_number ='$ticket_number', pnr_number = '$pnr_number', portal_used = '$portal_used', departure_point_taxivaxi = '$departure_point_taxivaxi', no_of_stops = $no_of_stops, is_assign = 1, status_auth_taxivaxi = 3, status = 'Assigned' , taxivaxi_assign_time=now(), vendor_bill_no = '$vendor_bill_no', terms_and_conditions = '$terms_and_conditions', fare_type = '$fare_type', is_extra_baggage_included = '$is_extra_baggage_included', extra_baggage = '$extra_baggage', no_of_stops_return = '$no_of_stops_return', fare_screenshot = '$fare_screenshot', mmt_fare = '$mmt_fare', client_fare = '$client_fare', last_tracking_status = '$comment', last_assigned_by = '$auth_id' where id = '$booking_id'");

            if ($query) {
                $query = "SELECT id FROM flight_booking_flights WHERE booking_id = '$booking_id'";
                $result = mysqli_query($this->db, $query);
                
                $oes = array();
                while ($rltp = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
                    $oes[] = $rltp['id'];
                }
                
                foreach ($oes as $key => $oe) {
                    mysqli_query($this->db, "DELETE from flight_passenger_details where flight_booking_flight_id = '$oe'");
                }

                mysqli_query($this->db, "DELETE from flight_booking_flights where booking_id = '$booking_id'");

                
                foreach ($flights as $flight) {
                    mysqli_query($this->db, "INSERT INTO flight_booking_flights (booking_id, flight_name, flight_no, pnr_no, from_city, to_city, departure_datetime, arrival_datetime,seat_type,cabin_luggage,checked_in_luggage) VALUES ('$booking_id', '" . $flight['flight_name'] . "', '" . $flight['flight_no'] . "', '" . $flight['pnr_no'] . "', '" . $flight['from_city'] . "', '" . $flight['to_city'] . "', '" . $flight['departure_datetime'] . "', '" . $flight['arrival_datetime'] . "','" . $flight['seat_type'] . "', '" . $flight['cabin_bg'] . "', '" . $flight['checked_bg'] . "')");
                    $flight_booking_flight_id = mysqli_insert_id($this->db);

                    foreach ($flight['people'] as $people) {
                        mysqli_query($this->db, "INSERT INTO flight_passenger_details (flight_booking_flight_id,ticket_no, people_id,meal_include) VALUES ('$flight_booking_flight_id','" . $people['ticket_no'] . "', '" . $people['people_id'] . "','" . $people['meal_include'] . "')");
                    }
                }

                foreach ($return_flights as $flight) {
                    mysqli_query($this->db, "INSERT INTO flight_booking_flights (booking_id, is_return, flight_name, flight_no, pnr_no, from_city, to_city, departure_datetime, arrival_datetime,seat_type,cabin_luggage,checked_in_luggage) VALUES ('$booking_id', '1', '" . $flight['flight_name'] . "', '" . $flight['flight_no'] . "', '" . $flight['pnr_no'] . "', '" . $flight['from_city'] . "', '" . $flight['to_city'] . "', '" . $flight['departure_datetime'] . "', '" . $flight['arrival_datetime'] . "','" . $flight['seat_type'] . "', '" . $flight['cabin_bg'] . "', '" . $flight['checked_bg'] . "')");
                    $flight_booking_flight_id = mysqli_insert_id($this->db);

                    foreach ($flight['people'] as $people) {
                        mysqli_query($this->db, "INSERT INTO flight_passenger_details (flight_booking_flight_id, ticket_no, people_id,meal_include,is_return) VALUES ('$flight_booking_flight_id', '" . $people['ticket_no'] . "', '" . $people['people_id'] . "','" . $people['meal_include'] . "',1)");
                    }
                }

                mysqli_query($this->db, "INSERT INTO flight_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$comment','$booking_id','$auth_id',NOW())");

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.flight_mgmt_fee,a.flight_mgmt_fee_international, a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level,
					a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id, a.notification_to_passengers,
					u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
					p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
					left join users `u` on b.user_id = u.id
					left join people_flight_bookings `pb` on pb.booking_id = b.id
					left join people `p` on pb.people_id = p.id
					left join admins `a` on b.admin_id = a.id
					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where  b.id = '$booking_id' LIMIT 1");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $depart_date = date('d M Y H:i', strtotime($resultb['departure_datetime_taxivaxi']));
                $invoice_id = $resultb['invoice_id'];
                $reference_no = $resultb['reference_no'];
                $sms_sender_id = $resultb['sms_sender_id'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $notification_to_passengers = $resultb['notification_to_passengers'];
                $admin_id = $resultb['admin_id'];

                 /* To put in right Invoice bucket */
                 $has_billing_spoc_auth_level = $resultb['has_billing_spoc_auth_level'];
                 $has_billing_admin_auth_level = $resultb['has_billing_admin_auth_level'];
 
                 if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {
                     $invoice_status = 1;
                 } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {
                     $invoice_status = 2;
                 } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {
                     $invoice_status = 6;
                 }
 
                 /* End - To put in right Invoice bucket */

                $is_archived_booking = 0;

                if (strtotime($depart_date) < time()) {
                    $is_archived_booking = 1;
                }

                if ($notification_to_passengers == '0') {
                    $is_archived_booking = 1;
                }

                //Shall be replaced with proper Sender Name from the Database Later
                if ($sms_sender_id == 'TLPARO') {
                    $sms_sender_name = 'TravelParo';
                    $send_email = 0;
                    $is_archived_booking = 1;
                } else {
                    $sms_sender_name = 'TaxiVaxi';
                }
                
                /*if($admin_id == '93')
                    $is_archived_booking = 1;*/

                $booking_details = $resultb;

                $flight_type = $booking_details['flight_type'];
                $trip_type = $booking_details['trip_type'];
                $no_of_seats = $booking_details['no_of_seats'];

                $people = array();

                $sqlp = mysqli_query($this->db, "SELECT p.* FROM people p INNER JOIN people_flight_bookings pb ON p.id = pb.people_id WHERE pb.booking_id = '$booking_id'");
                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                    // Loop through the number of seats
                    $people[] = $rltp;
                }

                $booking_details['People'] = $people;

                $booking_details['total_ex_tax_fees'] = $total_ex_tax_fees;
                $booking_details['tax_and_fees'] = $tax_and_fees;
                $booking_details['gst_k3'] = $gst_k3;
                $booking_details['pnr_number'] = $pnr_number;

                /* $response = array('success' => "0", 'error' => $booking_details);
                $this->response($this->json($response),200); */
                //$this->sendErrorResponse($trip_type." - ".$flight_type);

                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
                if ($flight_type == 'Domestic') {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
                } else {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_international']; //Percentage
                    if ($admin_id == 1) {
                        $flight_mgmt_fee = (($total / $no_of_seats) * $flight_mgmt_fee) / 100;
                    }

                }

                if ($flight_mgmt_fee < $resultb['flight_mgmt_fee']) {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
                }

                if ($seat_type == 'Business') {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_business'];
                }

                if ($resultb['usage_type'] == 'Web Checkin') {
                    $flight_mgmt_fee = $resultb['flight_mgmt_fee_web_checkin'];
                }

                if ($trip_type == 'Round Trip')
                //If Round Trip
                {
                    $flight_mgmt_fee = $flight_mgmt_fee * 2;
                }

                $flight_mgmt_fee = round($flight_mgmt_fee * $no_of_seats, 2);

                //Create Invoice
                $taxivaxi_tax_rate = 18;

                $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
                $mgmt_fee_cgst_rate = 9; //floatval($this->_request['mgmt_fee_cgst_rate']);
                $mgmt_fee_sgst_rate = 9; //floatval($this->_request['mgmt_fee_sgst_rate']);
                $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
                $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
                $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);

                $billing_state_id = $booking_details['billing_state_id'];
                if ($billing_state_id != 35) {
                    // If not Delhi
                    $mgmt_fee_cgst_rate = 0;
                    $mgmt_fee_sgst_rate = 0;
                    $mgmt_fee_igst = ($flight_mgmt_fee * $mgmt_fee_igst_rate) / 100;
                    $taxivaxi_tax_charge = $mgmt_fee_igst;
                } else {
                    $mgmt_fee_igst_rate = 0;
                    $mgmt_fee_cgst = ($flight_mgmt_fee * $mgmt_fee_cgst_rate) / 100;
                    $mgmt_fee_sgst = ($flight_mgmt_fee * $mgmt_fee_sgst_rate) / 100;
                    $taxivaxi_tax_charge = $mgmt_fee_cgst + $mgmt_fee_sgst;
                }

                $sub_total = $total + $flight_mgmt_fee + $taxivaxi_tax_charge;

                $booking_details['total'] = $total;
                $booking_details['mgmt_fee_cgst_rate'] = $mgmt_fee_cgst_rate;
                $booking_details['mgmt_fee_sgst_rate'] = $mgmt_fee_sgst_rate;
                $booking_details['mgmt_fee_igst_rate'] = $mgmt_fee_igst_rate;
                $booking_details['mgmt_fee_cgst'] = $mgmt_fee_cgst;
                $booking_details['mgmt_fee_sgst'] = $mgmt_fee_sgst;
                $booking_details['mgmt_fee_igst'] = $mgmt_fee_igst;
                $booking_details['taxivaxi_charge'] = $flight_mgmt_fee;
                $booking_details['sub_total'] = $sub_total;
                $booking_details['baggage_policy'] = $baggage_policy;
                $booking_details['baggage_policy'] = $baggage_policy;
                $booking_details['is_pricing_display'] = 0;

                $ticket_html = '';
                $voucher_html = '';

                $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_short_name = '$flight_name' and flightType='$flight_type' LIMIT 1");
                while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                    $airlineDetails[] = $rlta;
                }
                
                $result = mysqli_query($this->db, "SELECT * FROM flight_charges_paid_by_taxivaxi WHERE booking_id = $booking_id");

                if (mysqli_num_rows($result) > 0) {
                    // Update the existing row
                    mysqli_query($this->db, "UPDATE flight_charges_paid_by_taxivaxi SET
                                    date_change_charges = '$date_change_charges',
                                    meal_charges = '$meal_charges',
                                    seat_charges = '$seat_charges',
                                    extra_baggage_charges = '$extra_baggage_charges',
                                    fast_forward_charges = '$fast_forward_charges',
                                    vip_service_charges = '$vip_service_charges',
                                    modified=now()
                                    WHERE booking_id = $booking_id");

                    if (mysqli_error($this->db)) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db),
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    // Insert a new row
                    mysqli_query($this->db, "INSERT INTO flight_charges_paid_by_taxivaxi (booking_id, date_change_charges, meal_charges, seat_charges, extra_baggage_charges, fast_forward_charges, vip_service_charges)
                                    VALUES ('$booking_id', '$date_change_charges', '$meal_charges', '$seat_charges', '$extra_baggage_charges', '$fast_forward_charges', '$vip_service_charges')");

                    if (mysqli_error($this->db)) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db),
                        );
                        $this->response($this->json($response), 200);
                    }
                }
                
                $sql = mysqli_query($this->db, "SELECT * from flight_charges_paid_by_taxivaxi where flight_charges_paid_by_taxivaxi.booking_id = '$booking_id' ORDER BY booking_id DESC LIMIT 1");
                while ($rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $paid_by_taxivaxi_charges[] = $rltt;
                }

                $booking_details['paid_by_taxivaxi_charges'] = $paid_by_taxivaxi_charges;
                if($admin_id === '69'){
                     $ticket_html = $this->createConceptTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                }else{
                   if ($sms_sender_id == 'TLPARO') {
                    $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
                    } else if ($sms_sender_id == 'TXIVXI'){
                        $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                    } else if ($sms_sender_id == 'COTRAV'){
                        $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                    } 
                }
                    
                
                
                if($admin_id === '69'){
                    $voucher_html = $this->createConceptTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                }else{
                    if ($sms_sender_id == 'TLPARO') {
                        $voucher_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
                    } else if ($sms_sender_id == 'TXIVXI'){
                        $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    } else if ($sms_sender_id == 'COTRAV'){
                       $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    }
                }

                
                

                $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);
                
                $file_name = basename($file_path);
                $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;
                
                $voucher_file_path = $this->createPDF($booking_details, $voucher_html, 0, 1);
                $voucher_file_name = basename($voucher_file_path);
                $voucher = $this->get_image_url() . "flight_tickets/" . $voucher_file_name;
                
                if (!$invoice_id) {
                    mysqli_query($this->db, "INSERT INTO flight_invoice (booking_id,ticket,voucher,vendor_ticket,total,taxivaxi_charge,taxivaxi_tax_rate,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi, tax_and_fees, total_ex_tax_fees, gst_k3, status) VALUES ('$booking_id','$ticket', '$voucher', '$vendor_ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi','$tax_and_fees','$total_ex_tax_fees','$gst_k3', '$invoice_status')");

                    $invoice_id = mysqli_insert_id($this->db);
                } else {
                    mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket', voucher = '$voucher', vendor_ticket='$vendor_ticket', total = '$total',taxivaxi_charge = '$flight_mgmt_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate',mgmt_fee_igst_rate ='$mgmt_fee_igst_rate' ,mgmt_fee_cgst_rate = '$mgmt_fee_igst_rate',mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate',mgmt_fee_igst = '$mgmt_fee_igst',mgmt_fee_cgst = '$mgmt_fee_cgst',mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi', tax_and_fees = '$tax_and_fees', total_ex_tax_fees = '$total_ex_tax_fees', gst_k3 = '$gst_k3' WHERE  id = '$invoice_id'");
                }

                mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$booking_id','$total','$paid_by_taxivaxi','$auth_id')");

                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                
                
                if (mysqli_num_rows($sqlp) > 0) {
                    $i = 1;
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $people_id = $rltp['id'];
                        $people_name = $rltp['people_name'];
                        $whatsapp_param_array = array(array("type" => "text", "text" => "$people_name"), array("type" => "text", "text" => "$reference_no"), array("type" => "text", "text" => "$flight_name ($flight_number)"), array("type" => "text", "text" => "$pnr_number"), array("type" => "text", "text" => "$flight_type_sms"), array("type" => "text", "text" => "$seat_type"), array("type" => "text", "text" => "$trip_type"), array("type" => "text", "text" => "$depart_date"), array("type" => "text", "text" => "$departure_point_taxivaxi"), array("type" => "text", "text" => TAXIVAXI_FLIGHT_NUMBER));
                        if ($is_archived_booking == 0) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $template_name = "Flight Booking Approved"; 
                           
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                    'flight' => $flight_name,
                                    'pnr_no' => $pnr_number,
                                    'flight_type' => $flight_type_sms,
                                    'seat_type' => $seat_type,
                                    'trip_type' => $trip_type,
                                    'boarding_time' => $depart_date,
                                    'boarding_at' => $departure_point_taxivaxi,
                                    'number' => TAXIVAXI_FLIGHT_NUMBER
                                ];

                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $rltp['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            } else if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                ];

                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $rltp['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }
                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nFlight: $flight_name ($flight_number)\nPNR No.: $pnr_number\nFlight Type: $flight_type_sms\nSeat Type: $seat_type\nTrip Type: $trip_type\nBoarding Time: $depart_date\nBoarding at:$departure_point_taxivaxi\n\nIn case of any query, please call at " . TAXIVAXI_FLIGHT_NUMBER . ".\n\nRegards,\nTaxiVaxi";
                            //$chat = new CHAT();
                            //$chat->send_wha_msg($msg,'91'.$rltp['people_contact']);
                            // sendSMS($rltp['people_contact'], $msg);
                            $people_contact = $rltp['people_contact'];
                            $dynamicData = [$people_name,$reference_no,"$flight_name ($flight_number)","$pnr_number","$flight_type_sms","$seat_type","$trip_type","$depart_date","$departure_point_taxivaxi",TAXIVAXI_FLIGHT_NUMBER];
                            if ($sms_sender_id == 'TXIVXI'){
                                $this->sendWhatsappMessage('flight_booking_assigned', $dynamicData, $voucher, '91'.$people_contact,$reference_no);
                            }else if($sms_sender_id == 'COTRAV'){
                                sendCheerioWhatsTXIVXIappMessage($rltp['people_contact'],'flight_booking_assigned2', $dynamicData,$ticket);
                            }
                            //$response = array('success' => "0", 'error' => $res);
                            //$this->response($this->json($response), 200);
                        }

                        $oes[] = $rltp;
                        $i++;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Passengers Not Found");
                    $this->response($this->json($response), 200);
                }

                //Email to spoc
                
                if ($is_archived_booking == 0) {
                    if($admin_id === '69'){
                        $mail_body = flightConceptBookingAssigned($booking_details, $oes, 'spoc');
                        $mail_subject = $booking_details['reference_no'] . " - " . $oes[0]['people_name'] . " - " . $booking_details['from_city'] . "-" . $booking_details['to_city'] . " Confirmed";

                        $cc = '';
                        sendConceptSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Flight Details Confirmed " , $mail_body, 'bookings@cotrav.co', $cc, '', $voucher_file_path);
                    }else{
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = flightBookingAssigned($booking_details, $oes, 'spoc');
    
                            $mail_subject = $booking_details['reference_no'] . " - " . $oes[0]['people_name'] . " - " . $booking_details['from_city'] . "-" . $booking_details['to_city'] . " Confirmed";
    
                            $cc = '';
                            if ($booking_details['admin_id'] == '138')
                                sendSwiftMail_New('sapna@pragati.group',$booking_details['reference_no'] . " | Flight Details Confirmed " , $mail_body, 'flight@taxivaxi.com', $cc, '', $voucher_file_path);
    
                            sendSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Flight Details Confirmed " , $mail_body, 'flight@taxivaxi.com', $cc, '', $voucher_file_path);
                            /*if ($rm1_email == '') {
                                sendSwiftMail_New($booking_details['user_email'], $mail_subject, $mail_body, 'flight@taxivaxi.com', '', '', $voucher_file_path);
                            } else {
                                sendSwiftMail_New($booking_details['user_email'], $mail_subject, $mail_body, 'flight@taxivaxi.com', '', $rm1_email, $voucher_file_path);
                            }*/
                        }else if ($sms_sender_id == 'COTRAV'){
    
                            $mail_body = ctflightBookingAssigned($booking_details, $oes, 'spoc');
    
                            $mail_subject = $booking_details['reference_no'] . " - " . $oes[0]['people_name'] . " - " . $booking_details['from_city'] . "-" . $booking_details['to_city'] . " Confirmed";
    
                            $cc = '';
                            if ($booking_details['admin_id'] == '138')
                            sendCotravSwiftMail_New('sapna@pragati.group', $booking_details['reference_no'] . " | Flight Details Confirmed " , $mail_body, 'bookings@cotrav.co', $cc, '', $voucher_file_path);
    
                            sendCotravSwiftMail_New($booking_details['user_email'], $booking_details['reference_no'] . " | Flight Details Confirmed " , $mail_body, 'bookings@cotrav.co', $cc, '', $voucher_file_path);
                            /*if ($rm1_email == '') {
                                sendCotravSwiftMail_New($booking_details['user_email'], $mail_subject, $mail_body, 'bookings@cotrav.co', '', '', $voucher_file_path);
                            } else {
                                sendCotravSwiftMail_New($booking_details['user_email'], $mail_subject, $mail_body, 'bookings@cotrav.co', '', $rm1_email, $voucher_file_path);
                            }*/
                        }
                    }

                    
                    //Email to employee
                    foreach ($oes as $oe) {
                        if ($oe['people_email'] != '' && $oe['people_email'] != 'NA') 
                        {
                            if($oe['people_email'] != $booking_details['user_email'])
                            {
                                if($admin_id === '69'){
                                    $mail_body = flightConceptBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                    $mail_subject = $booking_details['reference_no'] . " | Flight Details Confirmed ";
    
                                    sendConceptSwiftMail_New($oe['people_email'], $mail_subject, $mail_body, 'bookings@cotrav.co', '', '', $voucher_file_path);
                                }else{
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = flightBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                        $mail_subject = $booking_details['reference_no'] . " | Flight Details Confirmed ";
    
                                        sendSwiftMail_New($oe['people_email'], $mail_subject, $mail_body, 'flight@taxivaxi.com', '', '', $voucher_file_path);
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $mail_body = ctflightBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                        $mail_subject = $booking_details['reference_no'] . " | Flight Details Confirmed ";
    
                                        sendCotravSwiftMail_New($oe['people_email'], $mail_subject, $mail_body, 'bookings@cotrav.co', '', '', $voucher_file_path);
    
                                    }
                                }
                            }
                        }
                    }
                }
                newsmstemplatefunction($sms_nodes,$sms_sender_id);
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

    private function getAllFlightInvoices()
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
            if($type == '100') //All Unbilled After 01st April 2023
            {
                $query = "SELECT
                    b.*,bl.bill_reference_no,
                    i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                    u.user_cid, u.user_name, u.user_contact,
                    a.corporate_code, a.corporate_name
                    from flight_bookings `b`
                    left join users `u` on b.user_id = u.id
                    left join subgroups `sg` on b.subgroup_id = sg.id
                    left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                    left join `groups` `g` on b.group_id = g.id
                    left join group_authenticater `ga` on g.authenticater_id = ga.id
                    left join flight_invoice `i` on b.invoice_id = i.id
                    left join bills `bl` on i.bill_id = bl.id
                    left join admins `a` on b.admin_id=a.id
                    where b.is_invoice = 1 and i.status IN (1,2,3,6,7) AND b.booking_datetime > '2023-04-01'";
            }
            elseif ($type != '3') {
                //This can be 3 or 7
                $query = "SELECT
                    b.*,bl.bill_reference_no,
                    i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                    u.user_cid, u.user_name, u.user_contact,
                    a.corporate_code, a.corporate_name
                    from flight_bookings `b`
                    left join users `u` on b.user_id = u.id
                    left join subgroups `sg` on b.subgroup_id = sg.id
                    left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                    left join `groups` `g` on b.group_id = g.id
                    left join group_authenticater `ga` on g.authenticater_id = ga.id
                    left join flight_invoice `i` on b.invoice_id = i.id
                    left join bills `bl` on i.bill_id = bl.id
                    left join admins `a` on b.admin_id=a.id
                    where b.is_invoice = 1 and i.status = '$type'";
            } else {
                $query = "SELECT
                            b.*,bl.bill_reference_no,
                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                            u.user_cid, u.user_name, u.user_contact,
                            a.corporate_code, a.corporate_name
                            from flight_bookings `b`
                            left join users `u` on b.user_id = u.id
                            left join subgroups `sg` on b.subgroup_id = sg.id
                            left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                            left join `groups` `g` on b.group_id = g.id
                            left join group_authenticater `ga` on g.authenticater_id = ga.id
                            left join flight_invoice `i` on b.invoice_id = i.id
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
                    $booking_id = $rlt['id'];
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

    private function viewFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, fc.date_change_charges, fc.seat_charges, fc.meal_charges, fc.extra_baggage_charges, fc.fast_forward_charges, fc.vip_service_charges,
            fcp.date_change_charges AS cancel_date_change_charges, fcp.seat_charges AS cancel_seat_charges, fcp.meal_charges AS cancel_meal_charges, fcp.extra_baggage_charges AS cancel_extra_baggage_charges, fcp.fast_forward_charges AS cancel_fast_forward_charges, fcp.vip_service_charges AS cancel_vip_service_charges, ta.username AS created_by,
            u.user_name, u.email AS user_email, u.user_contact, sga.name `Approver1_Name`, ga.name `Approver2_Name`,
            i.total, i.taxivaxi_charge, i.taxivaxi_tax_charge,i.old_vendor_ticket, i.sub_total, i.ticket, i.voucher, i.vendor_ticket, i.paid_by_taxivaxi, i.total_ex_tax_fees, i.tax_and_fees, i.gst_k3, i.is_cancelled, i.cancellation_charge,
            i.created AS invoice_created, i.is_billed, bills.bill_reference_no, bills.created_at AS bill_created, i.comment_client, i.comment_taxivaxi, i.status AS invoice_status, al.cabin_baggage_policy,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 
			sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`
            FROM flight_bookings `b`
            INNER JOIN users `u` ON b.user_id = u.id
            INNER JOIN subgroups `sg` ON b.subgroup_id = sg.id
            LEFT JOIN subgroup_authenticater `sga` ON sga.id = sg.authenticater_id
            INNER JOIN `groups` `g` ON b.group_id = g.id
            LEFT JOIN group_authenticater `ga` ON ga.id = g.authenticater_id
            LEFT JOIN flight_invoice `i` ON b.invoice_id = i.id
            LEFT JOIN airlines `al` ON b.flight_name = al.airline_short_name
            LEFT JOIN bills ON i.bill_id = bills.id
            LEFT JOIN flight_charges_paid_by_taxivaxi `fc` ON fc.booking_id = b.id
            LEFT JOIN flight_cancellation_paid_by_taxivaxi `fcp` ON fcp.booking_id = b.id
            LEFT JOIN taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
            WHERE b.id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql);
                $no_of_seats = $result['no_of_seats'];

                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Unbilled';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Cleared by SPOC';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Corection Needed';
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
                        $result['invoice_status_str'] = 'Correction Needed';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Cancelled';
                        break;
                    case '9':
                        $result['invoice_status_str'] = 'Tentative Bill Generated';
                        break;
                    case '10':
                        $result['invoice_status_str'] = 'Proforma Invoice Generated';
                        break;
                }

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
							p.*,pb.id as employee_booking_id
							from people `p`
							INNER join people_flight_bookings `pb` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;

                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 0");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $sql1 = mysqli_query($this->db, "SELECT * from flight_passenger_details where flight_booking_flight_id = {$rlt2['id']} order by id ASC");
                    while ($rlt3 = mysqli_fetch_array($sql1)) {
                        $rlt2['passenger_data'][] = $rlt3;
                    }
                    array_push($result2, $rlt2);
                }
                $result['Flights'] = $result2;

                //Return Flight Details
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 1 order by id ASC");
                // $response = array('success' => "0", 'error' => "SELECT * from flight_booking_flights where booking_id = '$booking_id' and is_return = 1 ");
                // $this->response($this->json($response), 200);
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $sql1 = mysqli_query($this->db, "SELECT * from flight_passenger_details where flight_booking_flight_id = {$rlt2['id']} and is_return = 1 order by id ASC");
                     while ($rlt3 = mysqli_fetch_array($sql1)) {
                        $rlt2['passenger_data'][] = $rlt3;
                    }
                    array_push($result2, $rlt2);
                }
                $result['ReturnFlights'] = $result2;

                /* $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_tracking_status where booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2))
                {
                array_push($result2, $rlt2);
                }
                $result['Tracking_Status'] = $result2; */

                $result['assigned_by'] = '';
                $result['assign_date'] = '';

                $sql2 = mysqli_query($this->db, "SELECT l.id, l.created_by, ta.username `assigned_by`, l.created `assigned_at` from flight_invoice_log `l` LEFT JOIN taxivaxi_admins `ta` ON l.created_by = ta.id where booking_id = '$booking_id' ORDER BY l.created DESC LIMIT 1");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $result['assigned_by'] = $rlt2['assigned_by'];
                    $result['assign_date'] = $rlt2['assigned_at'];
                }

                //Add Approved By Name
                $result['approved_by_name'] = "NA";

                if($result['approved_by'] == 'Approver 1')
                    $result['approved_by_name'] = $result['Approver1_Name'];
                elseif($result['approved_by'] == 'Approver 2')
                    $result['approved_by_name'] = $result['Approver2_Name'];
                

                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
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

    public function saveBillPDF()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters
        $bill_id = $this->_request['bill_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no,b.from_city,b.to_city,b.booking_datetime,b.departure_date, b.pnr_number, b.ticket_number, b.flight_name, b.flight_number, b.departure_datetime_taxivaxi, b.flight_type, b.seat_type, b.usage_type,
					p.people_name, p.people_contact, i.total_ex_tax_fees, i.tax_and_fees, i.gst_k3, i.meal_price,
					i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst, i.is_cancelled, i.cancellation_charge,i.cancellation_fee_cgst, i.cancellation_fee_sgst, i.cancellation_fee_igst,
					bills.bill_reference_no, bills.created_at `bill_date`, bills.bill_amount, bills.bill_type,
					a.billing_name, a.billing_address_line1,a.billing_address_line2, a.billing_address_line3, bills.billing_entity,
					be.entity_name, be.gst_id `entity_gst_id`, be.address_1, be.address_2, be.address_3, be.contact_name, be.contact_no, a.billing_state_id, a.gst_id, b.admin_id
					from flight_bookings `b`
					inner join people_flight_bookings `pb` on pb.booking_id = b.id
					inner join people `p` on pb.people_id = p.id
					inner join admins `a` on a.id = b.admin_id
					inner join flight_invoice `i` on i.booking_id = b.id
					inner join bills on i.bill_id = bills.id
					left join billing_entities `be` on be.admin_id = a.id and bills.billing_entity = be.entity_name
					where b.is_invoice = 1 and i.bill_id = '$bill_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $ref_no = $rlt['bill_reference_no'];
                $rlt['tax'] = $rlt['taxivaxi_tax_charge'];

                $cancellation_charge = $rlt['cancellation_charge'];
                $total_ex_tax_fees = $rlt['total_ex_tax_fees'];

                $rlt['cancelled_text'] = '';

                if ($cancellation_charge != 0) {
                    $total_ex_tax_fees = $cancellation_charge;
                    $rlt['total'] = $total_ex_tax_fees;
                    $rlt['tax_and_fees'] = 0;
                    $rlt['cancelled_text'] = "<strong style=\"color: red\"> (Cancelled)</strong>";
                }

                if ($rlt['tax_and_fees'] != '0') {
                    $rlt['total'] = $total_ex_tax_fees;
                    $rlt['tax_and_fees_html'] = '<tr><th align="left">Fees and Taxes</th><td>' . $this->toLocalNumberFormat($rlt['tax_and_fees']) . '</td></tr>';
                }

                $rlt['meal_price_html'] = '';
                if ($rlt['meal_price'] != '0') {
                    $rlt['meal_price_html'] = '<tr><th align="left">Meal Charges</th><td>' . $this->toLocalNumberFormat($rlt['meal_price']) . ' (Reimbursement)</td></tr>';
                }
                $gst_id = '';
                if (!$rlt['entity_gst_id']) {
                    $gst_id = $rlt['gst_id'];
                } else {
                    $gst_id = $rlt['entity_gst_id'];
                }

                if ($gst_id == '') {
                    echo "GST ID Not available for the selected entity<br>";
                }

                $gst_code = substr($gst_id, 0, 2);

                $rlt['gst_id'] = $gst_id;

                //echo $gst_code; die;

                if ($gst_code == '07') {
                    //Delhi
                    $tax = $rlt['tax'];
                    $cgst = $this->toLocalNumberFormat($tax / 2);
                    $sgst = $this->toLocalNumberFormat($tax / 2);

                    $rlt['gst_html'] = '<tr><th align="left">CGST [9%]</th><td>' . $cgst . '</td></tr><tr><th align="left">SGST [9%]</th><td>' . $sgst . '</td></tr><tr>
							<th align="left">IGST</th><td>NA</td></tr>';
                } else {
                    $tax = $rlt['tax'];
                    $igst = $this->toLocalNumberFormat($tax);

                    $rlt['gst_html'] = '<tr><th align="left">CGST</th><td>NA</td></tr><tr><th align="left">SGST</th><td>NA</td></tr><tr>
							<th align="left">IGST [18.00%]</th><td>' . $igst . '</td></tr>';
                }

                //Billing Address
                $billing_address = '';
                if ($rlt['address_1']) {
                    $billing_address = $rlt['address_1'] . "<br>" . $rlt['address_2'] . "<br>" . $rlt['address_3'];
                } else {
                    $billing_address = $rlt['billing_address_line1'] . "<br>" . $rlt['billing_address_line2'] . "<br>" . $rlt['billing_address_line3'];
                }

                if ($billing_address == '') {
                    $response = array('success' => "0", 'error' => 'Please add billing address for Entity');
                    $this->response($this->json($response), 200);
                    //echo "$bill_id - Please add billing address for Entity";
                }
                $rlt['billing_address'] = $billing_address;

                if (!$rlt['billing_entity']) {
                    $rlt['billing_entity'] = $rlt['billing_name'];
                }

                $bill_html = $this->createBillHTML($rlt);

                $filename = $this->createPDF($rlt, $bill_html, 1);

                sleep(2); //Wait for 2 seconds to save the file.
                $result = array('access_token' => $token_id, 'bill_file' => $filename, 'bill_reference_no' => $ref_no);
                $success = array('success' => "1", 'message' => "", 'error' => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Problem in Generating Flight Bill PDF');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    //Request for Higher Bucket Approval By TaxiVaxi
    private function requestHighPriceApproval()
    { //If price is more than 5000/-
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $price_range = $this->_request['price_range'];
        $reason = '';
        if ($this->_request['reason_high_price_approval']) {
            $reason = $this->_request['reason_high_price_approval'];
        }

        $key = md5(time());

        try {
            $query = mysqli_query($this->db, "UPDATE flight_bookings set status_approver = 4, reason_high_price_approval = '$reason', price_range = '$price_range', high_price_request_time = now(), status_auth_taxivaxi = 4,status='Pending for Price Approval', approval_key = '$key' where id = '$booking_id'");
            if ($query) {

                $sql = mysqli_query($this->db, "select b.*,u.user_cid,u.user_name,u.user_contact,u.email,fa.name `approver_name`, fa.email `approver_email`, fa.contact_no `approver_contact`, ga.name `zom_name`, ga.contact_no `zom_contact`,ssi.sender_id `sms_sender_id`
					from flight_bookings `b`
					left join users `u` on b.user_id = u.id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on g.authenticater_id = ga.id
					left join flight_approvers `fa` on b.approver_id = fa.id
                    left join admins `a` on b.admin_id = a.id 
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");

                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Error in fetching Booking");
                    $this->response($this->json($response), 200);
                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];

                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_flight_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");

                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                if ($sms_sender_id == 'TXIVXI'){
                    //Email to approvers
                    $mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested for price approval for the Flight Booking Raised By Your Team. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>ZOM: " . $booking_details['zom_name'] . " (" . $booking_details['zom_contact'] . ")<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Departure Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Class: " . $booking_details['seat_type'] . "<br>Trip Type: " . $booking_details['trip_type'] . "<br>Price Range Available: " . $price_range . "<br>TaxiVaxi Comment: " . $reason . "<br><br>Please call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.<br><br><a href='https://corporate.taxivaxi.com/accept-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-success'>Accept</button></a>&nbsp;&nbsp;&nbsp;<a href='https://corporate.taxivaxi.com/reject-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-danger'>Reject</button></a><br><br>Regards,<br>TaxiVaxi Corporate";
                    sendEmail($booking_details['approver_email'], "$ref_no | Request for Price Approval", $mail_body, "flight@taxivaxi.com");
                }else if ($sms_sender_id == 'COTRAV'){
                    //Email to approvers
                    $mail_body = "Dear Sir/Ma'am,<br><br>Cotrav has requested for price approval for the Flight Booking Raised By Your Team. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>ZOM: " . $booking_details['zom_name'] . " (" . $booking_details['zom_contact'] . ")<br>From: " . $booking_details['from_city'] . "<br>To: " . $booking_details['to_city'] . "<br>Departure Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Class: " . $booking_details['seat_type'] . "<br>Trip Type: " . $booking_details['trip_type'] . "<br>Price Range Available: " . $price_range . "<br>Cotrav Comment: " . $reason . "<br><br>Please call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.<br><br><a href='https://cotrav.co/accept-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-success'>Accept</button></a>&nbsp;&nbsp;&nbsp;<a href='https://cotrav.co/reject-flight-booking/" . $booking_id . "/" . $key . "' target='_blank'><button class='btn-danger'>Reject</button></a><br><br>Regards,<br>Cotrav";
                    sendCotravEmail($booking_details['approver_email'], "$ref_no | Request for Price Approval", $mail_body);
                }
                

                $result = array('booking_id' => $booking_id, 'message' => "Price approval requested successfully for Booking ID $ref_no!!!");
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

    //-----------------------------------------Utility-----------------------------------//

    private function getAllAirlines()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "select * from airlines where is_deleted = 0");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Airlines' => $result);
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

    private function viewAirline()
    {
        $airline_name = $this->_request['airline_name'];

        try {
            $sql = mysqli_query($this->db, "SELECT * from airlines where airline_name = '$airline_name'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            }
            $response = array('success' => "1", 'error' => "", "response" => $result);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function checkAdmin($token_id)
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

    private function checkEmployee($token_id)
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

    private function checkApprover($token_id)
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
					approver_id from flight_approver_access_tokens
 					where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['approver_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }

    private function checkAuthone($token_id)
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

    private function checkAuthtwo($token_id)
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

    private function checkTaxivaxiAdmin($token_id)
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

    private function getAdminFlightBookingReport()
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
            $query = "SELECT b.id,b.assessment_city,b.zone_name,
					b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,b.no_of_stops,b.departure_datetime_taxivaxi,b.is_invoice,
					b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,INSERT(b.pnr_number, 4, 1, 'R') `pnr_number`,g.group_name, sg.subgroup_name, u.user_name, u.user_cid,
					i.total, i.is_cancelled `is_invoice_cancelled`, i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, i.sub_total, i.is_auto_cleared_by_spoc, i.status `invoice_status`, i.meal_price, bill.bill_reference_no
					from flight_bookings `b`
					left join users `u` on u.id = b.user_id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join flight_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.admin_id = '$admin_id'";

            if ($from_date && $to_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.created between '$from_date' and '$to_date'";
                } else {
                    $query .= " and b.departure_date between '$from_date' and '$to_date'";
                }

            } elseif ($from_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.created between '$from_date' and now()";
                } else {
                    $query .= " and b.departure_date between '$from_date' and now()";
                }

            }

            if ($ass_code) {
                $query .= " and b.assessment_code = '$ass_code'";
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
                    $booking_id = $rlt['id'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Trip Type'] = $rlt['trip_type'];
                    $rlt2['Flight Type'] = $rlt['flight_type'];
                    $rlt2['Seat Type'] = $rlt['seat_type'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['To City'] = $rlt['to_city'];
                    $rlt2['Departure Date'] = $rlt['departure_date'];
                    $rlt2['Departure Time'] = "NA";
                    $rlt2['Arrival Date'] = "NA";
                    $rlt2['Arrival Time'] = "NA";

                    if ($rlt['is_invoice'] == '1') {
                        $rlt2['Departure Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                        $rlt2['Departure Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                        $no_of_stops = $rlt['no_of_stops'];
                        $flights = array();
                        $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                        while ($flt = mysqli_fetch_array($sql2)) {
                            array_push($flights, $flt);
                        }

                        $arrival_time = $flights[$no_of_stops]['arrival_datetime'];

                        $rlt2['Arrival Date'] = explode(' ', $arrival_time)[0];
                        $rlt2['Arrival Time'] = explode(' ', $arrival_time)[1];
                    }

                    $rlt2['Booking Status'] = $rlt['booking_status'];

                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }

                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . "(" . $rlt3['people_cid'] . "), ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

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
                    $rlt2['Flight Name'] = $rlt['flight_name'];
                    $rlt2['Flight Number'] = $rlt['flight_number'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                    $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                    $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                    $rlt2['Ticket Price'] = $rlt['total'];
                    $rlt2['Meal Charges'] = $rlt['meal_price'];
                    $rlt2['Cancellation Charge'] = "NA";
                    $rlt2['Tax On Cancellation'] = "NA";
                    if ($rlt['is_invoice_cancelled'] == '1') {
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                        $rlt2['Tax On Cancellation'] = $rlt['tax'];
                    }
                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (@18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];

                    if ($rlt['is_auto_cleared_by_spoc'] == '1') {
                        $rlt2['Is Auto Approved'] = 'Yes';
                    } else {
                        $rlt2['Is Auto Approved'] = 'No';
                    }

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];

                    array_push($result, $rlt2);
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

    private function getSpocFlightBookingReport()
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
            $query = "SELECT b.id,b.assessment_city,
					b.reference_no as booking_id,b.reason_of_booking,b.from_city,b.to_city,b.usage_type,b.trip_type,b.seat_type,b.flight_type,b.booking_datetime,b.assessment_code,b.status `booking_status`,
					b.status_spoc,b.status_approver,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.departure_date,b.return_date,b.flight_name,b.flight_number,b.pnr_number,g.group_name,g.zone_name,
					sg.subgroup_name,u.user_name,u.user_cid,i.total,i.is_cancelled `is_invoice_cancelled`,i.cancellation_charge,i.tax,i.tax_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from flight_bookings `b`
					left join users `u` on u.id = b.user_id
					left join `groups` `g` on b.group_id = g.id
					left join group_authenticater `ga` on ga.id = g.authenticater_id
					left join subgroups `sg` on b.subgroup_id = sg.id
					left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join flight_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.user_id = '$spoc_id'";

            if ($from_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.created between '$from_date' and now()";
                } else {
                    $query .= " and b.departure_date between '$from_date' and now()";
                }

            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.created between '$from_date' and '$to_date'";
                } else {
                    $query .= " and b.departure_date between '$from_date' and '$to_date'";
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
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Trip Type'] = $rlt['trip_type'];
                    $rlt2['Flight Type'] = $rlt['flight_type'];
                    $rlt2['Seat Type'] = $rlt['seat_type'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['To City'] = $rlt['to_city'];
                    $rlt2['Departure Date'] = $rlt['departure_date'];
                    $rlt2['Return Date'] = "NA";

                    if ($rlt['trip_type'] == 'Round Trip') {
                        $rlt2['Return Date'] = $rlt['return_date'];
                    }

                    $rlt2['Booking Status'] = $rlt['booking_status'];

                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }

                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;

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
                    $rlt2['Flight Name'] = $rlt['flight_name'];
                    $rlt2['Flight Number'] = $rlt['flight_number'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['SPOC Comment'] = $rlt['spoc_comment'];
                    /* $rlt2['Bucket Request Date'] = "";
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
                    $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                    $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                    if ($rlt['is_auto_cleared_by_spoc'] == '1') {
                        $rlt2['Is Auto Approved'] = 'Yes';
                    } else {
                        $rlt2['Is Auto Approved'] = 'No';
                    }

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];

                    array_push($result, $rlt2);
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

    private function getTaxiVaxiFlightBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $admin_id = $this->_request['admin_id'];
        $is_invoice = $this->_request['is_invoice'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $date_type = $this->_request['date_type'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }

        try {
            $query = "SELECT b.id,ta.username as created_by,tc.username as assign_by,b.assessment_city, b.tr_no, b.portal_used, b.booking_email,
                    b.reference_no as booking_id, b.reason_of_booking, b.from_city, b.to_city, b.usage_type,
                    b.trip_type, b.seat_type, b.flight_type, b.booking_datetime, b.assessment_code, 
                    b.status `booking_status`, b.no_of_stops, b.departure_datetime_taxivaxi, b.preferred_flight, 
                    b.is_invoice, b.no_of_seats, b.status_spoc,b.status_approver,b.status_auth_taxivaxi, 
                    b.auth_accept_time, b.auth_reject_time, b.spoc_cancel_date, b.taxivaxi_accept_time, 
                    b.taxivaxi_reject_time, b.taxivaxi_assign_time, b.departure_date, b.return_date, 
                    b.flight_name, b.flight_number, b.pnr_number, b.ticket_number, g.group_name, g.zone_name,
                    sg.subgroup_name, u.user_name, u.user_cid, i.total, i.is_cancelled `is_invoice_cancelled`, 
                    i.cancellation_charge, i.tax, i.tax_rate, i.taxivaxi_charge, i.taxivaxi_tax_charge, 
                    i.sub_total, i.is_auto_cleared_by_spoc, i.meal_price, i.total_ex_tax_fees, i.tax_and_fees, 
                    i.gst_k3, i.paid_by_taxivaxi,i.cancellation_paid_by_taxivaxi, bill.bill_reference_no, 
                    bill.created_at `bill_date`, fcp.date_change_charges, fcp.seat_charges, 
                    fcp.meal_charges, fcp.extra_baggage_charges, fcp.fast_forward_charges, fcp.vip_service_charges, 
                    fc.date_change_charges `cancel_date_change_charges`,fc.seat_charges `cancel_seat_charges`, 
                    fc.meal_charges `cancel_meal_charges`, fc.extra_baggage_charges `cancel_extra_baggage_charges`, 
                    fc.fast_forward_charges `cancel_fast_forward_charges`, fc.vip_service_charges `cancel_vip_service_charges`, 
                    fc.total_paid_by_taxivaxi `total_cancellation_paid_by_taxivaxi`, a.corporate_name, b.billing_entity,b.last_reject_date as reject_time,b.last_reject_reason as reject_reason
                    FROM flight_bookings `b`
                    INNER JOIN admins `a` ON b.admin_id = a.id 
                    left join users `u` on u.id = b.user_id
                    left join `groups` `g` on b.group_id = g.id
                    left join group_authenticater `ga` on ga.id = g.authenticater_id
                    left join subgroups `sg` on b.subgroup_id = sg.id
                    left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join flight_invoice i on i.booking_id = b.id
                    left join bills `bill` on i.bill_id = bill.id
                    left join flight_charges_paid_by_taxivaxi `fcp` on fcp.booking_id=b.id
                    left join flight_cancellation_paid_by_taxivaxi `fc` on fc.booking_id=b.id
                    left join taxivaxi_admins `ta` ON b.taxivaxi_user_id = ta.id
                    left join taxivaxi_admins `tc` ON b.last_assigned_by = tc.id
					where 1";

            if ($date_type == "booking_date") {
                $query .= " and b.booking_datetime between '$from_date' and '$to_date'";
            } elseif ($is_invoice == '1') {
                $query .= " and b.departure_datetime_taxivaxi between '$from_date' and '$to_date'";
            } else {
                $query .= " and b.departure_date between '$from_date' and '$to_date'";
            }

            if ($is_invoice) {
                $query .= " and b.is_invoice = 1";
            }
            if ($admin_id != 'all') {
                $query .= " and b.admin_id = '$admin_id'";
            }

            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $booking_id = $rlt['id'];
                    $rlt2['Client Name'] = $rlt['corporate_name'];
                    $rlt2['Billing Entity'] = $rlt['billing_entity'];
                    $rlt2['Booking Email'] = $rlt['booking_email'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Travel Request Code'] = $rlt['tr_no'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Created By'] = $rlt['created_by'];
                    $rlt2['Assigned By'] = $rlt['assign_by'];
                    $rlt2['Usage Type'] = $rlt['usage_type'];
                    $rlt2['Trip Type'] = $rlt['trip_type'];
                    $rlt2['Flight Type'] = $rlt['flight_type'];
                    $rlt2['Seat Type'] = $rlt['seat_type'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['To City'] = $rlt['to_city'];
                    $rlt2['Preferred Flight'] = $rlt['preferred_flight'];
                    $rlt2['Departure Date'] = $rlt['departure_date'];
                    $rlt2['Departure Time'] = "NA";
                    $rlt2['Arrival Date'] = "NA";
                    $rlt2['Arrival Time'] = "NA";

                    if ($rlt['is_invoice'] == '1') {
                        $rlt2['Departure Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                        $rlt2['Departure Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                        $no_of_stops = $rlt['no_of_stops'];
                        $flights = array();
                        $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                        while ($flt = mysqli_fetch_array($sql2)) {
                            array_push($flights, $flt);
                        }

                        $arrival_time = $flights[$no_of_stops]['arrival_datetime'];

                        $rlt2['Arrival Date'] = explode(' ', $arrival_time)[0];
                        $rlt2['Arrival Time'] = explode(' ', $arrival_time)[1];
                    }

                    $rlt2['Booking Status'] = $rlt['booking_status'];

                    if ($rlt['is_invoice_cancelled']) {
                        $rlt2['Booking Status'] = 'Ticket Cancelled';
                    }

                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";

                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }

                    $rlt2['No Of Seats'] = $rlt['no_of_seats'];

                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $passenger_ids = '';
                    $passenger_contacts = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid, p.people_contact from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . ", ";
                        $passenger_ids .= $rlt3['people_cid'] . ", ";
                        $passenger_contacts .= $rlt3['people_contact']. ", ";
                    }

                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;
                    $rlt2['Passenger Contacts'] = rtrim($passenger_contacts, ", ");
                    $rlt2['Passenger IDs'] = rtrim($passenger_ids, ", ");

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
                    $rlt2['Flight Name'] = $rlt['flight_name'];
                    $rlt2['Flight Number'] = $rlt['flight_number'];
                    $rlt2['Ticket Number'] = $rlt['ticket_number'];
                    $rlt2['PNR Number'] = $rlt['pnr_number'];
                    $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

                    $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                    $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                    $rlt2['Total Excluding Tax and Fees'] = $rlt['total_ex_tax_fees'];
                    $rlt2['Date Change Charges'] = $rlt['date_change_charges'];
                    $rlt2['Seat Charges'] = $rlt['seat_charges'];
                    $rlt2['Meal Charges'] = $rlt['meal_charges'];
                    $rlt2['Extra Baggage Charges'] = $rlt['extra_baggage_charges'];
                    $rlt2['Fast Forward Charges'] = $rlt['fast_forward_charges'];
                    $rlt2['Vip Service Charges'] = $rlt['vip_service_charges'];

                    $rlt2['Tax and Fees'] = $rlt['tax_and_fees'];
                    $rlt2['GST/K3'] = $rlt['gst_k3'];
                    $rlt2['Ticket Price'] = $rlt['total'];
                    // $rlt2['Meal Charges'] = $rlt['meal_price'];
                    $rlt2['Cancellation Charge'] = "NA";
                    $rlt2['Tax On Cancellation'] = "NA";
                    $rlt2['Cancel Date Change Charges'] = "NA";
                    $rlt2['Cancel Seat Charges'] = "NA";
                    $rlt2['Cancel Meal Charges'] = "NA";
                    $rlt2['Cancel Extra Baggage Charges'] = "NA";
                    $rlt2['Cancel Fast Forward Charges'] = "NA";
                    $rlt2['Cancel Vip Service Charges'] = "NA";
                    $rlt2['Total Cancellation Paid By Taxivaxi'] = 'NA';
                    $rlt2['Cancellation Date'] = $rlt['reject_time'];
                    $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
                    if ($rlt['is_invoice_cancelled'] == '1') {
                        $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                        $rlt2['Tax On Cancellation'] = $rlt['tax'];
                        $rlt2['Cancel Date Change Charges'] = $rlt['cancel_date_change_charges'];
                        $rlt2['Cancel Seat Charges'] = $rlt['cancel_seat_charges'];
                        $rlt2['Cancel Meal Charges'] = $rlt['cancel_meal_charges'];
                        $rlt2['Cancel Extra Baggage Charges'] = $rlt['cancel_extra_baggage_charges'];
                        $rlt2['Cancel Fast Forward Charges'] = $rlt['cancel_fast_forward_charges'];
                        $rlt2['Cancel Vip Service Charges'] = $rlt['cancel_vip_service_charges'];
                        $rlt2['Total Cancellation Paid By Taxivaxi'] = $rlt['total_cancellation_paid_by_taxivaxi'];
                    }

                    $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                    $rlt2['Service Tax (@18%)'] = $rlt['taxivaxi_tax_charge'];
                    $rlt2['Sub Total'] = $rlt['sub_total'];
                    $rlt2['Paid By TaxiVaxi'] = $rlt['paid_by_taxivaxi'];
                    $rlt2['Portal Used'] = $rlt['portal_used'];

                    $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                    $rlt2['Bill Date'] = $rlt['bill_date'];

                    array_push($result, $rlt2);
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

    public function createBillFlightInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $invoice_count = count(explode(',', $invoice_ids));
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $query2 = "SELECT b.reference_no, b.admin_id, a.corporate_code, b.billing_entity,i.* FROM flight_invoice `i` 
        INNER JOIN flight_bookings `b` on b.invoice_id = i.id 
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
        $reimbursement_amount = 0;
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
                $billing_entity = $rlt['billing_entity'];
            }
            
            $taxivaxi_charge += $rlt['taxivaxi_charge'];
            

            if($admin_id == '1')
            {
                $taxable_amount = $rlt['total'] + $rlt['taxivaxi_charge'];
                $basic_price = $taxable_amount;
            }
            else
            {
                $taxable_amount = $rlt['taxivaxi_charge'];
                $reimbursement_amount += $rlt['total'];
                $basic_price = $rlt['total'] + $rlt['taxivaxi_charge'];
            }

            $basic_value += $basic_price;

            $gst += $rlt['taxivaxi_tax_charge'];

            $total_tax = $gst;
            $sub_total += $rlt['sub_total'];

        }

        $tds = 0.02 * ($basic_value + $taxivaxi_charge);
        $payable_amount = $sub_total - $tds;


        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count, 
        payable_amount, tds, outstanding_amount, billing_entity, total_tax, basic_value, management_fee, reimbursement_amount, is_tax_invoice) 
        VALUES ('$invoice_ids', '$booking_ids', '$sub_total', 6, '$admin_id','$invoice_count', '$payable_amount', '$tds', 
        '$payable_amount', '$billing_entity', '$total_tax', '$basic_value', '$taxivaxi_charge', '$reimbursement_amount', 0)");
        $bill_id = (string) mysqli_insert_id($this->db);

        $sql_query = "UPDATE flight_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);

        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);
        $this->response($this->json($success), 200);
    }

    private function getDistance()
    {
        $loc1 = "Indrapurama, Ghaziabad, Uttar Pradesh, India";
        $loc2 = "Arwachin Bharti Bhawan Sr. Sec. School, New Delhi, Delhi, India";
        echo distanceL(str_replace(" ", "%20", $loc1), str_replace(" ", "%20", $loc2));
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

    /*
     *     Encode array into JSON
     */

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }

    private function getAllVendors()
    {
        $token_id = $this->_request['access_token'];
        //$admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM flight_vendors");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $vendor_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT * from flight_vendor_contacts where vendor_id = '$vendor_id'");
                    $contacts = array();
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $contacts[] = $rlt2;
                    }
                    $rlt['Contacts'] = $contacts;

                    // $sql2 = mysqli_query($this->db,"SELECT sum(vendor_price + delivery_fee) `total_vendor_amount` from flight_booking_quant_time where vendor_id = '$vendor_id' and created > '2018-01-23'");
                    // $rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
                    // $rlt['total_vendor_amount'] = $rlt2['total_vendor_amount'];
                    // $sql2 = mysqli_query($this->db,"SELECT sum(payment_amount) `amount_paid` from flight_vendor_payments where vendor_id = '$vendor_id' and payment_date > '2018-03-01'");
                    // $rlt2 = mysqli_fetch_array($sql2,MYSQLI_ASSOC);
                    // $rlt['amount_paid'] = $rlt2['amount_paid'];
                    // $rlt['amount_due'] = (float)$rlt['total_vendor_amount'] - (float)$rlt2['amount_paid'];

                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Vendors' => $result);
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

    private function addVendor()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_details = $this->_request['operator_details'];

        $contacts = $operator_details['contacts'];

        try {
            $query = "INSERT INTO flight_vendors (name, email, contact, address,website,beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,is_service_tax_applicable,gst_id) VALUES ('" . $operator_details['name'] . "','" . $operator_details['email'] . "','" . $operator_details['contact'] . "','" . $operator_details['address'] . "','" . $operator_details['website'] . "','" . $operator_details['beneficiary_name'] . "','" . $operator_details['beneficiary_account_no'] . "','" . $operator_details['bank_name'] . "','" . $operator_details['ifsc_code'] . "','" . $operator_details['is_service_tax_applicable'] . "','" . $operator_details['gst_id'] . "')";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $vendor_id = mysqli_insert_id($this->db);

                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['phone']) {
                        $query = "INSERT INTO flight_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";
                        mysqli_query($this->db, $query);
                    }
                }

                $result = array('access_token' => $token_id, 'message' => 'Vendor Added Successfully!', 'Vendor' => $operator_details);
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

    private function editVendor()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $vendor_id = $this->_request['vendor_id'];
        $vendor_details = $this->_request['vendor_details'];

        $contacts = $vendor_details['contacts'];

        try {

            $query = "UPDATE flight_vendors set name = '" . $vendor_details['vendor_name'] . "', email = '" . $vendor_details['vendor_email'] . "', contact = '" . $vendor_details['vendor_contact'] . "',address = '" . $vendor_details['vendor_address'] . "',website = '" . $vendor_details['website'] . "',beneficiary_name = '" . $vendor_details['beneficiary_name'] . "',beneficiary_account_no = '" . $vendor_details['beneficiary_account_no'] . "',bank_name = '" . $vendor_details['bank_name'] . "',ifsc_code = '" . $vendor_details['ifsc_code'] . "',is_service_tax_applicable = '" . $vendor_details['is_service_tax_applicable'] . "',gst_id = '" . $vendor_details['gst_id'] . "',modified = now() where id = '$vendor_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                foreach ($contacts as $contact) {
                    if ($contact['name'] && $contact['phone']) {
                        $name = $contact['name'];
                        $email = $contact['email'];
                        $phone = $contact['phone'];

                        $query = "INSERT INTO flight_vendor_contacts (vendor_id, name, email, phone) VALUES ('$vendor_id', '$name', '$email', '$phone') ON DUPLICATE KEY UPDATE name='$name';";
                        mysqli_query($this->db, $query);
                    }
                }

                $result = array('access_token' => $token_id, 'message' => 'Vendor Edited Successfully!!!', 'Vendor' => $vendor_details);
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

    private function getVendorDetails()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $vendor_id = $this->_request['vendor_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT * FROM flight_vendors where id = '$vendor_id'");

            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $vendor_id = $rlt['id'];
                $sql2 = mysqli_query($this->db, "SELECT * from flight_vendor_contacts where vendor_id = '$vendor_id'");
                $contacts = array();
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    $contacts[] = $rlt2;
                }
                $rlt['Contacts'] = $contacts;

                $sql2 = mysqli_query($this->db, "SELECT * from flight_vendor_payments where vendor_id = '$vendor_id'");
                $payments = array();
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    $payments[] = $rlt2;
                }
                $rlt['Payments'] = $payments;

                $result = array('access_token' => $token_id, 'Vendor' => $rlt);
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

    private function downloadFlightBookingReport()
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

        if (empty($booking_type)) {
            $booking_type = "1";
        }

        if (empty($invoice_id)) {
            switch ($booking_type) {
                case '1': //Active (Unassigned)
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						WHERE b.departure_date > DATE_SUB(now(), INTERVAL 1 DAY)
						AND b.status_spoc != 2 and b.status_approver != 2 and b.status_auth_taxivaxi NOT IN (2,3)";
                        break;
                    }
                case '4': //Archived Assigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						where b.departure_datetime_taxivaxi < DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 and b.is_invoice = 1 ";
                        break;
                    }
                case '3': //Archived Unassigned
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						where b.departure_date < DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 ";
                        break;
                    }
                case '5': //Cancelled /Rejected
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_approver = 2 OR b.status_auth_taxivaxi = 2 ";
                        break;
                    }
                case '2': //Active (Assigned)
                    {
                        $query = "SELECT b.*, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						where b.departure_datetime_taxivaxi > DATE_SUB(NOW(), INTERVAL 1 DAY)
						AND b.status_spoc = 1 and b.status_approver = 1 and b.status_auth_taxivaxi = 3 ";
                        break;
                    }
            }
        } else {
            if ($booking_type != '3') {
                //This can be 3 or 7
                $query = "SELECT
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on g.authenticater_id = ga.id
						left join flight_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						left join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1 and i.status = '$booking_type'";
            } else {
                $query = "SELECT
						b.*,bl.bill_reference_no,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
						u.user_cid, u.user_name, u.user_contact,
						a.corporate_code, a.corporate_name
						from flight_bookings `b`
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						left join `groups` `g` on b.group_id = g.id
						left join group_authenticater `ga` on g.authenticater_id = ga.id
						left join flight_invoice `i` on b.invoice_id = i.id
						left join admins `a` on b.admin_id=a.id
						left join bills `bl` on i.bill_id = bl.id
						where b.is_invoice = 1 and (i.status =3 or i.status=7)";
            }
        }

        // if service type = 0 means Booking Date else Service date
        if ($filter_by == '0') {
            if ($download_from_date == $download_to_date) {

            } else {
                $query .= " AND b.booking_datetime between '$download_from_date' and '$download_to_date'";
            }

        } elseif ($filter_by == '1' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4') {
            if ($download_from_date == $download_to_date) {

            } else {
                $query .= " AND b.departure_datetime_taxivaxi between '$download_from_date' and '$download_to_date'";
            }

        } else {
            if ($download_from_date == $download_to_date) {

            } else {
                $query .= " AND b.booking_datetime between '$download_from_date' and '$download_to_date'";
            }

        }

        if (!empty($booking_company_id)) {
            $query .= " AND b.admin_id = '$booking_company_id'";
        }

        $query .= " order by b.departure_date desc";

        $sql = mysqli_query($this->db, $query);

        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rlt2 = array();
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $booking_id = $rlt['id'];
            $rlt2['Assessment Code'] = $rlt['assessment_code'];
            $rlt2['Assessment City'] = $rlt['assessment_city'];
            $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
            $rlt2['Usage Type'] = $rlt['usage_type'];
            $rlt2['Trip Type'] = $rlt['trip_type'];
            $rlt2['Flight Type'] = $rlt['flight_type'];
            $rlt2['Seat Type'] = $rlt['seat_type'];
            $rlt2['From City'] = $rlt['from_city'];
            $rlt2['To City'] = $rlt['to_city'];
            $rlt2['Preferred Flight'] = $rlt['preferred_flight'];
            $rlt2['Departure Date'] = $rlt['departure_date'];
            $rlt2['Departure Time'] = "NA";
            $rlt2['Arrival Date'] = "NA";
            $rlt2['Arrival Time'] = "NA";

            if ($rlt['is_invoice'] == '1') {
                $rlt2['Departure Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
                $rlt2['Departure Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

                $no_of_stops = $rlt['no_of_stops'];
                $flights = array();
                $sql2 = mysqli_query($this->db, "SELECT * from flight_booking_flights where booking_id = '$booking_id'");
                while ($flt = mysqli_fetch_array($sql2)) {
                    array_push($flights, $flt);
                }

                $arrival_time = $flights[$no_of_stops]['arrival_datetime'];

                $rlt2['Arrival Date'] = explode(' ', $arrival_time)[0];
                $rlt2['Arrival Time'] = explode(' ', $arrival_time)[1];
            }

            $rlt2['Booking Status'] = $rlt['booking_status'];

            $rlt2['SPOC Cancel Date'] = "";
            $rlt2['SPOC Cancel Time'] = "";

            if ($rlt['spoc_cancel_date']) {
                $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
            }

            $booking_id = $rlt['id'];
            $passenger_names = '';
            $sql3 = mysqli_query($this->db, "SELECT p.people_name, p.people_cid from people_flight_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                $passenger_names .= $rlt3['people_name'] . "(" . $rlt3['people_cid'] . "), ";
            }

            $passenger_names = rtrim($passenger_names, ", ");
            $rlt2['Passengers'] = $passenger_names;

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
            $rlt2['Flight Name'] = $rlt['flight_name'];
            $rlt2['Flight Number'] = $rlt['flight_number'];
            $rlt2['PNR Number'] = $rlt['pnr_number'];
            $rlt2['SPOC Comment'] = $rlt['spoc_comment'];

            $rlt2['Boarding Date'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[0];
            $rlt2['Boarding Time'] = explode(' ', $rlt['departure_datetime_taxivaxi'])[1];

            $rlt2['Ticket Price'] = $rlt['total'];
            $rlt2['Meal Charges'] = $rlt['meal_price'];
            $rlt2['Cancellation Charge'] = "NA";
            $rlt2['Tax On Cancellation'] = "NA";
            if ($rlt['is_invoice_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
                $rlt2['Tax On Cancellation'] = $rlt['tax'];
            }
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Service Tax (@18%)'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Sub Total'] = $rlt['sub_total'];

            if ($rlt['is_auto_cleared_by_spoc'] == '1') {
                $rlt2['Is Auto Approved'] = 'Yes';
            } else {
                $rlt2['Is Auto Approved'] = 'No';
            }

            $rlt2['Bill ID'] = $rlt['bill_reference_no'];

            array_push($result, $rlt2);
        }

        try {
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

    private function getFlightInvoicesSumAmountByType()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {
            $type = 0;
        }

        $query = "select SUM(total_ex_tax_fees) as 'inv_airline_charge',SUM(tax_and_fees) as 'inv_tax_fees',"
                . "SUM(gst_k3) as 'inv_gst_k3',SUM(paid_by_taxivaxi) as 'inv_paid_by_taxivaxi',"
                . "SUM(total) as 'inv_total',SUM(sub_total) as 'inv_total_sub', "
                . "SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' "
                . "from flight_invoice `i` where i.status ='$type'";
        
        if($type == '100')
            $query = "select SUM(total_ex_tax_fees) as 'inv_airline_charge',SUM(tax_and_fees) as 'inv_tax_fees',"
                . "SUM(gst_k3) as 'inv_gst_k3',SUM(paid_by_taxivaxi) as 'inv_paid_by_taxivaxi',"
                . "SUM(total) as 'inv_total',SUM(sub_total) as 'inv_total_sub', "
                . "SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' "
                . "from flight_invoice `i` where i.status IN (1,2,3,6,7)";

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

    private function getDistinctFlightCity()
    {
        $user_id = $this->_request['user_id'];

        try {
            $sql = mysqli_query($this->db, "SELECT DISTINCT from_city,to_city from flight_bookings
											WHERE user_id = '$user_id'");

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result2 = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt['from_city']);
                    array_push($result2, $rlt['to_city']);
                }
                $result = array('access_token' => $token_id, 'from_city' => $result, 'to_city' => $result2);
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

    private function addFlightBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $status_booking_id = $this->_request['status_booking_id'];
        $booking_status = $this->_request['booking_status'];

        mysqli_query($this->db, "INSERT INTO flight_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");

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

    private function addFlightBookingAssignTo()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $booking_status = $this->_request['booking_status'];
        $agent_id = $this->_request['agent_id'];

        mysqli_query($this->db, "INSERT INTO flight_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by_agent_id,assigned_to_agent_id,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");

        $booking_status_id = mysqli_insert_id($this->db);

        if ($agent_id) {
            mysqli_query($this->db, "UPDATE flight_bookings set assigned_by_agent_id = '$admin_id', assigned_to_agent_id = '$agent_id'where id = '$booking_id'");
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

    private function getFlightBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {
            $type = 0;
        }

        $query = "select tbts.*,ta.username from flight_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";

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

    private function getFlightBookingTrackingStatusByID()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $booking_id = $this->_request['booking_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type)) {
            $type = 0;
        }

        $query = "select tbts.*,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from flight_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id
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

    private function splitEmployeeFlightBooking()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $no_of_employee = $this->_request['no_of_employee'];
        $employee_booking_ids = $this->_request['employee_booking_ids'];
        $emp_ids = implode(',', $employee_booking_ids);

        $no_of_seat = $no_of_employee - (sizeof($employee_booking_ids));

        $no_of_seats_new = (sizeof($employee_booking_ids));

        try {

            //Generate Invoice
            //mysqli_query($this->db, "INSERT INTO flight_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('Assign and Invoice Created','$booking_id','$admin_id',NOW())");

            $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no,b.no_of_seats, b.reason_of_booking from flight_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $corporate_code = $rlt['corporate_code'];
            $reference_no = $rlt['reference_no'];
            $old_no_of_seats = $rlt['no_of_seats'];
            $current_reason_booking = $rlt['reason_of_booking'];

            $no_of_seat = $no_of_employee - (sizeof($employee_booking_ids));
            $no_of_seats_new = (sizeof($employee_booking_ids));
            $reason_booking = "Splitted Booking of $reference_no";

            $sql = mysqli_query($this->db, "select * from flight_charges_paid_by_taxivaxi where booking_id='$booking_id'");

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $date_change_charges = $rlt['date_change_charges'];
                $seat_charges = $rlt['seat_charges'];
                $meal_charges = $rlt['meal_charges'];
                $extra_baggage_charges = $rlt['extra_baggage_charges'];
                $fast_forward_charges = $rlt['fast_forward_charges'];
                $vip_service_charges = $rlt['vip_service_charges'];
            }
            $seats = $old_no_of_seats - $no_of_seats_new;

            $new_date_change_charge = ($date_change_charges / $old_no_of_seats) * $no_of_seats_new;
            $new_seat_charges = ($seat_charges / $old_no_of_seats) * $no_of_seats_new;
            $new_meal_charges = ($meal_charges / $old_no_of_seats) * $no_of_seats_new;
            $new_extra_baggage_charges = ($extra_baggage_charges / $old_no_of_seats) * $no_of_seats_new;
            $new_fast_forward_charges = ($fast_forward_charges / $old_no_of_seats) * $no_of_seats_new;
            $new_vip_service_charges = ($vip_service_charges / $old_no_of_seats) * $no_of_seats_new;

            $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id, user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, no_of_seats,
				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city, taxivaxi_user_id, billing_entity, booking_email,
                                tr_no, zone_name, trip_type, portal_used,vendor_bill_no,status_auth_taxivaxi,taxivaxi_accept_time,taxivaxi_reject_time,taxivaxi_assign_time,departure_datetime_taxivaxi,return_datetime_taxivaxi,
                                departure_point_taxivaxi,return_point_taxivaxi,seller_ref_number,flight_name,flight_number,ticket_number,pnr_number,is_assign)
				SELECT admin_id, group_id, subgroup_id,approver_id, user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, '$no_of_seats_new',
				assessment_code, '$reason_booking', spoc_comment, status_approver, now(), status, now(), usage_type,assessment_city, '$admin_id', billing_entity, booking_email, tr_no, zone_name, trip_type,portal_used,vendor_bill_no,status_auth_taxivaxi,now(),taxivaxi_reject_time,now(),departure_datetime_taxivaxi,return_datetime_taxivaxi,
                                departure_point_taxivaxi,return_point_taxivaxi,seller_ref_number,flight_name,flight_number,ticket_number,pnr_number,is_assign FROM flight_bookings WHERE id = '$booking_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {

                $new_booking_id = mysqli_insert_id($this->db);
                $reference_no = "TVFLY" . $new_booking_id;
                
                $updated_reason_booking = $current_reason_booking ." Splitted to ".$reference_no.".";

                mysqli_query($this->db, "INSERT INTO flight_charges_paid_by_taxivaxi (booking_id, date_change_charges, meal_charges, seat_charges, extra_baggage_charges, fast_forward_charges, vip_service_charges)
                                    VALUES ('$new_booking_id','$new_date_change_charge', '$new_meal_charges', '$new_seat_charges','$new_extra_baggage_charges', '$new_fast_forward_charges', '$new_vip_service_charges')");

                if (mysqli_error($this->db)) {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }

                $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";
                mysqli_query($this->db, $query);

                $query1 = "SELECT people_id from people_flight_bookings WHERE id IN($emp_ids)";
                $sql_1 = mysqli_query($this->db, $query1);

                

                while ($rlt_p1 = mysqli_fetch_array($sql_1, MYSQLI_ASSOC)) {
                    $people_id = $rlt_p1['people_id'];
                    mysqli_query($this->db, "INSERT INTO people_flight_bookings(booking_id, people_id) VALUES ('$new_booking_id', '$people_id')");
                }

                $passenger_name_contact_no_new = '';
                $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_flight_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$new_booking_id'");
                
                if(mysqli_num_rows($sql) > 0)
                {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                    {
                        $passenger_name_contact_no_new .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                    }
                    $passenger_name_contact_no_new = rtrim($passenger_name_contact_no_new,"<br>");

                    mysqli_query($this->db, "UPDATE flight_bookings set passenger_details = '$passenger_name_contact_no_new' where id = '$new_booking_id'");

                }
               

                $query = "SELECT * from flight_booking_flights WHERE booking_id = '$booking_id'";
                $sql_p = mysqli_query($this->db, $query);

                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $flight_name = $rlt_p['flight_name'];
                    $flight_no = $rlt_p['flight_no'];
                    $pnr_no = $rlt_p['pnr_no'];
                    $from_city = $rlt_p['from_city'];
                    $to_city = $rlt_p['to_city'];
                    $departure_datetime = $rlt_p['departure_datetime'];
                    $arrival_datetime = $rlt_p['arrival_datetime'];
                    $is_return = $rlt_p['is_return'];
                    mysqli_query($this->db, "INSERT INTO flight_booking_flights(booking_id, flight_name,flight_no,pnr_no,from_city,to_city,departure_datetime,arrival_datetime,is_return) VALUES ('$new_booking_id', '$flight_name','$flight_no','$pnr_no','$from_city','$to_city','$departure_datetime','$arrival_datetime','$is_return')");
                }

                $query1 = "DELETE from people_flight_bookings WHERE id IN($emp_ids)";
                $sql_1 = mysqli_query($this->db, $query1);

                $passenger_name_contact_no = '';
                $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_flight_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                
                if(mysqli_num_rows($sql) > 0)
                {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                    {
                        $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                    }
                    $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
                }

                $query = "UPDATE flight_bookings set no_of_seats = '$no_of_seat', reason_of_booking = '$updated_reason_booking', passenger_details = '$passenger_name_contact_no'  where id = '$booking_id'";
                mysqli_query($this->db, $query);

                $query2 = "SELECT * from flight_invoice WHERE booking_id IN($booking_id)";
                $sql_2 = mysqli_query($this->db, $query2);
                while ($rlt_p2 = mysqli_fetch_array($sql_2, MYSQLI_ASSOC)) {
                    $total_ex_tax_fees = $rlt_p2['total_ex_tax_fees'];
                    $tax_and_fees = $rlt_p2['tax_and_fees'];
                    $gst_k3 = $rlt_p2['gst_k3'];
                    $meal_price = $rlt_p2['meal_price'];
                    $total = $rlt_p2['total'];
                    $paid_by_taxivaxi = $rlt_p2['paid_by_taxivaxi'];
                    $taxivaxi_charge = $rlt_p2['taxivaxi_charge'];
                    $taxivaxi_tax_charge = $rlt_p2['taxivaxi_tax_charge'];
                    $sub_total = $rlt_p2['sub_total'];
                    $vendor_ticket = $rlt_p2['vendor_ticket'];
                    $out1 = $this->updateInvoiceFromBookingID($booking_id, $no_of_seat, $no_of_employee, $total_ex_tax_fees, $tax_and_fees, $gst_k3, $meal_price, $total, $paid_by_taxivaxi, $taxivaxi_charge, $taxivaxi_tax_charge, $sub_total, $admin_id,$vendor_ticket);
                    $out2 = $this->updateInvoiceFromBookingID($new_booking_id, $no_of_seats_new, $no_of_employee, $total_ex_tax_fees, $tax_and_fees, $gst_k3, $meal_price, $total, $paid_by_taxivaxi, $taxivaxi_charge, $taxivaxi_tax_charge, $sub_total, $admin_id,$vendor_ticket);
                }

                $query = mysqli_query($this->db, "select * from flight_charges_paid_by_taxivaxi where booking_id='$booking_id'");
            
          
                while ($rlt = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
                    $date_change_charges1 = $rlt['date_change_charges'];
                    $seat_charges1 = $rlt['seat_charges'];
                    $meal_charges1 = $rlt['meal_charges'];
                    $extra_baggage_charges1 = $rlt['extra_baggage_charges'];
                    $fast_forward_charges1 = $rlt['fast_forward_charges'];
                    $vip_service_charges1 = $rlt['vip_service_charges'];
                }
    
                $updated_date_change_charge = ($date_change_charges1 / $old_no_of_seats) * $no_of_seat;
                $updated_seat_charges = ($seat_charges1 / $old_no_of_seats) * $no_of_seat;
                $updated_meal_charges = ($meal_charges1 / $old_no_of_seats) * $no_of_seat;
                $updated_extra_baggage_charges = ($extra_baggage_charges1 / $old_no_of_seats) * $no_of_seat;
                $updated_fast_forward_charges = ($fast_forward_charges1 / $old_no_of_seats) * $no_of_seat;
                $updated_vip_service_charges = ($vip_service_charges1 / $old_no_of_seats) * $no_of_seat;
    
                mysqli_query($this->db, "UPDATE flight_charges_paid_by_taxivaxi set date_change_charges='$updated_date_change_charge', meal_charges='$updated_meal_charges', seat_charges='$updated_seat_charges', extra_baggage_charges='$updated_extra_baggage_charges', fast_forward_charges='$updated_fast_forward_charges', vip_service_charges='$updated_vip_service_charges' where booking_id='$booking_id'");
            
                    if (mysqli_error($this->db)) {
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                    }


                $message = "Booking Splited Successfully. Your New Booking ID - $reference_no";

                $result = array('access_token' => $token_id, 'message' => $message);
                $success = array('success' => "1", "error" => "", "response" => $result, 'message' => $message);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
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

    public function updateInvoiceFromBookingID($booking_id, $new_no_of_seats, $old_no_of_seats, $total_ex_tax_fees, $tax_and_fees, $gst_k3, $meal_price, $total, $paid_by_taxivaxi, $taxivaxi_charge, $taxivaxi_tax_charge, $sub_total, $auth_id,$vendor_ticket)
    {

        try {
            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.flight_mgmt_fee,a.flight_mgmt_fee_international,
			a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id,
			u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
			p.people_name,p.people_contact,p.people_email,p.has_dummy_email,ssi.sender_id `sms_sender_id`
			from flight_bookings `b`
			left join users `u` on b.user_id = u.id
			left join people_flight_bookings `pb` on pb.booking_id = b.id
			left join people `p` on pb.people_id = p.id
			left join admins `a` on b.admin_id = a.id
			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
			where  b.id = '$booking_id' LIMIT 1");

            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            $depart_date = date('d M Y H:i', strtotime($resultb['departure_datetime_taxivaxi']));
            $invoice_id = $resultb['invoice_id'];
            $reference_no = $resultb['reference_no'];
            $sms_sender_id = $resultb['sms_sender_id'];
            $admin_id = $resultb['admin_id'];

            $is_archived_booking = 0;
            $total_ex_tax_fees = ($total_ex_tax_fees / $old_no_of_seats) * $new_no_of_seats;
            $tax_and_fees = ($tax_and_fees / $old_no_of_seats) * $new_no_of_seats;
            $gst_k3 = ($gst_k3 / $old_no_of_seats) * $new_no_of_seats;
            $meal_price = ($meal_price / $old_no_of_seats) * $new_no_of_seats;
            $total = ($total / $old_no_of_seats) * $new_no_of_seats;
            $paid_by_taxivaxi = ($paid_by_taxivaxi / $old_no_of_seats) * $new_no_of_seats;
            $taxivaxi_charge = ($taxivaxi_charge / $old_no_of_seats) * $new_no_of_seats;

            if (strtotime() < time()) {
                $is_archived_booking = 1;
            }

            //Shall be replaced with proper Sender Name from the Database Later
            if ($sms_sender_id == 'TLPARO') {
                $sms_sender_name = 'TravelParo';
                $send_email = 0;
                $is_archived_booking = 1;
            } else {
                $sms_sender_name = 'TaxiVaxi';
            }
            
            /*if($admin_id == '93')
                $is_archived_booking = 1;*/

            $booking_details = $resultb;

            $flight_type = $booking_details['flight_type'];
            $trip_type = $booking_details['trip_type'];
            $no_of_seats = $booking_details['no_of_seats'];

            $people = array();

            $sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                $people[] = $rltp;
            }
            $booking_details['People'] = $people;

            $booking_details['total_ex_tax_fees'] = $total_ex_tax_fees;
            $booking_details['tax_and_fees'] = $tax_and_fees;
            $booking_details['gst_k3'] = $gst_k3;

            /* $response = array('success' => "0", 'error' => $booking_details);
            $this->response($this->json($response),200); */
            //$this->sendErrorResponse($trip_type." - ".$flight_type);

            $flight_mgmt_fee = $resultb['flight_mgmt_fee'];

            if ($flight_type == 'Domestic') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
            } else {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_international']; //Percentage
                if ($admin_id == 1) {
                    $flight_mgmt_fee = (($total / $no_of_seats) * $flight_mgmt_fee) / 100;
                }

            }

            if ($flight_mgmt_fee < $resultb['flight_mgmt_fee']) {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee'];
            }

            if ($seat_type == 'Business') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_business'];
            }

            if ($resultb['usage_type'] == 'Web Checkin') {
                $flight_mgmt_fee = $resultb['flight_mgmt_fee_web_checkin'];
            }

            if ($trip_type == 'Round Trip')
            //If Round Trip
            {
                $flight_mgmt_fee = $flight_mgmt_fee * 2;
            }

            $flight_mgmt_fee = round($flight_mgmt_fee * $no_of_seats, 2);

            //Create Invoice
            $taxivaxi_tax_rate = 18;

            $mgmt_fee_igst_rate = 18; //floatval($this->_request['mgmt_fee_igst_rate']);
            $mgmt_fee_cgst_rate = 9; //floatval($this->_request['mgmt_fee_cgst_rate']);
            $mgmt_fee_sgst_rate = 9; //floatval($this->_request['mgmt_fee_sgst_rate']);
            $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100; //floatval($this->_request['mgmt_fee_igst']);
            $mgmt_fee_cgst = ($taxivaxi_charge * $mgmt_fee_cgst_rate) / 100; //floatval($this->_request['mgmt_fee_cgst']);
            $mgmt_fee_sgst = ($taxivaxi_charge * $mgmt_fee_sgst_rate) / 100; //floatval($this->_request['mgmt_fee_sgst']);

            $billing_state_id = $booking_details['billing_state_id'];
            if ($billing_state_id != 35) {
                // If not Delhi
                $mgmt_fee_cgst_rate = 0;
                $mgmt_fee_sgst_rate = 0;
                $mgmt_fee_igst = ($flight_mgmt_fee * $mgmt_fee_igst_rate) / 100;
                $taxivaxi_tax_charge = $mgmt_fee_igst;
            } else {
                $mgmt_fee_igst_rate = 0;
                $mgmt_fee_cgst = ($flight_mgmt_fee * $mgmt_fee_cgst_rate) / 100;
                $mgmt_fee_sgst = ($flight_mgmt_fee * $mgmt_fee_sgst_rate) / 100;
                $taxivaxi_tax_charge = $mgmt_fee_cgst + $mgmt_fee_sgst;
            }

            $sub_total = $total + $flight_mgmt_fee + $taxivaxi_tax_charge;

            $booking_details['total'] = $total;
            $booking_details['mgmt_fee_cgst_rate'] = $mgmt_fee_cgst_rate;
            $booking_details['mgmt_fee_sgst_rate'] = $mgmt_fee_sgst_rate;
            $booking_details['mgmt_fee_igst_rate'] = $mgmt_fee_igst_rate;
            $booking_details['mgmt_fee_cgst'] = $mgmt_fee_cgst;
            $booking_details['mgmt_fee_sgst'] = $mgmt_fee_sgst;
            $booking_details['mgmt_fee_igst'] = $mgmt_fee_igst;
            $booking_details['taxivaxi_charge'] = $flight_mgmt_fee;
            $booking_details['sub_total'] = $sub_total;
            $booking_details['baggage_policy'] = '';

            $ticket_html = '';
            $voucher_html = '';

            $sqlf = mysqli_query($this->db, "SELECT * FROM flight_booking_flights  WHERE booking_id = '$booking_id' AND is_return=0");
            $flights = array();
            while ($rltp = mysqli_fetch_array($sqlf, MYSQLI_ASSOC)) {
                $flights[] = $rltp;
            }

            $sqlfr = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return=1");
            $return_flights = array();
            while ($rltpr = mysqli_fetch_array($sqlfr, MYSQLI_ASSOC)) {
                $return_flights[] = $rltpr;
            };

            $flight_name = $return_flights['flight_name'];
            $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_name = '$flight_name' and flightType='$flight_type'  LIMIT 1");
            while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                $airlineDetails[] = $rlta;
            }

            if ($sms_sender_id == 'TLPARO') {
                $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI') {
                $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights);
            } else if ($sms_sender_id == 'COTRAV') {
                $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights);
            }
            
            
            if ($sms_sender_id == 'TLPARO') {
                $voucher_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI') {
                $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            } else if ($sms_sender_id == 'COTRAV') {
                $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            }

            $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);
            $file_name = basename($file_path);
            $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;

            $voucher_file_path = $this->createPDF($booking_details, $voucher_html, 0, 1);
            $voucher_file_name = basename($voucher_file_path);
            $voucher = $this->get_image_url() . "flight_tickets/" . $voucher_file_name;

            if (!$invoice_id) {
                mysqli_query($this->db, "INSERT INTO flight_invoice (booking_id,ticket,voucher,old_vendor_ticket,total,taxivaxi_charge,taxivaxi_tax_rate,mgmt_fee_igst_rate,mgmt_fee_cgst_rate,mgmt_fee_sgst_rate,mgmt_fee_igst,mgmt_fee_cgst,mgmt_fee_sgst,taxivaxi_tax_charge,sub_total,created_by,paid_by_taxivaxi, tax_and_fees, total_ex_tax_fees, gst_k3) VALUES ('$booking_id','$ticket', '$voucher', '$vendor_ticket','$total','$flight_mgmt_fee','$taxivaxi_tax_rate','$mgmt_fee_igst_rate','$mgmt_fee_cgst_rate','$mgmt_fee_sgst_rate','$mgmt_fee_igst','$mgmt_fee_cgst','$mgmt_fee_sgst','$taxivaxi_tax_charge','$sub_total','$auth_id','$paid_by_taxivaxi','$tax_and_fees','$total_ex_tax_fees','$gst_k3')");
                $invoice_id = mysqli_insert_id($this->db);
            } else {
                mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket', voucher = '$voucher', vendor_ticket='$vendor_ticket', total = '$total',taxivaxi_charge = '$flight_mgmt_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate',mgmt_fee_igst_rate ='$mgmt_fee_igst_rate' ,mgmt_fee_cgst_rate = '$mgmt_fee_igst_rate',mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate',mgmt_fee_igst = '$mgmt_fee_igst',mgmt_fee_cgst = '$mgmt_fee_cgst',mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi', tax_and_fees = '$tax_and_fees', total_ex_tax_fees = '$total_ex_tax_fees', gst_k3 = '$gst_k3' WHERE  id = '$invoice_id'");
            }

            mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$booking_id'");

            mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$booking_id','$total','$paid_by_taxivaxi','$auth_id')");

            $oes = array();
            $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }

    private function taxivaxiCancelFlightBooking()
    {

        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $invoice_id = $this->_request['invoice_id'];
        $cancel_reason = $this->_request['cancel_reason'];
        $cancellation_charges = $this->_request['cancellation_charges'];

        $document = $this->_request['document'];
        $cancelled_vendor_ticket = $this->_request['cancelled_vendor_ticket'];
        $date_change_charges = $this->_request['date_change_charges'];
        $seat_charges = $this->_request['seat_charges'];
        $meal_charges = $this->_request['meal_charges'];
        $extra_baggage_charges = $this->_request['extra_baggage_charges'];
        $fast_forward_charges = $this->_request['fast_forward_charges'];
        $vip_service_charges = $this->_request['vip_service_charges'];
        $refund_amount = $this->_request['refund_amount'];
        $other_charges = $this->_request['other_charges'];

        $refund_status = $this->_request['refund_status'];

        $cancellation_paid_by_taxivaxi = $date_change_charges + $seat_charges + $meal_charges + $extra_baggage_charges + $fast_forward_charges + $vip_service_charges + $other_charges;



        //$management_fee = $this->_request['management_fee'];
        //$sub_total = $this->_request['sub_total'];

        try {
            //mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = '2', taxivaxi_reject_time=NOW(), is_cancelled=1, cancelled_by='TaxiVaxi', cancellation_charge='".$cancellation_charges."' WHERE id = '$booking_id'");
            //mysqli_query($this->db, "UPDATE flight_invoice set is_cancelled = 1, cancelled_by = 'TaxiVaxi', cancellation_charge='".$cancellation_charges."',cancellation_paid_by_taxivaxi='".$cancellation_paid_by_taxivaxi."',comment_taxivaxi='".$cancel_reason."',sub_total='".$sub_total."',cancel_request_proof='".$document."',taxivaxi_charge='".$management_fee."' where booking_id = '$booking_id'");

            if ($invoice_id) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.flight_mgmt_fee,a.flight_mgmt_fee_international,
                a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id,
                u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
                p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`
                from flight_bookings `b`
                left join flight_invoice `i` ON b.invoice_id = i.id
                left join users `u` on b.user_id = u.id
                left join people_flight_bookings `pb` on pb.booking_id = b.id
                left join people `p` on pb.people_id = p.id
                left join admins `a` on b.admin_id = a.id
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details = $resultb;

                $taxivaxi_charge = $booking_details['taxivaxi_charge'];
                $flight_type = $booking_details['flight_type'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $taxivaxi_tax_charge = $booking_details['taxivaxi_tax_charge'];

                $sub_total = $cancellation_charges + $taxivaxi_charge + $taxivaxi_tax_charge;

                $sqlf = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return=0");
                $flights = array();
                while ($rltp = mysqli_fetch_array($sqlf, MYSQLI_ASSOC)) {
                    $rltp['pnr_no'] = $rltp['pnr_no'] . " <span style=\"color: red;\">Cancelled </span>";
                    $flights[] = $rltp;
                }

                $sqlfr = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return=1");
                $return_flights = array();
                while ($rltpr = mysqli_fetch_array($sqlfr, MYSQLI_ASSOC)) {
                    $return_flights[] = $rltpr;
                }

                $people = array();
                $sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                    $people[] = $rltp;
                }

                $booking_details['People'] = $people;
                $booking_details['total'] = $cancellation_charges;
                $booking_details['taxivaxi_charge'] = $taxivaxi_charge;
                $booking_details['sub_total'] = $sub_total;

                mysqli_query($this->db, "UPDATE flight_invoice set is_cancelled = 1, cancelled_by = 'TaxiVaxi', cancellation_charge='" . $cancellation_charges . "',cancellation_paid_by_taxivaxi='" . $cancellation_paid_by_taxivaxi . "',comment_taxivaxi='" . $cancel_reason . "',sub_total='" . $sub_total . "',cancel_request_proof='" . $document . "',taxivaxi_charge='" . $taxivaxi_charge . "',cancelled_vendor_ticket='" . $cancelled_vendor_ticket . "',refund_status='" . $refund_status . "' where booking_id = '$booking_id'");

                mysqli_query($this->db, "UPDATE flight_bookings set taxivaxi_reject_time=NOW(), is_cancelled=1, cancelled_by='TaxiVaxi', cancellation_charge='" . $cancellation_charges . "' WHERE id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO flight_cancellation_paid_by_taxivaxi(invoice_id,date_change_charges,meal_charges,seat_charges,extra_baggage_charges,fast_forward_charges,vip_service_charges,refund_amount,total_paid_by_taxivaxi) VALUE ($invoice_id,'$date_change_charges','$meal_charges','$seat_charges','$extra_baggage_charges','$fast_forward_charges','$vip_service_charges','$other_charges','$refund_amount','$cancellation_paid_by_taxivaxi')");

                // Check if the invoice ID exists
                $result = mysqli_query($this->db, "SELECT * FROM flight_cancellation_paid_by_taxivaxi WHERE booking_id  = $booking_id");

                if (mysqli_num_rows($result) > 0) {
                    // Update the existing row
                    mysqli_query($this->db, "UPDATE flight_cancellation_paid_by_taxivaxi SET
                    date_change_charges = '$date_change_charges',
                    meal_charges = '$meal_charges',
                    seat_charges = '$seat_charges',
                    extra_baggage_charges = '$extra_baggage_charges',
                    fast_forward_charges = '$fast_forward_charges',
                    vip_service_charges = '$vip_service_charges',
                    refund_amount = '$refund_amount',
                    total_paid_by_taxivaxi = '$cancellation_paid_by_taxivaxi',
                    others='$other_charges',
                    modified=now()
                    WHERE booking_id  = $booking_id ");
                    if (mysqli_error($this->db)) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db),
                        );
                        $this->response($this->json($response), 200);
                    }
                } else {
                    // Insert a new row
                    mysqli_query($this->db, "INSERT INTO flight_cancellation_paid_by_taxivaxi(booking_id , date_change_charges, meal_charges, seat_charges, extra_baggage_charges, fast_forward_charges, vip_service_charges,others, refund_amount, total_paid_by_taxivaxi)
                    VALUES ($booking_id , '$date_change_charges', '$meal_charges', '$seat_charges', '$extra_baggage_charges', '$fast_forward_charges', '$vip_service_charges', '$other_charges','$refund_amount', '$total_cancellation_paid_by_taxivaxi')");
                    if (mysqli_error($this->db)) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db),
                        );
                        $this->response($this->json($response), 200);
                    }
                }

                $flight_name = $return_flights['flight_name'];
                $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_name = '$flight_name' and flightType='$flight_type' LIMIT 1");
                while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                    $airlineDetails[] = $rlta;
                }

                $booking_details['total_cancellation_paid_by_taxivaxi'] = $cancellation_paid_by_taxivaxi;


                if($sms_sender_id == 'TXIVXI'){
                    $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                }else if($sms_sender_id == 'COTRAV'){
                    $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                }
                //$voucher_file_path = $this->createPDF($booking_details,$voucher_html,0,1);
                $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);
             
                $file_name = basename($file_path);
                $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;

                mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket' WHERE  id = '$invoice_id'");

                mysqli_query($this->db, "UPDATE flight_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Invoice Created' where id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$booking_id',$cancellation_charges,'$cancellation_paid_by_taxivaxi','$admin_id')");

                mysqli_query($this->db, "INSERT INTO flight_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason,date_change_charges,seat_charges,meal_charges,extra_baggage_charges,fast_forward_charges,vip_service_charges,other_charges) VALUES ('$booking_id', '$admin_id', '$cancel_reason','$date_change_charges','$seat_charges','$meal_charges','$extra_baggage_charges','$fast_forward_charges','$vip_service_charges','$other_charges')");

            } else {
                mysqli_query($this->db, "UPDATE flight_bookings set status_auth_taxivaxi = '2', taxivaxi_reject_time=NOW(), is_cancelled=1, cancelled_by='TaxiVaxi', cancellation_charge='" . $cancellation_charges . "' WHERE id = '$booking_id'");
            }

            if (mysqli_error($this->db)) {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            } else {
                $response = array(
                    'success' => "1",
                    'message' => 'Flight Booking Cancelled Successfully',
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

    private function updateFlightBookingVendorTicket()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $document = $this->_request['document'];

        try {
            $query = "UPDATE flight_invoice SET vendor_ticket='$document' WHERE booking_id='$booking_id'";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);

                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Vendor Ticket Updated Successfully!',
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

    private function upload_flight_ticket_file_on_s3_server($output_path, $reference_no)
    {
        $s3Client = new S3Client([
            'region' => AMAZON_REGION,
            'version' => AMAZON_VERSION,
            'credentials' => [
                'key' => AMAZON_KEY,
                'secret' => AMAZON_SECRET,
            ],
        ]);

        $directory_name = 'FlightTickets/' . date('Y') . '/' . date('m') . '/' . date('d');
        $bucket = 'aws-taxivaxi-bucket';

        $key = $directory_name . '/' . $reference_no . '.pdf';
        $source = fopen($output_path, 'rb');

        $uploader = new ObjectUploader(
            $s3Client,
            $bucket,
            $key,
            $source
        );

        try {
            $result = $uploader->upload();
            if ($result["@metadata"]["statusCode"] == '200') {
                //print('<p>File successfully uploaded to ' . $result["ObjectURL"] . '.</p>');
                return $result["ObjectURL"];
            } else {
                return $output_path;
            }
            //print($result);
        } catch (MultipartUploadException $e) {
            rewind($source);
            $uploader = new MultipartUploader($s3Client, $source, [
                'state' => $e->getState(),
            ]);
            return $uploader;
        }

        return $output_path;
    }

    private function getAirlineDetails()
    {
        $token_id = $this->_request['access_token'];
        $this->checkTaxivaxiAdmin($token_id);

        $airline_id = $this->_request['airline_id'];

        $rlt = mysqli_query($this->db, "select * from airlines where id= $airline_id");

        if (mysqli_num_rows($rlt) > 0) {
            $rlt1 = mysqli_fetch_array($rlt, MYSQLI_ASSOC);
            $result = $rlt1;
        }

        if (!mysqli_error($this->db)) {
            $this->response($this->json(array('success' => '1', 'error' => '', 'data' => $result)), 200);
        } else {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

    }

    private function editAirline()
    {

        $token_id = $this->_request['access_token'];
        $this->checkTaxivaxiAdmin($token_id);

        $airline_id = $this->_request['airline_id'];
        $airline_code = $this->_request['airline_code'];
        $ICAO_code = $this->_request['ICAO_code'];
        $IATA_designator = $this->_request['IATA_designator'];
        $call_sign = $this->_request['call_sign'];
        $airline_short_name = $this->_request['airline_short_name'];
        $airline_full_name = $this->_request['airline_full_name'];
        $flight_status_link = $this->_request['flight_status_link'];
        $cabin_luggage = $this->_request['cabin_luggage'];
        $checkin_luggage = $this->_request['checkin_luggage'];
        $cabin_baggage_policy = $this->_request['cabin_baggage_policy'];
        $checkin_baggage_policy = $this->_request['checkin_baggage_policy'];
        $excess_baggage_policy = $this->_request['excess_baggage_policy'];
        $pet_carriage_policy = $this->_request['pet_carriage_policy'];
        $state_regulation_policy = $this->_request['state_regulation_policy'];
        $faqs_link = $this->_request['faqs_link'];
        $itinerary_information = $this->_request['itinerary_information'];
        $carriage_conditions = $this->_request['carriage_conditions'];
        $customer_support_no = $this->_request['customer_support_no'];

        mysqli_query($this->db, "update airlines set airline_code='$airline_code',ICAO_code= '$ICAO_code',IATA_designator='$IATA_designator',call_sign= '$call_sign',airline_short_name='$airline_short_name',airline_full_name='$airline_full_name',flight_status_link='$flight_status_link',cabin_baggage_policy='$cabin_baggage_policy',checkin_baggage_policy='$checkin_baggage_policy',excess_baggage_policy='$excess_baggage_policy',pet_carriage_policy='$pet_carriage_policy',	state_regulation_policy='$state_regulation_policy',faqs_link='$faqs_link',itinerary_information='$itinerary_information',carriage_conditions='$carriage_conditions',cabin_luggage='$cabin_luggage',checkin_luggage='$checkin_luggage',customer_support_no='$customer_support_no' where id= $airline_id ");

        if (!mysqli_error($this->db)) {
            $this->response($this->json(array('success' => '1', 'error' => '', 'message' => 'Airline Details Updated Successfully.')), 200);
        } else {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

    }

    private function deleteAirline()
    {

        $token_id = $this->_request['access_token'];
        $this->checkTaxivaxiAdmin($token_id);

        $airline_id = $this->_request['airline_id'];

        mysqli_query($this->db, "update airlines set is_deleted = 1 where id= $airline_id");

        if (!mysqli_error($this->db)) {
            $this->response($this->json(array('success' => '1', 'error' => '', 'message' => 'Airline Deleted Successfully.')), 200);
        } else {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

    }

    public function changeSpoc()
    {
        $token_id = $this->_request['access_token'];
        $this->checkTaxivaxiAdmin($token_id);

        $reference_no = $this->_request['reference_no'];
        $spoc_id = $this->_request['spoc_id'];
        // $this->response($this->json(array('success' => '1', 'error' => $this->_request)), 200);

        mysqli_query($this->db, "UPDATE flight_bookings SET user_id='$spoc_id' where reference_no='$reference_no'");
        if (mysqli_error($this->db)) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }
        mysqli_query($this->db, "INSERT INTO change_spoc_log(reference_no,spoc_id) VALUES ('$reference_no','$spoc_id')");
        if (mysqli_error($this->db)) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        } else {
            $this->response($this->json(array('success' => '1', 'error' => '', 'message' => 'Spoc Changed Successfully.')), 200);
        }

    }

    public function getCancelBookingDetails()
    {
        $token_id = $this->_request['access_token'];
        $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        // $this->response($this->json(array('success' => "0", 'data' => "SELECT fcp.*, i.cancellation_charge, i.refund_status, i.cancelled_vendor_ticket, i.comment_taxivaxi
        // FROM flight_cancellation_paid_by_taxivaxi  `fcp`
        // LEFT JOIN flight_invoice `i` ON fcp.booking_id = i.booking_id
        // WHERE fcp.booking_id = '$booking_id'")), 200);
        $result = mysqli_query($this->db, "SELECT fcp.*, i.cancellation_charge, i.refund_status, i.cancelled_vendor_ticket, i.comment_taxivaxi,i.cancellation_paid_by_taxivaxi,i.cancel_request_proof
        FROM flight_cancellation_paid_by_taxivaxi  `fcp`
        LEFT JOIN flight_invoice `i` ON fcp.booking_id = i.booking_id
        WHERE fcp.booking_id = '$booking_id'");
        if (mysqli_error($this->db)) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $response = mysqli_fetch_array($result, MYSQLI_ASSOC);
        $this->response($this->json(array('success' => "0", 'data' => $response)), 200);

    }

    public function addFlightServices()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];
        $date_change_charges = $this->_request['date_change_charges'];
        $seat_charges = $this->_request['seat_charges'];
        $meal_charges = $this->_request['meal_charges'];
        $extra_baggage_charges = $this->_request['extra_baggage_charges'];
        $fast_forward_charges = $this->_request['fast_forward_charges'];
        $vip_service_charges = $this->_request['vip_service_charges'];

        try {
            $query = mysqli_query($this->db, "UPDATE flight_charges_paid_by_taxivaxi SET date_change_charges=$date_change_charges,
        seat_charges=$seat_charges, meal_charges='$meal_charges',extra_baggage_charges='$extra_baggage_charges',fast_forward_charges='$fast_forward_charges',vip_service_charges='$vip_service_charges' WHERE booking_id = $booking_id");

            if (mysqli_error($this->db)) {
                $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
            }

            $flights = array();
            $return_flights = array();

            $sql = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return = '0'");
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $flight = array(
                    'flight_name' => $row['flight_name'],
                    'flight_no' => $row['flight_no'],
                    'pnr_no' => $row['pnr_no'],
                    'from_city' => $row['from_city'],
                    'to_city' => $row['to_city'],
                    'departure_datetime' => $row['departure_datetime'],
                    'arrival_datetime' => $row['arrival_datetime'],
                    'seat_type' => $row['seat_type'],
                    'people' => array(),
                );

                // Fetch people details for this flight
                $flight_booking_flight_id = $row['id'];
                $sql_people = mysqli_query($this->db, "SELECT * FROM flight_passenger_details WHERE flight_booking_flight_id = '$flight_booking_flight_id'");
                while ($row_people = mysqli_fetch_array($sql_people, MYSQLI_ASSOC)) {
                    $people = array(
                        'people_id' => $row_people['people_id'],
                        'ticket_no' => $row_people['ticket_no'],
                        'meal_include' => $row_people['meal_include'],
                    );
                    $flight['people'][] = $people;
                }

                $flights[] = $flight;
            }

            $sql_return = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return = '1'");
            while ($row_return = mysqli_fetch_array($sql_return, MYSQLI_ASSOC)) {
                $return_flight = array(
                    'flight_name' => $row_return['flight_name'],
                    'flight_no' => $row_return['flight_no'],
                    'pnr_no' => $row_return['pnr_no'],
                    'from_city' => $row_return['from_city'],
                    'to_city' => $row_return['to_city'],
                    'departure_datetime' => $row_return['departure_datetime'],
                    'arrival_datetime' => $row_return['arrival_datetime'],
                    'seat_type' => $row_return['seat_type'],
                    'people' => array(),
                );

                // Fetch people details for this return flight
                $flight_booking_flight_id = $row_return['id'];
                $sql_people_return = mysqli_query($this->db, "SELECT * FROM flight_passenger_details WHERE flight_booking_flight_id = '$flight_booking_flight_id'");
                while ($row_people_return = mysqli_fetch_array($sql_people_return, MYSQLI_ASSOC)) {
                    $people_return = array(
                        'people_id' => $row_people_return['people_id'],
                        'ticket_no' => $row_people_return['ticket_no'],
                        'meal_include' => $row_people_return['meal_include'],
                    );
                    $return_flight['people'][] = $people_return;
                }

                $return_flights[] = $return_flight;
            }

            $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
        p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`,i.total_ex_tax_fees,i.tax_and_fees,i.gst_k3,i.paid_by_taxivaxi
        from flight_bookings `b`
        left join users `u` on b.user_id = u.id
        left join people_flight_bookings `pb` on pb.booking_id = b.id
        left join people `p` on pb.people_id = p.id
        left join admins `a` on b.admin_id = a.id
        left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
        left join flight_invoice `i` on i.booking_id=b.id
        where  b.id = '$booking_id' LIMIT 1");

            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            $invoice_id = $resultb['invoice_id'];
            $sms_sender_id = $resultb['sms_sender_id'];
            $notification_to_passengers = $resultb['notification_to_passengers'];
            $paid_by_taxivaxi = resultb['paid_by_taxivaxi'];
            $flight_type = $resultb['flight_type'];

            if ($sms_sender_id == 'TLPARO') {
                $sms_sender_name = 'TravelParo';
                $send_email = 0;
                $is_archived_booking = 1;
            } else {
                $sms_sender_name = 'TaxiVaxi';
            }

            $booking_details = $resultb;

            $people = array();

            $sqlp = mysqli_query($this->db, "SELECT p.* FROM people p INNER JOIN people_flight_bookings pb ON p.id = pb.people_id WHERE pb.booking_id = '$booking_id'");
            while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                $people[] = $rltp;
            }

            $booking_details['People'] = $people;

            $ticket_html = '';
            $voucher_html = '';

            $sqlp = mysqli_query($this->db, "SELECT flight_name FROM flight_booking_flights WHERE booking_id = '$booking_id'");
            $flight_details = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            $flight_name = $flight_details['flight_name'];

            $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_short_name = '$flight_name' and flightType='$flight_type' LIMIT 1");
            while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                $airlineDetails[] = $rlta;
            }

            $sql = mysqli_query($this->db, "SELECT * from flight_charges_paid_by_taxivaxi where flight_charges_paid_by_taxivaxi.booking_id = '$booking_id' ORDER BY booking_id DESC LIMIT 1");
            while ($rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $paid_by_taxivaxi_charges[] = $rltt;
            }

            $total = $resultb['total_ex_tax_fees'] + $resultb['tax_and_fees'] + $resultb['gst_k3'] + $paid_by_taxivaxi_charges[0]['date_change_charges'] + $paid_by_taxivaxi_charges[0]['seat_charges'] + $paid_by_taxivaxi_charges[0]['meal_charges'] + $paid_by_taxivaxi_charges[0]['extra_baggage_charges'] + $paid_by_taxivaxi_charges[0]['fast_forward_charges'] + $paid_by_taxivaxi_charges[0]['vip_service_charges'];

            $booking_details['total'] = $total;

            $booking_details['paid_by_taxivaxi_charges'] = $paid_by_taxivaxi_charges;
            
            if ($sms_sender_id == 'TLPARO') {
                $ticket_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI')  {
                $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
            } else if ($sms_sender_id == 'COTRAV')  {
                $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
            }

            if ($sms_sender_id == 'TLPARO') {
                $voucher_html = $this->createTravelParoTicketHTML($booking_details, $flights, $return_flights);
            } else if ($sms_sender_id == 'TXIVXI') {
                $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            }else if ($sms_sender_id == 'COTRAV')  {
                $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
            }
            $file_path = $this->createPDF($booking_details, $ticket_html, 0, 0);

            $file_name = basename($file_path);
            $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;

            $voucher_file_path = $this->createPDF($booking_details, $voucher_html, 0, 1);
            $voucher_file_name = basename($voucher_file_path);
            $voucher = $this->get_image_url() . "flight_tickets/" . $voucher_file_name;

            mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket', voucher = '$voucher', total = '$total',created_by = '$auth_id' WHERE  id = '$invoice_id'");

            mysqli_query($this->db, "INSERT INTO flight_invoice_log (booking_id,ticket_price,paid_by_taxivaxi,created_by) VALUES ('$booking_id','$total','$paid_by_taxivaxi','$auth_id')");

            $result = array('booking_id' => $booking_id, 'message' => 'Services Added Successfully.', 'invoice_id' => $invoice_id);
            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getPhysicalPath()
    {
        echo $_SERVER['DOCUMENT_ROOT'];
    }
    
    private function sendWhatsappMessage($templateName, $dynamicData, $headerLink, $to, $document_name = '')
    {
        $data = ['templateName' => $templateName, 'dynamicBodyData' => $dynamicData, 'headerLink' => $headerLink, 'to' => $to, 'document_name' => $document_name];
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'https://wapi.taxivaxi.com/send-whatsapp-notification');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

        $headers = array();
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = curl_exec($ch);
        if (curl_errno($ch)) {
            echo 'Error:' . curl_error($ch);
        }

        //print_r($result);
        curl_close($ch);
    }

    private function getFlightTrackingStatusComments(){
        try{
            $query_p = "SELECT DISTINCT p.tracking_status as comment
            from flight_booking_tracking_status `p`";
    
            $sql_p = mysqli_query($this->db, $query_p);
    
            $comments =[];
            if (mysqli_num_rows($sql_p) > 0) {
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $comments[] = $rlt_p['comment'];
                }
            }
    
            $success = array('success' => "1", "error" => "", "response" => $comments);
    
            $this->response($this->json($success), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
        
    }

    public function getAllAirports(){
    try {
        mysqli_set_charset($this->db, "utf8");

        $sql = mysqli_query($this->db, "SELECT * FROM airports");

        $result = array();

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $result[] = $rlt;
        }

        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}

    

}

// Initiiate Library
$api = new FLIGHTS;
$api->processApi();