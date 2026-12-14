<?php
ini_set('memory_limit', '-1');
//error_reporting(E_ALL);
//ini_set('display_errors', '1');
header("Access-Control-Allow-Origin: *");
require_once('../../tcpdf/tcpdf.php');
include "../../../../api/common.php";
include "../../../../api/hotels/updated_ct_mail_templates.php";
require_once("../../../../api/db.php");
require_once("../../../Rest.inc.php");
// require_once('../phpMailer/class.phpmailer.php');
define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("TAXIVAXI_HOTEL_NUMBER", "7979033267, 7223003615");  //Pawan, Virendra for Non-TCS
define("TAXIVAXI_TCS_HOTEL_NUMBER", "8826241886, 8512840115"); //Anjasha, Kamal for TCS
define("TAXIVAXI_HOTEL_EMAIL", "hotel@taxivaxi.com");



define('BASE_IMG_PATH', "/home3/taxivaxi/public_html/corporate/public_html/images/");

define('BASE_IMG_URL', "https://corporate.taxivaxi.com/images/");

class HOTELS extends REST {
    public $data = "";
    private $db = NULL;
    public function __construct() {
        parent::__construct();    // Init parent contructor
        $this->dbConnect();     // Initiate Database connection
    }
    public function __destruct() {
        $this->dbClose();     // Initiate Database connection
    }
    /*
     *  Database connection 
     */
    private function dbConnect() {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db)
            mysqli_select_db($this->db, DB);
    }
    private function dbClose() {
        mysqli_close($this->db);
    }
    /*
     * Public method for access api.
     * This method dynamically call the method based on the query string
     *
     */
    public function processApi() {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0)
            $this->$func();
        else
            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".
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
    public function addHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];
        $sms_nodes = array();
        $auth_id = 0;
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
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
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";
                $oes[] = $rlt2;
            }
        } else {
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }
        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
        mysqli_query($this->db, "UPDATE hotel_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");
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
    public function calculateRoomNights($from_date, $to_date) {
        /* $from_date = $this->_request['from_date'];
          $to_date = $this->_request['to_date']; */
        $hour_diff = (strtotime($to_date) - strtotime($from_date)) / (60 * 60);
        $days = round((strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24));
        $hour_reminder = $hour_diff % 24;
        if ($hour_reminder >= 12)
            $days -= 1;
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
        if ($adHour == 12 && $ddHour == 12 && $adMin == 0 && $ddMin == 0)
            $days += 0;
        elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder >= 12)
            $days += 2;
        elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder < 12)
            $days += 1;
        elseif ($adHour < 12 && $ddHour > 12)
            $days += 2;
        elseif ($adHour >= 12 && $ddHour > 12)
            $days += 1;
        elseif ($adHour >= 12 && $ddHour < 12)
            $days += 1;
        elseif ($adHour >= 12 && $ddHour >= 12)
            $days += 1;
        return $days;
    }
    public function calculateRoomDays($from_date, $to_date) {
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
    
    private function getAllTaxivaxiHotelBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;
        $next_limit_from = $page_no * 10;
        $cur_date = date('Y-m-d');
        $next_date = date('Y-m-d', strtotime(' +1 day'));
        $has_more_bookings = '0';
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
						where b.status_spoc = 1";
        try {
            switch ($booking_type) {
                case 'active_unassigned': {
                        $query .= " AND (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";
                        break;
                    }
                case 'active_assigned': {
                        $query .= " AND (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.arrival_datetime";
                        break;
                    }
                case 'archived_unassigned': {
                        $query .= " AND (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime";
                        break;
                    }
                case 'archived_assigned': {
                        $query .= " AND (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0";
                        break;
                    }
                case 'active_checkins':{
                        $query .= " AND b.arrival_datetime>='$cur_date' and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";
                        break;
                }case 'active_checkouts':{
                        $query .= " AND b.dep_datetime>='$cur_date' and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";
                        break;
                }
            }
            //echo $query; die;
            $query2 = $query . " ORDER BY b.arrival_datetime desc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.arrival_datetime desc LIMIT $limit_from,10";
            $result = array();
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_hotel_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    } else {
                        $rlt2['id'] = 'NA';
                        $rlt2['people_name'] = 'NA';
                        $rlt2['people_contact'] = 'NA';
                        $employee_details[] = $rlt2;
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_HOTEL_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = '#022579';
                    if ($booking_type == 'upcoming' && $status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    }
                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = '#F95705';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = '#022579';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = '#089845';
                                break;
                            }
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    //$rlt['has_more_bookings'] = $has_more_bookings;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='$status', last_accepted_by = '$auth_id', assigned_to='$auth_id' where id = '$booking_id'");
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
        $cancellation_paid_by_taxivaxi = $this->_request['cancellation_paid_by_taxivaxi'];
        $is_billable = $this->_request['is_billable'];
        if (!$cancelled_by) {
            $cancelled_by = 'TaxiVaxi';
        }
        try {
            
            $img_string = $this->_request['cancel_image'];
            $img_ext = $this->_request['img_ext'];
            
            $img_name = $this->save_image($img_string, $img_ext, 'cancel_emails', $booking_id);
            $file_url = BASE_IMG_URL . "cancel_emails/" . $img_name;
        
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
        $sac_code = '441070';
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
            
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0  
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
                } 
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } 
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } 
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } 
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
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
               
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                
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


                  $bookingCheck = mysqli_query($this->db, "
                                SELECT portal_id 
                                FROM wallet_passbook 
                                WHERE booking_id = '$reference_no' 
                                AND transaction_type = 'debit'
                                ORDER BY id DESC LIMIT 1
                            ");

                            $old_portal_id = 0;
                            if (mysqli_num_rows($bookingCheck) > 0) {
                                $row = mysqli_fetch_assoc($bookingCheck);
                                $old_portal_id = $row['portal_id'];
                            }


                            $netQuery = mysqli_query($this->db, "
                                SELECT 
                                    IFNULL(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE -amount END), 0) AS net_amount
                                FROM wallet_passbook
                                WHERE booking_id = '$reference_no'
                            ");

                            $old_amount = 0;
                            if (mysqli_num_rows($netQuery) > 0) {
                                $netRow = mysqli_fetch_assoc($netQuery);
                                $old_amount = floatval($netRow['net_amount']);
                            }

                            // ========================== EXISTING LOGIC BELOW (unchanged) ==========================

                          $getPortal = mysqli_query($this->db, "
                                    SELECT p.id AS portal_id,ta.username,p.name AS portal_name,p.min_balance,p.responsible_user, ta.email, pw.wallet_balance, p.is_default
                                        FROM portals AS p 
                                      LEFT  JOIN portal_wallets AS pw ON p.id = pw.portal_id
                                      LEFT  JOIN taxivaxi_admins AS ta ON ta.id=p.responsible_user
                                        WHERE p.name = '$portal_used'
                                    ");

                                    if (mysqli_num_rows($getPortal) > 0) {

                                        $portal = mysqli_fetch_assoc($getPortal);

                                        $portal_id        = $portal['portal_id'];
                                        $current_balance  = floatval($portal['wallet_balance']);
                                        $min_balance      = floatval($portal['min_balance']);
                                        $responsible_email = $portal['email'];
                                        $is_default       = intval($portal['is_default']);

                                    
                                        if ($current_balance < $min_balance) {

                                            // $mail_body = sendLowBalanceNotificationEmail($portal);

                                            // sendEmailforaccountdetail(
                                            //     $responsible_email,
                                            //     "Portal Wallet Balance Alert",
                                            //     $mail_body
                                            // );
                                        }
                                    }


                                if ($is_default != 1) {

                                    // 🟡 CASE 1: Different portal used, refund old and debit new
                                    if ($old_portal_id != 0 && $old_portal_id != $portal_id) {

                                        $old_is_default = 0;
                                        $oldPortalCheck = mysqli_query($this->db, "
                                            SELECT is_default FROM portals WHERE id = '$old_portal_id'
                                        ");
                                        if (mysqli_num_rows($oldPortalCheck) > 0) {
                                            $oldPortal = mysqli_fetch_assoc($oldPortalCheck);
                                            $old_is_default = intval($oldPortal['is_default']);
                                        }

                                        if ($old_is_default != 1) {
                                            $refund_remarks = mysqli_real_escape_string($this->db, "Refund due to booking reassignment");

                                            // Refund old portal
                                            mysqli_query($this->db, "
                                                UPDATE portal_wallets 
                                                SET wallet_balance = wallet_balance + $old_amount, 
                                                    modified_by = '$auth_id', 
                                                    modified_at = NOW()
                                                WHERE portal_id = '$old_portal_id'
                                            ");

                                            $refundInsert = "
                                                INSERT INTO wallet_passbook
                                                (portal_id, service_type, transaction_type, amount, balance_before, balance_after, transaction_date, booking_id, created_by, created_at, remarks)
                                                VALUES
                                                (
                                                    '$old_portal_id', 'Hotel', 'credit', '$old_amount',
                                                    (SELECT wallet_balance - $old_amount FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    (SELECT wallet_balance FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$refund_remarks'
                                                )
                                            ";
                                            if (!mysqli_query($this->db, $refundInsert)) {
                                                echo "Error (refund insert): " . mysqli_error($this->db);
                                            }
                                        }

                                        // Debit new portal
                                        $debit_remarks = mysqli_real_escape_string($this->db, "Booking reassigned, debit amount");
                                        $new_balance = $current_balance - $paid_by_taxivaxi;

                                        mysqli_query($this->db, "
                                            UPDATE portal_wallets 
                                            SET wallet_balance = '$new_balance', 
                                                modified_by = '$admin_id', 
                                                modified_at = NOW()
                                            WHERE portal_id = '$portal_id'
                                        ");

                                        $debitInsert = "
                                            INSERT INTO wallet_passbook
                                            (portal_id, service_type, transaction_type, amount, balance_before, balance_after, booking_id, transaction_date, created_by, created_at, remarks)
                                            VALUES
                                            ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi', '$current_balance', '$new_balance', '$reference_no', NOW(), '$auth_id', NOW(), '$debit_remarks')
                                        ";
                                        if (!mysqli_query($this->db, $debitInsert)) {
                                            echo "Error (debit insert): " . mysqli_error($this->db);
                                        }

                                    } else {

                                
                                       $diff = $paid_by_taxivaxi - $old_amount;

                                            if ($diff != 0) {

                                          
                                                $refund_balance = $current_balance + $old_amount;
                                                $refund_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking amount change, old amount refunded"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$refund_balance',
                                                        modified_by = '$auth_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'credit', '$old_amount',
                                                    '$current_balance', '$refund_balance',
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$refund_remarks')
                                                ");

                                            
                                                $new_balance = $refund_balance - $paid_by_taxivaxi;
                                                $debit_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking assign amount debited"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$new_balance',
                                                        modified_by = '$auth_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi',
                                                    '$refund_balance', '$new_balance',
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$debit_remarks')
                                                ");
                                            }

                                    }
                                }
                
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

      private function assignHotelBookingNew()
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
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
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
        $sac_code = '441070';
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
        $vendor_per_night_with_tax = $this->_request['vendor_per_night_with_tax'];
        $paid_by_taxivaxi=$vendor_per_night_with_tax*$vendor_room_nights;
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        // $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;
        $sms_nodes = array();
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        $hotel_comment = $this->_request['hotel_comment'];
        try 
        {
            if($auth_id != '8' && $auth_id != '6' && $auth_id != '156' && $auth_id != '46')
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
            
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0  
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
                } 
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } 
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } 
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } 
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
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
               
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                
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



                 $bookingCheck = mysqli_query($this->db, "
                                SELECT portal_id 
                                FROM wallet_passbook 
                                WHERE booking_id = '$reference_no' 
                                AND transaction_type = 'debit'
                                ORDER BY id DESC LIMIT 1
                            ");

                            $old_portal_id = 0;
                            if (mysqli_num_rows($bookingCheck) > 0) {
                                $row = mysqli_fetch_assoc($bookingCheck);
                                $old_portal_id = $row['portal_id'];
                            }


                            $netQuery = mysqli_query($this->db, "
                                SELECT 
                                    IFNULL(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE -amount END), 0) AS net_amount
                                FROM wallet_passbook
                                WHERE booking_id = '$reference_no'
                            ");

                            $old_amount = 0;
                            if (mysqli_num_rows($netQuery) > 0) {
                                $netRow = mysqli_fetch_assoc($netQuery);
                                $old_amount = floatval($netRow['net_amount']);
                            }

                            // ========================== EXISTING LOGIC BELOW (unchanged) ==========================

                          $getPortal = mysqli_query($this->db, "
                                    SELECT p.id AS portal_id,ta.username,p.name AS portal_name,p.min_balance,p.responsible_user, ta.email, pw.wallet_balance, p.is_default
                                        FROM portals AS p 
                                      LEFT  JOIN portal_wallets AS pw ON p.id = pw.portal_id
                                      LEFT  JOIN taxivaxi_admins AS ta ON ta.id=p.responsible_user
                                        WHERE p.name = '$portal_used'
                                    ");

                                    if (mysqli_num_rows($getPortal) > 0) {

                                        $portal = mysqli_fetch_assoc($getPortal);

                                        $portal_id        = $portal['portal_id'];
                                        $current_balance  = floatval($portal['wallet_balance']);
                                        $min_balance      = floatval($portal['min_balance']);
                                        $responsible_email = $portal['email'];
                                        $is_default       = intval($portal['is_default']);

                                    
                                        if ($current_balance < $min_balance) {

                                            // $mail_body = sendLowBalanceNotificationEmail($portal);

                                            // sendEmailforaccountdetail(
                                            //     $responsible_email,
                                            //     "Portal Wallet Balance Alert",
                                            //     $mail_body
                                            // );
                                        }
                                    }


                                if ($is_default != 1) {

                                    
                                    if ($old_portal_id != 0 && $old_portal_id != $portal_id) {

                                        $old_is_default = 0;
                                        $oldPortalCheck = mysqli_query($this->db, "
                                            SELECT is_default FROM portals WHERE id = '$old_portal_id'
                                        ");
                                        if (mysqli_num_rows($oldPortalCheck) > 0) {
                                            $oldPortal = mysqli_fetch_assoc($oldPortalCheck);
                                            $old_is_default = intval($oldPortal['is_default']);
                                        }

                                        if ($old_is_default != 1) {
                                            $refund_remarks = mysqli_real_escape_string($this->db, "Refund due to booking reassignment");

                                            // Refund old portal
                                            mysqli_query($this->db, "
                                                UPDATE portal_wallets 
                                                SET wallet_balance = wallet_balance + $old_amount, 
                                                    modified_by = '$auth_id', 
                                                    modified_at = NOW()
                                                WHERE portal_id = '$old_portal_id'
                                            ");

                                            $refundInsert = "
                                                INSERT INTO wallet_passbook
                                                (portal_id, service_type, transaction_type, amount, balance_before, balance_after, transaction_date, booking_id, created_by, created_at, remarks)
                                                VALUES
                                                (
                                                    '$old_portal_id', 'Hotel', 'credit', '$old_amount',
                                                    (SELECT wallet_balance - $old_amount FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    (SELECT wallet_balance FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$refund_remarks'
                                                )
                                            ";
                                            if (!mysqli_query($this->db, $refundInsert)) {
                                                echo "Error (refund insert): " . mysqli_error($this->db);
                                            }
                                        }

                                        // Debit new portal
                                        $debit_remarks = mysqli_real_escape_string($this->db, "Booking reassigned, debit amount");
                                        $new_balance = $current_balance - $paid_by_taxivaxi;

                                        mysqli_query($this->db, "
                                            UPDATE portal_wallets 
                                            SET wallet_balance = '$new_balance', 
                                                modified_by = '$admin_id', 
                                                modified_at = NOW()
                                            WHERE portal_id = '$portal_id'
                                        ");

                                        $debitInsert = "
                                            INSERT INTO wallet_passbook
                                            (portal_id, service_type, transaction_type, amount, balance_before, balance_after, booking_id, transaction_date, created_by, created_at, remarks)
                                            VALUES
                                            ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi', '$current_balance', '$new_balance', '$reference_no', NOW(), '$auth_id', NOW(), '$debit_remarks')
                                        ";
                                        if (!mysqli_query($this->db, $debitInsert)) {
                                            echo "Error (debit insert): " . mysqli_error($this->db);
                                        }

                                    } else {

                                
                                       $diff = $paid_by_taxivaxi - $old_amount;

                                            if ($diff != 0) {

                                          
                                                $refund_balance = $current_balance + $old_amount;
                                                $refund_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking amount change, old amount refunded"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$refund_balance',
                                                        modified_by = '$auth_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'credit', '$old_amount',
                                                    '$current_balance', '$refund_balance',
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$refund_remarks')
                                                ");

                                            
                                                $new_balance = $refund_balance - $paid_by_taxivaxi;
                                                $debit_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking assign amount debited"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$new_balance',
                                                        modified_by = '$auth_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi',
                                                    '$refund_balance', '$new_balance',
                                                    NOW(), '$reference_no', '$auth_id', NOW(), '$debit_remarks')
                                                ");
                                            }

                                    }
                                }
                                
                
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
      
                $booking_details['costing_including_gst']=$total;
               
                $per_night_price = $paid_by_taxivaxi / $vendor_room_nights; 
                        if ($is_vendor_gst_applicable == '1') 
            			{
                            if($booking_details['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.12,2);
                                }
                            }
            				$vendor_tax_amount = $paid_by_taxivaxi - $vendor_taxable_amount;  
            				
            				$vendor_non_taxable_amount=0;
            			}else {
            				$vendor_taxable_amount = 0 ;
            				$vendor_tax_amount = '0.00';
            			}
                     
                     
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


   private function viewHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

 
        $booking_id = preg_replace('/\D/', '', $this->_request['booking_id']);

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
                $vendor_room_nights = $result['vendor_room_nights'];
                $per_night_price=  $result['paid_by_taxivaxi'] / $vendor_room_nights;
                
                if ($result['is_vendor_gst_applicable'] == '1')
                $result['vendor_per_night_price']= strval($result['vendor_taxable_amount'] / $vendor_room_nights);
                else
                $result['vendor_per_night_price']= strval($result['vendor_non_taxable_amount'] / $vendor_room_nights);
        
                    if ($result['is_vendor_gst_applicable'] == '1') 
            			{
            			    if($result['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $tax_percentage='18';
                                }else{
                                    $tax_percentage='5';
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $tax_percentage='18';
                                }else{
                                    $tax_percentage='12';
                                }
                            }
                
            				$result['vendor_per_night_tax_amount']=strval($result['vendor_tax_amount']/$vendor_room_nights);
            				$result['vendor_tax_percentage']=$tax_percentage;
            	
            			}else {
            				$result['vendor_per_night_tax_amount']= '0.00';
            			}
            			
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
                $taxivaxi_comment = [];
                $result['assigned_by'] = 'NA';
                $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by`, hal.assign_date from
							hotel_assign_log `hal`
							left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id
							where hal.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    if ($rlt2['comment'] == '') {
                        $rlt2['comment'] = 'NA';
                    }
                    
                    array_push($taxivaxi_comment,$rlt2);
                    $result['assigned_by'] = $rlt2['comment_by'];
                    $result['assign_date'] = $rlt2['assign_date'];
                }
                $result['taxivaxi_comment'] = $taxivaxi_comment;
                $taxivaxi_external_comment = [];
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							hotel_comments_for_admin `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    array_push($taxivaxi_external_comment,$rlt2);
                }
                $result['taxivaxi_external_comments'] = $taxivaxi_external_comment;
                $taxivaxi_internal_comment = [];
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							taxivaxi_hotel_booking_comments `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                     array_push($taxivaxi_internal_comment,$rlt2);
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
                
                $payment_request_log = array();

                $sqlhpr = mysqli_query($this->db, "SELECT hpr.* from

							hotel_payment_requests `hpr`

							where hpr.booking_id = '$booking_id'");

                while ($rlthpr = mysqli_fetch_assoc($sqlhpr)) {
                        if ($rlthpr['payment_status'] == 1 or $rlthpr['payment_status'] == 2) {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                        } elseif ($rlthpr['payment_status'] == 3 or $rlthpr['payment_status'] == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($rlthpr['payment_status'] == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }
                        $rlthpr['payment_status'] = $payment_status;
                    array_push($payment_request_log,$rlthpr);

                }

                $result['Payments'] = $payment_request_log;
                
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

    // private function initiatePaymentRequest()
    // {
    //     $token_id = $this->_request['access_token'];
    //     $auth_id = $this->checkTaxivaxiAdmin($token_id);
    //     $request_type = $this->_request['request_type'];
    //     $booking_id = $this->_request['booking_id'];
    //     $hotel_id = $this->_request['hotel_id'];
        
    //     if (!$this->_request['requested_date_of_payment']) {
    //         $requested_date_of_payment = date('Y-m-d', time());
    //     } else {
    //         $requested_date_of_payment = $this->_request['requested_date_of_payment'];
    //     }
    //     $requested_amount = $this->_request['requested_amount'];
    //     $requested_account_no = mysqli_escape_string($this->db, $this->_request['requested_account_no']);
    //     $bank_name = $this->_request['bank_name'];
    //     $ifsc_code = $this->_request['ifsc_code'];
    //     $beneficiary_name = $this->_request['beneficiary_name'];
    //     $request_comment = mysqli_escape_string($this->db, $this->_request['request_comment']);
    //     $upi_qr_code = $this->_request['upi_qr_code'];
    //     if (!$booking_id) {
    //         $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
    //         $this->response($this->json($response), 200);
    //     }
    //     try 
    //     {
    //         //Check if the payments already raised and the requested amount going past total vendor amount
    //         $sql_r = mysqli_query($this->db, "SELECT SUM(requested_amount) `raised_amount` FROM hotel_payment_requests WHERE booking_id = '$booking_id'");
    //         $rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC);
    //         $raised_amount = $rlt_r['raised_amount'];
    //         $total_raised_amount = $requested_amount;
    //         if($raised_amount)
    //         {
    //             $total_raised_amount = $requested_amount + $raised_amount;
    //         }
    //         //Insert
    //         $sql = mysqli_query($this->db, "SELECT b.*, hi.vendor_taxable_amount, hi.vendor_tax_amount, "
    //                 . "hi.vendor_gst_id, hi.vendor_amount_paid_to, hi.vendor_tax_paid_to, hi.seller_voucher, "
    //                 . "hi.hotel_voucher, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1, "
    //                 . "hi.vendor_room_nights, hi.is_vendor_gst_applicable "
    //                 . "from hotel_bookings `b` "
    //                 . "left join hotel_invoice `hi` on hi.booking_id=b.id "
    //                 . "left join room_types `rt3` on b.assigned_room_type = rt3.name "
    //                 . "where b.id='$booking_id' ");
    //         $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //         $admin_id = $booking_details['admin_id'];
    //         $checkout_date = $booking_details['dep_datetime'];
    //         $paid_by_taxivaxi = $booking_details['paid_by_taxivaxi'];
    //         if($total_raised_amount > $paid_by_taxivaxi)
    //         {
    //             $response = array('success' => "0", 'error' => "Requested Amount exceeding Total Vendor Amount!!!");
    //             $this->response($this->json($response), 200);
    //         }
    //         $hourdiff = floor((time() - strtotime($checkout_date)) / 3600);
    //         if($hourdiff >= 240 && $auth_id != '8')
    //         {
    //             $response = array('success' => "0", 'error' => 'Checkout date has been passed by more than 10 days. Payment cannot be raised. Please contact your Site Administrator.');
    //             $this->response($this->json($response), 200);
    //         }
    //         $assigned_room_type = $booking_details['assigned_room_type'];
    //         $reference_no = $booking_details['reference_no'];
    //         $hotel_name = $booking_details['assigned_hotel'];
    //         $city = $booking_details['city'];
    //         $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];
    //         $vendor_nights = $booking_details['vendor_room_nights'];
    //         $per_night_price = $paid_by_taxivaxi / $vendor_nights;
    //         $client_total = $booking_details['client_total'];
    //         $per_night_price_ex_tax = $per_night_price;
    //         $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi;
    //         if($is_vendor_gst_applicable == '1')
    //         {
    //             $per_night_price_ex_tax = $per_night_price/1.12;
    //             $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.12;
    //             if($per_night_price >= 8850)
    //             {
    //                 $per_night_price_ex_tax = $per_night_price/1.18;
    //                 $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.18;
    //             }
    //         }
    //         if($admin_id == '1')
    //         {
    //             switch($assigned_room_type)
    //             {
    //                 case 'Bucket 1':
    //                 {
    //                     if($per_night_price_ex_tax <= 1000)
    //                         $payment_status = 4;
    //                     else
    //                         $payment_status = 2;
    //                     break;
    //                 }
    //                 case 'Bucket 2':
    //                 {
    //                     if($per_night_price_ex_tax <= 1200)
    //                         $payment_status = 4;
    //                     else
    //                         $payment_status = 2;
    //                     break;
    //                 }
    //                 case 'Bucket 3':
    //                 {
    //                     /*if($per_night_price_ex_tax <= 1400)
    //                         $payment_status = 4;
    //                     else*/
    //                         $payment_status = 2;
    //                     break;
    //                 }
    //                 case 'Bucket 4':
    //                 {
    //                     /*if($per_night_price_ex_tax <= 1800)
    //                         $payment_status = 4;
    //                     else*/
    //                         $payment_status = 2;
    //                     break;
    //                 }
    //                 default:
    //                 {
    //                     if ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=25) //If margin is greater than equal to 25%, then budget is approved
    //                          $payment_status = 4;
    //                     else
    //                         $payment_status = 2;
    //                 }
    //             }
    //         }
    //         elseif ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=15) //If margin is greater than equal to 15%, then budget is approved
    //             $payment_status = 4;
    //          else 
    //             $payment_status = 2;
    //         mysqli_query($this->db, "INSERT INTO hotel_payment_requests(request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, requested_account_no,requested_beneficiary_name,requested_bank_name,requested_ifsc_code, request_comment, hotel_id, upi_qr_code, payment_status, request_type)
    //     VALUES ('$auth_id', '$booking_id',now(),'$requested_amount','$requested_account_no','$beneficiary_name','$bank_name','$ifsc_code','$request_comment','$hotel_id','$upi_qr_code', $payment_status, '$request_type')");
    //         $p_r_id = (string) mysqli_insert_id($this->db);
    //         mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$p_r_id','Payment Request Raised',NOW(),'Initial Payment Request','$auth_id')");
    //         mysqli_query($this->db, "UPDATE hotel_bookings set request_payment_status = 1 WHERE id = '$booking_id'");
    //         $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
    //         $payment_records = array();
    //         if (mysqli_num_rows($sql) > 0) {
    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                 $payment_records[] = $rlt;
    //             }
    //         }
    //         $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");
    //         $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    //         $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
    //         //sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);
    //         $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);
    //         $success = array('success' => "1", "error" => "", "response" => $result);
    //         $this->response($this->json($success), 200);
    //     } catch (Exception $e) {
    //         $response = array('success' => "0", 'error' => $e->getMessage());
    //         $this->response($this->json($response), 200);
    //     }
    // }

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
        $img_string = $this->_request['upi_qr_code'];
        $img_ext = $this->_request['img_ext'];
        
        $img_name = $this->save_image($img_string, $img_ext, 'qr_codes', $booking_id);
        $file_url = BASE_IMG_URL . "qr_codes/" . $img_name;
        
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try 
        {
            //Check if the payments already raised and the requested amount going past total vendor amount
            $sql_r = mysqli_query($this->db, "SELECT SUM(requested_amount) `raised_amount` FROM hotel_payment_requests WHERE booking_id = '$booking_id' AND is_deleted='0' ");
            $rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC);
            $raised_amount = $rlt_r['raised_amount'];
            $total_raised_amount = $requested_amount;
            if($raised_amount)
            {
                $total_raised_amount = $requested_amount + $raised_amount;
            }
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
            $paid_by_taxivaxi = $booking_details['paid_by_taxivaxi'];
            $is_budget_approved = $booking_details['is_budget_approved'];
            if($total_raised_amount > $paid_by_taxivaxi)
            {
                $response = array('success' => "0", 'error' => "Requested Amount exceeding Total Vendor Amount!!!");
                $this->response($this->json($response), 200);
            }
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
            $vendor_nights = $booking_details['vendor_room_nights'];
            $per_night_price = $paid_by_taxivaxi / $vendor_nights;
            $client_total = $booking_details['client_total'];
            $per_night_price_ex_tax = $per_night_price;
            $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi;
            if($is_vendor_gst_applicable == '1')
            {
                if($booking_details['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $per_night_price_ex_tax = $per_night_price/1.18;
                                    $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.18;
                                }else{
                                    $per_night_price_ex_tax = round($per_night_price/1.05,2);
                                    $paid_by_taxivaxi_ex_tax = round($paid_by_taxivaxi/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $per_night_price_ex_tax = $per_night_price/1.18;
                                    $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.18;
                                }else{
                                    $per_night_price_ex_tax = $per_night_price/1.12;
                                    $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.12;
                                }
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
                
            if($is_budget_approved==1)
                $payment_status = 3;


            mysqli_query($this->db, "INSERT INTO hotel_payment_requests(request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, requested_account_no,requested_beneficiary_name,requested_bank_name,requested_ifsc_code, request_comment, hotel_id, upi_qr_code, payment_status, request_type,is_budget_approved)
        VALUES ('$auth_id', '$booking_id',now(),'$requested_amount','$requested_account_no','$beneficiary_name','$bank_name','$ifsc_code','$request_comment','$hotel_id','$file_url', $payment_status, '$request_type','$is_budget_approved')");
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
            // $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
            //sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }



     private function getHotelAccountDetails()
    {

    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    $hotel_id = mysqli_real_escape_string($this->db, $this->_request['hotel_id']);

    try {
    
        $query = "SELECT hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.pan_no,hbe.pan_copy,hbe.upi_qr_code,hbe.upi_id,hbe.cancelled_cheque,hbe.gst_id,hbe.gst_billing_address,hbe.gst_entity_name,hbe.gst_certificate_copy,hbe.aadhaar_copy,h.hotel_name FROM hotel_billing_entities hbe
        INNER JOIN hotels h ON hbe.hotel_id = h.id
        WHERE hbe.hotel_id = '$hotel_id' AND hbe.is_deleted = 0 AND   hbe.beneficiary_account_no <> '' 
                AND CAST(hbe.beneficiary_account_no AS UNSIGNED) > 0 AND hbe.is_approved='1' ORDER BY hbe.id ASC";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }

            $response_data = [
                'access_token' => $token_id,
                'accounts' => $result
            ];

            $success = [
                'success' => "1",
                'error' => "",
                'response' => $response_data
            ];
            $this->response($this->json($success), 200);
        } else {
            // No accounts found for this hotel
            $response = [
                'success' => "0",
                'error' => "No approved accounts found for this hotel"
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error' => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}
    
    private function getAllHotels() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $city_id = $this->_request['city_id'];
        try {
            $query = "SELECT h.*, c.name `city_name` from hotels `h` INNER JOIN cities `c` on h.city_id = c.id WHERE h.is_deleted = 0";
            if($city_id)
                $query = "SELECT h.*, c.name `city_name` from hotels `h` INNER JOIN cities `c` on h.city_id = c.id WHERE c.id = '$city_id' AND h.is_deleted = 0";
            if ($booking_id)
                $query = "SELECT h.*, c.name `city_name` from hotels `h` INNER JOIN cities `c` on h.city_id = c.id INNER JOIN hotel_bookings `b` on b.city_id = c.id WHERE b.id = '$booking_id' AND h.is_deleted = 0";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $hotel_id = $rlt['id'];
                    $sql_r = mysqli_query($this->db, "SELECT * from hotel_rates WHERE hotel_id = '$hotel_id'");
                    $room_price = array();
                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {
                        $room_price[] = $rlt_r;
                    }
                    $rlt['RoomPrice'] = $room_price;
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
    private function getAllCities() {
        $token_id = $this->_request['access_token'];
        //$employee_id = $this->checkSpoc($token_id);
        $admin_id = $this->_request['admin_id'];
        try {
            $sql = mysqli_query($this->db, "select * from cities");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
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
    private function getAllPortals() {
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
    private function getAllRoomTypes() {
        $token_id = $this->_request['access_token'];
        try {
            $sql = mysqli_query($this->db, "select id, name, price_1, price_2 from room_types WHERE 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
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
    
    private function getCityId($city_name) {
        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
        if (mysqli_num_rows($sql) > 0) {
            $res = mysqli_fetch_array($sql);
            $city_id = $res['id'];
            return $city_id;
        }
        return 0;
    }
    
    public function checkTaxivaxiAdmin($token_id) {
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
    
    /*
     * 	Encode array into JSON
     */
    private function json($data) {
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
    private function getTaxivaxiSupportNumbers($admin_id)
    {
        if($admin_id == '1')
            return TAXIVAXI_TCS_HOTEL_NUMBER;
        else
            return TAXIVAXI_HOTEL_NUMBER;
    }
    
    
 private function uploadhotelbookingemail()
    {
        $booking_id = $_POST['booking_id']; // because you're using form-data
        $img_ext = $_POST['img_ext'];       // e.g. "png", "jpg"
        $file = $_FILES['booking_email'];
    
        // Check upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $response = ['success' => "0", 'error' => "File upload error"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // Define target folder and file name
        $upload_dir = BASE_IMG_PATH . "booking_emails/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }
    
        // Set file name, e.g. 1234.png
        $img_name = $booking_id . "." . $img_ext;
        $target_path = $upload_dir . $img_name;
    
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            $response = ['success' => "0", 'error' => "Failed to move uploaded file"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // File URL for DB
        $file_url = BASE_IMG_URL . "booking_emails/" . $img_name;
    
        // Save to database
        mysqli_query($this->db, "UPDATE hotel_bookings SET booking_email = '$file_url' WHERE id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log (booking_id, booking_email) VALUES ('$booking_id','$file_url')");
            $result = ['access_token' => '', 'message' => $file_url];
            $success = ['success' => "1", "error" => "", "response" => "Booking Email Upload Successfully."];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0", 'error' => mysqli_error($this->db)];
            $this->response($this->json($response), 200);
        }
    }
    
    private function uploadhotelCancelledemail()
    {
        $booking_id = $_POST['booking_id']; // because you're using form-data
        $img_ext = $_POST['img_ext'];       // e.g. "png", "jpg"
        $file = $_FILES['cancelled_email'];
    
        // Check upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $response = ['success' => "0", 'error' => "File upload error"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // Define target folder and file name
        $upload_dir = BASE_IMG_PATH . "cancel_emails/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }
    
        // Set file name, e.g. 1234.png
        $img_name = $booking_id . "." . $img_ext;
        $target_path = $upload_dir . $img_name;
    
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            $response = ['success' => "0", 'error' => "Failed to move uploaded file"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // File URL for DB
        $file_url = BASE_IMG_URL . "cancel_emails/" . $img_name;
    
        // Save to database
        mysqli_query($this->db, "UPDATE hotel_bookings SET cancelled_email = '$file_url' WHERE id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log (booking_id, cancelled_email) VALUES ('$booking_id','$file_url')");
            $result = ['access_token' => '', 'message' => $file_url];
            $success = ['success' => "1", "error" => "", "response" => 'Cancellation Email Upload Successfully'];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0", 'error' => mysqli_error($this->db)];
            $this->response($this->json($response), 200);
        }
        
        // $booking_id = $this->_request['booking_id'];
        
        // $img_string = $this->_request['cancelled_email'];
        // $img_ext = $this->_request['img_ext'];
        
        // $img_name = $this->save_image($img_string, $img_ext, 'cancel_emails', $booking_id);
        // $cancelled_email = BASE_IMG_URL . "cancel_emails/" . $img_name;
        
        // mysqli_query($this->db, "UPDATE hotel_bookings set cancelled_email = '$cancelled_email' where id = '$booking_id'");
        // if (!mysqli_error($this->db)) {
        //     mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, cancelled_email) VALUES ('$booking_id','$cancelled_email')");
        //     $result = array('access_token' => $token_id, 'message' => 'Cancellation Eamil Upload Successfully');
        //     $success = array('success' => "1", "error" => "", "response" => $result);
        //     $this->response($this->json($success), 200);
        // } else {
        //     $response = array('success' => "0", 'error' => mysqli_error($this->db));
        //     $this->response($this->json($response), 200);
        // }
    }
    
    
    private function uploadhotelCheckoutemail()
    {
        $booking_id = $_POST['booking_id']; // because you're using form-data
        $img_ext = $_POST['img_ext'];       // e.g. "png", "jpg"
        $file = $_FILES['checkout_acknowledge_mail'];
    
        // Check upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $response = ['success' => "0", 'error' => "File upload error"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // Define target folder and file name
        $upload_dir = BASE_IMG_PATH . "acknowledge_mails/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }
    
        // Set file name, e.g. 1234.png
        $img_name = $booking_id . "." . $img_ext;
        $target_path = $upload_dir . $img_name;
    
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            $response = ['success' => "0", 'error' => "Failed to move uploaded file"];
            $this->response($this->json($response), 200);
            return;
        }
    
        // File URL for DB
        $file_url = BASE_IMG_URL . "acknowledge_mails/" . $img_name;
    
        // Save to database
        mysqli_query($this->db, "UPDATE hotel_bookings SET checkout_acknowledge_mail = '$file_url' WHERE id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log (booking_id, checkout_acknowledge_mail) VALUES ('$booking_id','$file_url')");
            $result = ['access_token' => '', 'message' => $file_url];
            $success = ['success' => "1", "error" => "", "response" => 'Checkout Acknowledge Email Upload Successfully'];
            $this->response($this->json($success), 200);
        } else {
            $response = ['success' => "0", 'error' => mysqli_error($this->db)];
            $this->response($this->json($response), 200);
        }
        
        // $booking_id = $this->_request['booking_id'];
        
        // $img_string = $this->_request['checkout_acknowledge_mail'];
        // $img_ext = $this->_request['img_ext'];
        
        // $img_name = $this->save_image($img_string, $img_ext, 'acknowledge_mails', $booking_id);
        // $checkout_acknowledge_mail = BASE_IMG_URL . "acknowledge_mails/" . $img_name;
        
        // mysqli_query($this->db, "UPDATE hotel_bookings set checkout_acknowledge_mail = '$checkout_acknowledge_mail' where id = '$booking_id'");
        // if (!mysqli_error($this->db)) {
        //     mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, checkout_acknowledge_mail) VALUES ('$booking_id','$checkout_acknowledge_mail')");
        //     $result = array('access_token' => $token_id, 'message' => 'Checkout Acknowledge Eamil Upload Successfully');
        //     $success = array('success' => "1", "error" => "", "response" => $result);
        //     $this->response($this->json($success), 200);
        // } else {
        //     $response = array('success' => "0", 'error' => mysqli_error($this->db));
        //     $this->response($this->json($response), 200);
        // }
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
    
    
 public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
{
    if (empty($base64_string) || empty($image_ext)) {
        return '';
    }

    if ($image_name)
        $img_name = $image_name . "." . $image_ext;
    else
        $img_name = time() . "." . $image_ext;

    $output_path = BASE_IMG_PATH . $folder_name . "/" . $img_name;

    $this->base64_to_image($base64_string, $output_path);

    return $img_name; 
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
    
    private function taxivaxiAdminBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "CALL `taxivaxiAdminTotalBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $total_bookings = $rlt;

            $result = array(
                'access_token' => $token,
                'TotalBookings' => $total_bookings,
            );
            $success = array(
                'success' => "1",
                "error" => "",
                "response" => $result,
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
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

                    WHERE r.payment_status IN (1,2) AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_deleted = '0' AND r.is_budget_approved != 3 and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            } else if ($type == '5') { //Pending Account Verification

                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id

                    WHERE r.payment_status = 3 AND hb.is_prepaid_booking = '0' AND r.is_deleted = '0' and hb.is_payment_complete = '0'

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

                    WHERE r.payment_status IN (3,4) and r.accept_request = 0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = '0'
 
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            } 
            else if ($type == '21') { //Bounce Paymnet

                $query = "SELECT hpbr.id as bounce_id,hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by

                    FROM hotel_payment_requests `r`

                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    
                    left join hotel_payment_bounce_requests `hpbr` on hpbr.payment_request_id = r.id

                    inner join users `u` ON hb.user_id = u.id

                    left join hotel_invoice `hi` on hb.id=hi.booking_id

                    left join hotels `h` on hb.hotel_id = h.id

                    left join admins `a` on hb.admin_id = a.id
                    
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id

                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0' AND (hb.is_payment_complete = '1' OR hb.is_payment_complete = '0') AND r.is_request_bounce = 1 AND r.is_deleted = '0'

                    

                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";
                    
                    // and hb.dep_datetime between CURDATE() AND (CURDATE() + INTERVAL 7 DAY)
                    
            } 
            else if ($type == '20') { //Verification Done/Pending Paymnet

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

                    WHERE r.payment_status IN (3,4) and r.accept_request = 1 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = '0'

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

                    WHERE r.payment_status = 5 AND hb.is_prepaid_booking = '0' AND hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = '0'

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

                    WHERE hb.is_payment_complete = '1' AND hb.is_prepaid_booking = '0' AND r.is_request_bounce = 0 AND r.is_deleted = '0'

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

                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised` FROM hotel_payment_requests WHERE booking_id='$booking_id' AND is_deleted='0' AND is_budget_approved != 3");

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
    
    
    private function searchHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $user_type = $this->_request['user'];

        switch ($user_type) {
            case 'Taxivaxi':{
                    $auth_id = $this->checkTaxivaxiAdmin($token_id);
                    break;
                }
            case 'cadmin':{
                    $admin = $this->checkAdmin($token_id);
                    $auth_id = $admin['admin_id'];
                    break;
                }
        }
        $booking_id = $this->_request['booking_id'];
        $hotel_name = $this->_request['hotel_name'];
        $city = $this->_request['city'];
        $checkin_date = $this->_request['checkin_date'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        $voucher_no = $this->_request['voucher_no'];
        $spoc_name = $this->_request['spoc_name'];

        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id";

        if ($user_type == 'cadmin') {
            $query .= " WHERE ( b.reference_no like '%$booking_id%'";
        } else {
            $query .= " WHERE b.reference_no like '%$booking_id%'";
        }

        if ($ass_code) {
            if ($booking_id) {
                $query .= " OR b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            } else {
                $query .= " AND b.ass_code like '%$ass_code%' OR b.tr_no like '%$ass_code%'";
            }

        }

        if ($hotel_name) {
            if ($booking_id) {
                $query .= " OR b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            } else {
                $query .= " AND b.assigned_hotel like '%$hotel_name%' OR b.preferred_hotel like '%$hotel_name%'";
            }

        }

        if ($voucher_no) {
            if ($booking_id) {
                $query .= " OR b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            } else {
                $query .= " AND b.voucher_number like '%$voucher_no%' OR b.agent_id like '%$voucher_no%'";
            }

        }

        if ($city) {
            if ($booking_id) {
                $query .= " OR b.city like '%$city%'";
            } else {
                $query .= " AND (b.city like '%$city%')";
            }

        }

        if ($checkin_date) {
            if ($booking_id) {
                $query .= " OR b.arrival_datetime like '%$checkin_date%'";
            } else {
                $query .= " AND b.arrival_datetime like '%$checkin_date%'";
            }

        }

        if ($spoc_id) {
            if ($booking_id) {
                $query .= " OR b.user_id = '$spoc_id'";
            } else {
                $query .= " AND b.user_id = '$spoc_id'";
            }
        }

        if ($spoc_name) {
            if ($booking_id)
                $query .= " OR u.user_name LIKE '%$spoc_name%'";
            else
                $query .= " AND u.user_name LIKE '%$spoc_name%'";
        }

        if ($user_type == 'cadmin') {
            $query .= ") AND b.admin_id = '$auth_id'";
        }

        $query .= " ORDER BY b.arrival_datetime desc LIMIT 1000";

        try {

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];

                    $oes = array();

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $oes[] = $rlt2;
                        }
                        $rlt['Employees'] = $oes;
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



     private function getAllRMHotelBookings() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);


      
        $page_no = $this->_request['page_no'];
        $booking_type = $this->_request['booking_type'];
        if (empty($page_no))
            $page_no = 1;
        $limit_from = ($page_no - 1) * 10;
        $next_limit_from = $page_no * 10;
        $cur_date = date('Y-m-d');
        $next_date = date('Y-m-d', strtotime(' +1 day'));
        $has_more_bookings = '0';
        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id 
						left join taxivaxi_admins `tb` ON FIND_IN_SET(tb.id, u.hotel_rm_ids) WHERE tb.id = '$auth_id' AND b.status_spoc = 1 AND b.status_employee = 1  AND b.no_of_seats > 0 ";
        try {
            switch ($booking_type) {
                case 'active_unassigned': {
                        $query .= " AND (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.arrival_datetime > now()";
                        break;
                    }
                case 'active_assigned': {
                        $query .= " AND (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.arrival_datetime";
                        break;
                    }
                case 'archived_unassigned': {
                        $query .= " AND (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime";
                        break;
                    }
                case 'archived_assigned': {
                        $query .= " AND (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0";
                        break;
                    }
                    case 'active_checkins':{
                        $query .= " AND b.arrival_datetime>='$cur_date' and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";
                        break;
                }case 'active_checkouts':{
                        $query .= " AND b.dep_datetime>='$cur_date' and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";
                        break;
                }
                default:
                    {
                        $query .= " AND (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi = 3 AND arrival_datetime > now()";
                        break;
                    }
            }
            //echo $query; die;
            $query2 = $query . " ORDER BY b.arrival_datetime asc LIMIT $next_limit_from,10";
            $query .= " ORDER BY b.arrival_datetime asc LIMIT $limit_from,10";
            $result = array();
            $sql2 = mysqli_query($this->db, $query2);
            if (mysqli_num_rows($sql2) > 0) {
                $has_more_bookings = '1';
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    $sql2 = mysqli_query($this->db, "SELECT id, people_name, people_contact from people where id in (SELECT people_id from people_hotel_bookings where booking_id = '$booking_id')");
                    $employee_details = array();
                    if (mysqli_num_rows($sql2) > 0) {
                        while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                            $employee_details[] = $rlt2;
                        }
                    } else {
                        $rlt2['id'] = 'NA';
                        $rlt2['people_name'] = 'NA';
                        $rlt2['people_contact'] = 'NA';
                        $employee_details[] = $rlt2;
                    }
                    $rlt['People'] = $employee_details;
                    $rlt['taxivaxi_contact'] = TAXIVAXI_HOTEL_NUMBER;
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_user'];
                    $status_taxivaxi_color = '#022579';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = '#022579';
                    if ($booking_type == 'upcoming' && $status_auth_taxivaxi == '0')
                        $rlt['is_cancel_allowed'] = 1;
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = '#DC040E';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = '#F95705';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = '#DC040E';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = '#089845';
                    }
                    switch ($status_taxivaxi) {
                        case '0': {
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = '#F95705';
                                break;
                            }
                        case '1': {
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = '#022579';
                                break;
                            }
                        case '2': {
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = '#DC040E';
                                break;
                            }
                        case '3': {
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = '#089845';
                                break;
                            }
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_tv'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    //$rlt['has_more_bookings'] = $has_more_bookings;
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'Bookings' => $result);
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



    
    
    private function updateBounceEntry()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        

        $booking_id= $this->_request['booking_id'];

        $bounce_request_id = $this->_request['payment_request_id'];

        $bounce_amount = $this->_request['amount'];

        $bounce_remark = $this->_request['remark'];

        

        try {

            $query="SELECT voucher from hotel_payment_requests where id='$bounce_request_id'";

            $sql=mysqli_query($this->db,$query);

            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

            $voucher = $rlt['voucher'];

            $query = "INSERT into hotel_payment_bounce_requests (booking_id, payment_request_id, amount, bounce_added_by,remark,old_payment_voucher)

					values ('$booking_id','$bounce_request_id','$bounce_amount','$auth_id','$bounce_remark','$voucher')";

            mysqli_query($this->db, $query);

           

            $query = "UPDATE hotel_payment_requests SET is_request_bounce=1 WHERE id='$bounce_request_id'";

            mysqli_query($this->db, $query);

            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$bounce_request_id','Bounce',NOW(),'','$auth_id')");

            
            if (!mysqli_error($this->db)) {

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Updated Successfully!',

                    'Matrix_id' => $bounce_request_id,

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

    

    private function editBounceEntry()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        

        $booking_id= $this->_request['booking_id'];

        $payment_request_id = $this->_request['payment_request_id'];

        $bounce_id = $this->_request['bounce_request_id'];

        $bounce_bank_name = $this->_request['bounce_bank_name'];

        $bounce_beneficiary_name = $this->_request['bounce_beneficiary_name'];

        $bounce_account_no = $this->_request['bounce_account_no'];

        $bounce_ifsc = $this->_request['bounce_ifsc'];

        

        try {

            

            $query = "UPDATE hotel_payment_bounce_requests SET account_number='$bounce_account_no',beneficiary_name='$bounce_beneficiary_name',

            ifsc_code='$bounce_ifsc',beneficiary_bank_name='$bounce_bank_name' WHERE id='$bounce_id'";

            

            mysqli_query($this->db, $query);

           

            $query = "UPDATE hotel_payment_requests SET is_request_bounce=0,requested_account_no='$bounce_account_no',requested_beneficiary_name='$bounce_beneficiary_name',

            requested_ifsc_code='$bounce_ifsc',requested_bank_name	='$bounce_bank_name',payment_status =4 ,accept_request = 0 

            WHERE id='$payment_request_id'";

            mysqli_query($this->db, $query);


            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_request_id','Bounce - Payment Re-raised',NOW(),'','$auth_id')");


            

            $query = "UPDATE hotel_bookings SET is_payment_complete=0 

            WHERE id='$booking_id'"; 

            

            mysqli_query($this->db, $query);

            

            if (!mysqli_error($this->db)) {

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Updated Successfully!',

                    'Matrix_id' => $bounce_id,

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
    
    private function getHotelAnalyticsData(){
            try{
                $token_id = $this->_request['access_token'];
                $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
                $rmCheckQuery = "SELECT COUNT(*) AS total FROM users WHERE FIND_IN_SET('$auth_id', hotel_rm_ids) > 0";
                $rmCheck = mysqli_fetch_assoc(mysqli_query($this->db, $rmCheckQuery));
                $isValidRM = $rmCheck['total'] > 0;
                
                $response = [];

                if($isValidRM){
                $query="SELECT count(b.id) `pending_booking_data`
    						from hotel_bookings `b`
    						left join users `u` on b.user_id = u.id
    						left join admins `a` on b.admin_id = a.id
                            LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                            where b.status_auth_taxivaxi in (0,1,4)
                            and (
                                a.has_auth_level_after_options = 1 
                                OR (b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) )    
                            ) AND tr_sub.id='$auth_id' GROUP BY tr_sub.username;";
    
                $query1="SELECT count(b.id) `current_day_assign_booking_data`
    						from hotel_bookings `b`
    						INNER join users `u` on b.user_id = u.id
    						INNER join admins `a` on b.admin_id = a.id
                            INNER JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                            where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and DATE(b.taxivaxi_assign_time) = CURDATE() AND tr_sub.id='$auth_id' GROUP BY tr_sub.username";
    
    
                $query2="SELECT count(b.id) `payment_to_be_raise_data`
    						from hotel_bookings `b`
    						INNER join users `u` on b.user_id = u.id
    						INNER join admins `a` on b.admin_id = a.id
                            INNER JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                            where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 AND b.request_payment_status=0 AND b.dep_datetime<NOW()  AND tr_sub.id='$auth_id' GROUP BY tr_sub.username";
    
                $query3="SELECT count(b.id) `payment_done_data`
    						from hotel_bookings `b`
    						INNER join users `u` on b.user_id = u.id
    						INNER join admins `a` on b.admin_id = a.id
                            INNER JOIN hotel_payment_requests `hpr` ON b.id=hpr.booking_id
                            INNER JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                            where b.status_auth_taxivaxi = 3 AND b.request_payment_status=1 AND hpr.payment_status=5 AND tr_sub.id='$auth_id' GROUP BY tr_sub.username";
    
                    $sql=mysqli_query($this->db,$query);
                    $sql1=mysqli_query($this->db,$query1);
                    $sql2=mysqli_query($this->db,$query2);
                    $sql3=mysqli_query($this->db,$query3);
                    
                    $rlt  = mysqli_fetch_array($sql, MYSQLI_ASSOC) ?: ['pending_booking_data' => 0];
                    $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC) ?: ['current_day_assign_booking_data' =>0];
                    $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC) ?: ['payment_to_be_raise_data' => 0, 'rm_name' => 'NA'];
                    $rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC) ?: ['payment_done_data' => 0, 'rm_name' => 'NA'];
                     $response = array_merge($rlt, $rlt1, $rlt2, $rlt3);

                }else{
                     $response = [
                        'pending_booking_data' => 'NA',
                        'current_day_assign_booking_data' => 'NA',
                        'payment_to_be_raise_data' => 'NA',
                        'payment_done_data' => 'NA',
                        'rm_name' => 'NA'
                    ];
                }
               

                $success = array('success' => "1",'message' => "Data fetch successfully.",'response' =>$response);
                $this->response($this->json($success), 200);
    
            }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);   
            }
        }
    
    function base64_to_image($base64_string, $output_file) 
    {
        $ifp = fopen($output_file, "wb"); 
        //$data = explode(',', $base64_string);
    
        fwrite($ifp, base64_decode($base64_string)); 
        fclose($ifp); 
    
        return $output_file; 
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
    
    private function getAllBuckets() {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT * from room_types");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bukcets' => $result);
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

    
}
// Initiiate Library
$api = new HOTELS;
$api->processApi();
?>